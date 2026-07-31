<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_groupmanager\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Scheduled task to update group availability status and suspend expired enrolments.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_status_task extends \core\task\scheduled_task {

    /**
     * Return the task's name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_updatestatus', 'local_groupmanager');
    }

    /**
     * Execute the task.
     */
    public function execute() {
        global $CFG, $DB;

        require_once($CFG->libdir . '/enrollib.php');
        require_once($CFG->dirroot . '/local/groupmanager/lib.php');

        mtrace('Groups Management: Starting status update task...');

        $groups = $DB->get_records('local_groupmanager_groups', ['archived' => 0]);

        // --- Step 1: Update plugin status badges ---
        $updated = 0;
        foreach ($groups as $group) {
            $newstatus = \local_groupmanager_calculate_status($group);

            if ($newstatus !== $group->status) {
                $oldstatus = $group->status;
                $group->status = $newstatus;
                $group->timemodified = time();

                $DB->update_record('local_groupmanager_groups', $group);

                \local_groupmanager_log_action(
                    $group->id,
                    $group->courseid,
                    'status_changed',
                    ['status' => $oldstatus],
                    ['status' => $newstatus],
                    "Status changed from {$oldstatus} to {$newstatus}"
                );

                $updated++;
                mtrace("  Updated group '{$group->name}': {$oldstatus} → {$newstatus}");
            }
        }

        mtrace("Groups Management: Updated {$updated} group(s).");

        // --- Step 2: Auto-suspend expired enrolments (if enabled) ---
        $autosuspend = get_config('local_groupmanager', 'autosuspend');
        if (!$autosuspend) {
            return true;
        }

        mtrace('Groups Management: Auto-suspend is enabled — checking enrolments...');

        $now = time();
        $suspended_count = 0;
        $reactivated_count = 0;

        foreach ($groups as $group) {
            // Determine effective end date.
            $enddate = $group->enddate;
            if (!$enddate && $group->duration) {
                $enddate = $group->startdate + ($group->duration * 86400);
            }
            if (!$enddate) {
                // No end date configured — nothing to suspend for this group.
                continue;
            }

            $graceend = $enddate + ($group->graceperiod * 86400);
            $courseid  = $group->courseid;

            // Get all members of this Moodle group.
            $members = $DB->get_records('groups_members', ['groupid' => $group->groupid]);

            foreach ($members as $member) {
                $userid = $member->userid;

                // Skip users who are not subject to restrictions per plugin settings.
                $context = \context_course::instance($courseid);
                if (!\local_groupmanager_user_is_affected($context, $userid)) {
                    continue;
                }

                // Check for an active individual override.
                $override = $DB->get_record('local_groupmanager_overrides', [
                    'managedgroupid' => $group->id,
                    'userid'         => $userid,
                ]);
                $has_active_override = ($override && $override->extendeduntil && $override->extendeduntil > $now);

                if ($has_active_override) {
                    // Override is still valid — ensure the student is active.
                    \local_groupmanager_reactivate_user_enrolments($courseid, $userid);
                    $reactivated_count++;
                } else if ($now > $graceend) {
                    // Grace period has ended — suspend the enrolment.
                    \local_groupmanager_suspend_user_enrolments($courseid, $userid);
                    $suspended_count++;
                } else {
                    // Group is still within its access window (or grace period).
                    // Re-activate in case the end date was previously extended after suspension.
                    \local_groupmanager_reactivate_user_enrolments($courseid, $userid);
                }
            }
        }

        mtrace("Groups Management: Auto-suspend — suspended {$suspended_count} enrolment(s), reactivated {$reactivated_count} enrolment(s).");

        return true;
    }
}
