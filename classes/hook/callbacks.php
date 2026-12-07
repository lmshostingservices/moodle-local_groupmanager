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

namespace local_groupmanager\hook;

use core\hook\output\before_standard_top_of_body_html_generation;

/**
 * Hook callbacks for local_groupmanager.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class callbacks {
    /**
     * Inject student banner into course page.
     *
     * @param before_standard_top_of_body_html_generation $hook
     */
    public static function before_standard_top_of_body_html(before_standard_top_of_body_html_generation $hook): void {
        global $CFG, $PAGE, $COURSE, $USER, $DB;
        require_once($CFG->dirroot . '/local/groupmanager/lib.php');

        if ($PAGE->context->contextlevel != CONTEXT_COURSE && $PAGE->context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $courseid = $COURSE->id;
        if ($courseid == SITEID) {
            return;
        }

        $context = \context_course::instance($courseid);

        if (!\local_groupmanager_user_is_affected($context)) {
            return;
        }

        $usergroups = groups_get_user_groups($courseid, $USER->id);
        if (empty($usergroups[0])) {
            return;
        }

        $managedgroup = null;
        foreach ($usergroups[0] as $groupid) {
            $mg = $DB->get_record('local_groupmanager_groups', ['groupid' => $groupid, 'courseid' => $courseid]);
            if ($mg && !$mg->archived) {
                $managedgroup = $mg;
                break;
            }
        }

        if (!$managedgroup) {
            return;
        }

        $now = time();
        $enddate = $managedgroup->enddate;
        if (!$enddate && $managedgroup->duration) {
            $enddate = $managedgroup->startdate + ($managedgroup->duration * 86400);
        }
        $graceend = $enddate ? $enddate + ($managedgroup->graceperiod * 86400) : null;

        $override = $DB->get_record('local_groupmanager_overrides', [
            'managedgroupid' => $managedgroup->id,
            'userid' => $USER->id,
        ]);
        if ($override && $override->extendeduntil && $override->extendeduntil > $now) {
            $enddate = $override->extendeduntil;
            $graceend = $enddate;
        }

        $bannerclass = '';
        $bannericon = '';
        $bannermsg = '';
        $bannerdesc = '';

        if ($managedgroup->manuallock) {
            $bannerclass = 'gm-banner-locked';
            $bannericon = 'lock';
            $bannermsg = get_string('banner_locked', 'local_groupmanager');
            $bannerdesc = get_string('banner_locked_desc', 'local_groupmanager');
        } else if ($now < $managedgroup->startdate) {
            $bannerclass = 'gm-banner-upcoming';
            $bannericon = 'clock';
            $bannermsg = get_string(
                'banner_upcoming',
                'local_groupmanager',
                userdate($managedgroup->startdate, get_string('strftimedatefullshort'))
            );
            $bannerdesc = get_string('banner_upcoming_desc', 'local_groupmanager');
        } else if ($enddate && $now > $graceend) {
            $bannerclass = 'gm-banner-completed';
            $bannericon = 'lock';
            $bannermsg = get_string('banner_completed', 'local_groupmanager');
            $bannerdesc = get_string('banner_completed_desc', 'local_groupmanager');
        } else if ($enddate && $now > $enddate && $now <= $graceend) {
            $daysremaining = ceil(($graceend - $now) / 86400);
            $bannerclass = 'gm-banner-ending';
            $bannericon = 'alert-triangle';
            $bannermsg = get_string('banner_ending', 'local_groupmanager', $daysremaining);
            $bannerdesc = get_string('banner_ending_desc', 'local_groupmanager');
        } else if ($enddate) {
            $daysremaining = ceil(($enddate - $now) / 86400);
            if ($daysremaining <= 7) {
                $bannerclass = 'gm-banner-ending';
                $bannericon = 'alert-triangle';
                $bannermsg = get_string('banner_ending', 'local_groupmanager', $daysremaining);
                $bannerdesc = get_string('banner_ending_desc', 'local_groupmanager');
            }
        }

        if ($bannermsg) {
            $icons = [
                'clock' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"' .
                    ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                    ' stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16' .
                    ' 14"/></svg>',
                'lock' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"' .
                    ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                    ' stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7' .
                    ' 11V7a5 5 0 0 1 10 0v4"/></svg>',
                'alert-triangle' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0' .
                    ' 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                    ' stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0' .
                    ' 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01"' .
                    ' y2="17"/></svg>',
                'check' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"' .
                    ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                    ' stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
            ];

            $icon = $icons[$bannericon] ?? '';

            $banner = '<div class="gm-student-banner ' . $bannerclass . '">';
            $banner .= '<div class="gm-banner-icon">' . $icon . '</div>';
            $banner .= '<div class="gm-banner-content">';
            $banner .= '<div class="gm-banner-msg">' . $bannermsg . '</div>';
            $banner .= '<div class="gm-banner-desc">' . $bannerdesc . '</div>';
            $banner .= '</div></div>';

            $hook->add_html($banner);
        }
    }
}
