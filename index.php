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

/**
 * Groups Management main page.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/grouplib.php');
require_once($CFG->dirroot . '/local/groupmanager/lib.php');

$courseid = optional_param('courseid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

// Check unlock status first.
require_login();
if (class_exists('\local_groupmanager\unlock_verifier')) {
    if (!\local_groupmanager\unlock_verifier::is_unlocked()) {
        $PAGE->set_url('/local/groupmanager/index.php');
        $PAGE->set_context(context_system::instance());
        $PAGE->set_pagelayout('admin');
        $PAGE->set_title(get_string('managegroups', 'local_groupmanager'));
        $PAGE->set_heading(get_string('managegroups', 'local_groupmanager'));
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('pluginname', 'local_groupmanager'));
        echo $OUTPUT->notification(get_string('unlock_required', 'local_groupmanager'), 'warning');
        echo $OUTPUT->footer();
        die();
    }
}

// If no course selected, show course selector.
if (!$courseid) {
    $context = context_system::instance();

    $PAGE->set_url('/local/groupmanager/index.php');
    $PAGE->set_context($context);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_title(get_string('managegroups', 'local_groupmanager'));
    $PAGE->set_heading(get_string('managegroups', 'local_groupmanager'));
    $PAGE->requires->css('/local/groupmanager/styles.css');

    echo $OUTPUT->header();

    echo '<div class="gm-container">';
    echo '<div class="gm-header">';
    echo '<div class="gm-header-content">';
    echo '<h2 class="gm-title">' . get_string('managegroups', 'local_groupmanager') . '</h2>';
    echo '<p class="gm-subtitle">Select a course to manage its intake groups and time-controlled access.</p>';
    echo '</div>';
    echo '</div>';

    // Get all courses where user has the view capability (works for admins/managers
    // who are not enrolled in every course, unlike enrol_get_my_courses()).
    $capablecourseids = get_user_capability_course('local/groupmanager:view', $USER->id, true, 'id');
    $manageable = [];
    if ($capablecourseids) {
        foreach ($capablecourseids as $row) {
            if ($row->id == SITEID) {
                continue; // Skip the site-level pseudo-course.
            }
            try {
                $c = get_course($row->id);
                $manageable[] = $c;
            } catch (\Exception $e) {
                continue;
            }
        }
        // Sort by fullname ascending.
        usort($manageable, function ($a, $b) {
            return strcmp($a->fullname, $b->fullname);
        });
    }

    if (empty($manageable)) {
        echo '<div class="gm-empty-state">';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"' .
            ' stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path' .
            ' d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23' .
            ' 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        echo '<h3>No Courses Available</h3>';
        echo '<p>You don\'t have permission to manage groups in any courses.</p>';
        echo '</div>';
    } else {
        echo '<div class="gm-table-container">';
        echo '<table class="gm-table">';
        echo '<thead>';
        echo '<tr>';
        echo '<th>Course</th>';
        echo '<th>Managed Groups</th>';
        echo '<th>Action</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';

        foreach ($manageable as $c) {
            $groupcount = $DB->count_records('local_groupmanager_groups', ['courseid' => $c->id, 'archived' => 0]);
            echo '<tr>';
            echo '<td><strong>' . format_string($c->fullname) . '</strong><br><small class="text-muted">'
                . format_string($c->shortname) . '</small></td>';
            echo '<td>' . $groupcount . '</td>';
            echo '<td><a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $c->id]))->out() .
                '" class="btn btn-primary btn-sm">Manage Groups</a></td>';
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    echo '</div>';
    echo $OUTPUT->footer();
    exit;
}

$course = get_course($courseid);
require_login($course);

$context = context_course::instance($courseid);
require_capability('local/groupmanager:view', $context);

$canmanage = has_capability('local/groupmanager:manage', $context);
$canoverride = has_capability('local/groupmanager:override', $context);

$PAGE->set_url('/local/groupmanager/index.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('managegroups', 'local_groupmanager') . ' - ' . $course->fullname);

// Show course name in the standard Moodle heading area.
$PAGE->set_heading($course->fullname);

$PAGE->requires->css('/local/groupmanager/styles.css');

if ($action === 'lock' && $canmanage && $id) {
    require_sesskey();
    $group = $DB->get_record('local_groupmanager_groups', ['id' => $id, 'courseid' => $courseid], '*', MUST_EXIST);
    $group->manuallock = 1;
    $group->lockedby = $USER->id;
    $group->lockedat = time();
    $group->status = 'locked';
    $group->timemodified = time();
    $DB->update_record('local_groupmanager_groups', $group);
    local_groupmanager_log_action($id, $courseid, 'locked', null, null, 'Group manually locked');
    redirect(
        new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
        get_string('grouplocked', 'local_groupmanager')
    );
}

if ($action === 'unlock' && $canmanage && $id) {
    require_sesskey();
    $group = $DB->get_record('local_groupmanager_groups', ['id' => $id, 'courseid' => $courseid], '*', MUST_EXIST);
    $group->manuallock = 0;
    $group->status = local_groupmanager_calculate_status($group);
    $group->timemodified = time();
    $DB->update_record('local_groupmanager_groups', $group);
    local_groupmanager_log_action($id, $courseid, 'unlocked', null, null, 'Group manually unlocked');
    redirect(
        new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
        get_string('groupunlocked', 'local_groupmanager')
    );
}

if ($action === 'archive' && $canmanage && $id) {
    require_sesskey();
    $group = $DB->get_record('local_groupmanager_groups', ['id' => $id, 'courseid' => $courseid], '*', MUST_EXIST);
    $group->archived = 1;
    $group->status = 'archived';
    $group->timemodified = time();
    $DB->update_record('local_groupmanager_groups', $group);
    local_groupmanager_log_action($id, $courseid, 'archived', null, null, 'Group archived');
    redirect(
        new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
        get_string('grouparchived', 'local_groupmanager')
    );
}

if ($action === 'delete' && $canmanage && $id) {
    require_sesskey();
    $group = $DB->get_record('local_groupmanager_groups', ['id' => $id, 'courseid' => $courseid], '*', MUST_EXIST);

    $membercount = $DB->count_records('groups_members', ['groupid' => $group->groupid]);
    if ($membercount > 0) {
        redirect(
            new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
            get_string('error_cannotdelete', 'local_groupmanager'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }

    $DB->delete_records('local_groupmanager_overrides', ['managedgroupid' => $id]);
    $DB->delete_records('local_groupmanager_logs', ['managedgroupid' => $id]);
    $DB->delete_records('local_groupmanager_groups', ['id' => $id]);
    redirect(new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]), 'Group deleted');
}

$managedgroups = $DB->get_records('local_groupmanager_groups', ['courseid' => $courseid, 'archived' => 0], 'startdate ASC');

foreach ($managedgroups as $mg) {
    $mg->membercount = $DB->count_records('groups_members', ['groupid' => $mg->groupid]);
}

$archivedgroups = $DB->get_records('local_groupmanager_groups', ['courseid' => $courseid, 'archived' => 1], 'startdate DESC');

// Fetch ALL Moodle groups for this course so we can show unmanaged ones too.
$allcoursegroups = groups_get_all_groups($courseid);
$existingmanagedids = $DB->get_fieldset_select('local_groupmanager_groups', 'groupid', 'courseid = ?', [$courseid]);
$unmanagedgroups = [];
foreach ($allcoursegroups as $g) {
    if (!in_array($g->id, $existingmanagedids)) {
        $g->membercount = $DB->count_records('groups_members', ['groupid' => $g->id]);
        $unmanagedgroups[$g->id] = $g;
    }
}
$unmanagedcount = count($unmanagedgroups);

echo $OUTPUT->header();

echo '<div class="gm-container">';

echo '<div class="gm-header">';
echo '<div class="gm-header-content">';
echo '<h2 class="gm-title">' . get_string('managegroups', 'local_groupmanager') . '</h2>';
echo '<p class="gm-subtitle">Manage intake groups and time-controlled access for this course.</p>';
echo '</div>';

if ($canmanage) {
    echo '<div class="gm-header-actions" style="display: flex; gap: 8px;">';
    if ($unmanagedcount > 0) {
        echo '<a href="' . (new moodle_url('/local/groupmanager/bulkimport.php', ['courseid' => $courseid]))->out() .
            '" class="btn btn-outline-primary" title="' . get_string('bulkimport_desc', 'local_groupmanager') . '">';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"' .
            ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' .
            ' style="margin-right: 6px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline' .
            ' points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>';
        echo get_string('bulkimport', 'local_groupmanager') . ' (' . $unmanagedcount . ')';
        echo '</a>';
    }
    echo '<a href="' . (new moodle_url('/local/groupmanager/edit.php', ['courseid' => $courseid]))->out()
        . '" class="btn btn-primary">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' .
        ' style="margin-right: 6px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19"' .
        ' y2="12"/></svg>';
    echo get_string('addnewgroup', 'local_groupmanager');
    echo '</a>';
    echo '</div>';
}

echo '</div>';

$activecount = 0;
$upcomingcount = 0;
$completedcount = 0;
foreach ($managedgroups as $mg) {
    if ($mg->status === 'active' || $mg->status === 'ending') {
        $activecount++;
    } else if ($mg->status === 'upcoming') {
        $upcomingcount++;
    } else if ($mg->status === 'completed') {
        $completedcount++;
    }
}

echo '<div class="gm-stats-row">';
echo '<div class="gm-stat-card gm-stat-active"><span class="gm-stat-value">' . $activecount .
    '</span><span class="gm-stat-label">Active</span></div>';
echo '<div class="gm-stat-card gm-stat-upcoming"><span class="gm-stat-value">' . $upcomingcount .
    '</span><span class="gm-stat-label">Upcoming</span></div>';
echo '<div class="gm-stat-card gm-stat-completed"><span class="gm-stat-value">' . $completedcount .
    '</span><span class="gm-stat-label">Completed</span></div>';
echo '<div class="gm-stat-card gm-stat-total"><span class="gm-stat-value">' . count($managedgroups) .
    '</span><span class="gm-stat-label">Total Groups</span></div>';
echo '</div>';

if (empty($managedgroups)) {
    echo '<div class="gm-empty-state">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path' .
        ' d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23' .
        ' 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    echo '<h3>No Intake Groups Yet</h3>';
    echo '<p>Create your first intake group to start managing time-controlled access for cohorts.</p>';
    if ($canmanage) {
        echo '<a href="' . (new moodle_url('/local/groupmanager/edit.php', ['courseid' => $courseid]))->out()
            . '" class="btn btn-primary">' . get_string('addnewgroup', 'local_groupmanager') . '</a>';
    }
    echo '</div>';
} else {
    echo '<div class="gm-table-container">';
    echo '<table class="gm-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>' . get_string('groupname', 'local_groupmanager') . '</th>';
    echo '<th>' . get_string('startdate', 'local_groupmanager') . '</th>';
    echo '<th>' . get_string('enddate', 'local_groupmanager') . '</th>';
    echo '<th>' . get_string('status', 'local_groupmanager') . '</th>';
    echo '<th>' . get_string('enrolledusers', 'local_groupmanager') . '</th>';
    if ($canmanage) {
        echo '<th>' . get_string('actions', 'local_groupmanager') . '</th>';
    }
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($managedgroups as $mg) {
        $enddate = $mg->enddate;
        if (!$enddate && $mg->duration) {
            $enddate = $mg->startdate + ($mg->duration * 86400);
        }

        echo '<tr>';
        echo '<td class="gm-group-name">';
        echo '<strong>' . format_string($mg->name) . '</strong>';
        if ($mg->graceperiod > 0) {
            echo '<br><small class="text-muted">+' . $mg->graceperiod . ' day grace period</small>';
        }
        echo '</td>';
        echo '<td>' . userdate($mg->startdate, get_string('strftimedatefullshort')) . '</td>';
        echo '<td>';
        if ($enddate) {
            echo userdate($enddate, get_string('strftimedatefullshort'));
        } else {
            echo '<span class="text-muted">No end date</span>';
        }
        echo '</td>';
        echo '<td>' . local_groupmanager_status_badge($mg->status) . '</td>';
        echo '<td><span class="gm-member-count">' . $mg->membercount . '</span></td>';

        if ($canmanage) {
            echo '<td class="gm-actions">';

            echo '<a href="' . (new moodle_url('/local/groupmanager/edit.php', ['courseid' => $courseid, 'id' => $mg->id]))->out() .
                '" class="gm-action-btn" title="Edit">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"' .
                ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                ' stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0' .
                ' 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';
            echo '</a>';

            if ($mg->manuallock) {
                echo '<a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid,
                    'action' => 'unlock', 'id' => $mg->id, 'sesskey' => sesskey()]))->out() .
                    '" class="gm-action-btn" title="Unlock">';
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"' .
                    ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                    ' stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7' .
                    ' 11V7a5 5 0 0 1 9.9-1"/></svg>';
                echo '</a>';
            } else {
                echo '<a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid,
                    'action' => 'lock', 'id' => $mg->id, 'sesskey' => sesskey()]))->out() .
                    '" class="gm-action-btn" title="Lock">';
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"' .
                    ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                    ' stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7' .
                    ' 11V7a5 5 0 0 1 10 0v4"/></svg>';
                echo '</a>';
            }

            echo '<a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid, 'action' => 'archive',
                'id' => $mg->id, 'sesskey' => sesskey()]))->out() .
                '" class="gm-action-btn" title="Archive">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"' .
                ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                ' stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22"' .
                ' height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>';
            echo '</a>';

            echo '<a href="' . (new moodle_url('/local/groupmanager/logs.php', ['courseid' => $courseid, 'id' => $mg->id]))->out() .
                '" class="gm-action-btn" title="Audit Log">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"' .
                ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                ' stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0' .
                ' 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line' .
                ' x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>';
            echo '</a>';

            echo '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}

// Unmanaged Moodle Groups — show ALL native course groups that haven't been imported yet.
// Visible to anyone with the view capability so admins can see the full picture.
if (!empty($unmanagedgroups)) {
    echo '<div class="gm-section-header" style="margin-top: 40px; margin-bottom: 8px;">';
    echo '<h3 style="margin: 0;">Other Moodle Groups <span style="font-size: 0.85em; font-weight: normal;' .
        ' color: #666;">(' . count($unmanagedgroups) . ' not yet managed)</span></h3>';
    echo '<p style="margin: 4px 0 0; font-size: 0.875em; color: #666;">These groups exist in Moodle but have' .
        ' not been imported into the management system. Set one up to add start/end dates and' .
        ' time-controlled access.</p>';
    echo '</div>';
    echo '<div class="gm-table-container">';
    echo '<table class="gm-table">';
    echo '<thead><tr>';
    echo '<th>Group Name</th>';
    echo '<th>Members</th>';
    if ($canmanage) {
        echo '<th>Action</th>';
    }
    echo '</tr></thead>';
    echo '<tbody>';
    foreach ($unmanagedgroups as $ug) {
        echo '<tr>';
        echo '<td class="gm-group-name"><strong>' . format_string($ug->name) . '</strong></td>';
        echo '<td><span class="gm-member-count">' . $ug->membercount . '</span></td>';
        if ($canmanage) {
            echo '<td class="gm-actions">';
            echo '<a href="' . (new moodle_url('/local/groupmanager/edit.php', ['courseid' => $courseid,
                'pregroupid' => $ug->id]))->out() .
                '" class="btn btn-sm btn-outline-primary" title="Set up management for this group">Set Up</a>';
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

if ($canmanage) {
    echo '<div class="gm-section-header" style="margin-top: 32px;">';
    echo '<h3>Quick Actions</h3>';
    echo '</div>';
    echo '<div class="gm-quick-actions">';
    echo '<a href="' . (new moodle_url('/local/groupmanager/report.php', ['courseid' => $courseid]))->out()
        . '" class="gm-quick-action">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path' .
        ' d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20' .
        ' 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline' .
        ' points="10 9 9 9 8 9"/></svg>';
    echo '<span>Compliance Report</span>';
    echo '</a>';
    echo '<a href="' . (new moodle_url('/local/groupmanager/logs.php', ['courseid' => $courseid]))->out()
        . '" class="gm-quick-action">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
        ' stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>';
    echo '<span>Audit Log</span>';
    echo '</a>';
    echo '<a href="' . (new moodle_url('/group/index.php', ['id' => $courseid]))->out() . '" class="gm-quick-action">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path' .
        ' d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23' .
        ' 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    echo '<span>Moodle Groups</span>';
    echo '</a>';
    echo '</div>';
}

echo '</div>';

echo $OUTPUT->footer();
