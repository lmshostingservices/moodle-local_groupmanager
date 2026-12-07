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
 * Audit log viewer for Groups Management.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

$course = get_course($courseid);
require_login($course);

$context = context_course::instance($courseid);
require_capability('local/groupmanager:viewreports', $context);

$PAGE->set_url('/local/groupmanager/logs.php', ['courseid' => $courseid, 'id' => $id]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('auditlog', 'local_groupmanager'));
// Set empty heading - plugin has its own custom header in content.
$PAGE->set_heading('');

$PAGE->requires->css('/local/groupmanager/styles.css');

$params = ['courseid' => $courseid];
$where = 'courseid = :courseid';

if ($id) {
    $where .= ' AND managedgroupid = :mgid';
    $params['mgid'] = $id;
}

$logs = $DB->get_records_select('local_groupmanager_logs', $where, $params, 'timecreated DESC', '*', 0, 500);

// Get all required user name fields for fullname() function.
$userfields = \core_user\fields::for_name()->with_identity($context)->get_required_fields();
$userfieldsql = implode(', ', $userfields);

foreach ($logs as $log) {
    if ($log->userid) {
        $log->user = $DB->get_record('user', ['id' => $log->userid], 'id, email, ' . $userfieldsql);
    }
    $log->group = $DB->get_record('local_groupmanager_groups', ['id' => $log->managedgroupid]);
}

if ($download === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="audit_log_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Timestamp', 'Group', 'Action', 'User', 'Description', 'IP Address']);

    foreach ($logs as $log) {
        $username = $log->user ? fullname($log->user) : 'System';
        $groupname = $log->group ? $log->group->name : 'Unknown';

        fputcsv($out, [
            userdate($log->timecreated, '%Y-%m-%d %H:%M:%S'),
            $groupname,
            $log->action,
            $username,
            $log->description,
            $log->ipaddress,
        ]);
    }

    fclose($out);
    exit;
}

echo $OUTPUT->header();

echo '<div class="gm-container">';

echo '<div class="gm-form-header">';
echo '<a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]))->out() . '" class="gm-back-link">';
echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"' .
    ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line' .
    ' x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>';
echo ' Back to Groups Management';
echo '</a>';
echo '<h2>' . get_string('auditlog', 'local_groupmanager') . '</h2>';
echo '</div>';

echo '<div class="gm-header-actions" style="margin-bottom: 20px;">';
echo '<a href="' . (new moodle_url('/local/groupmanager/logs.php', ['courseid' => $courseid, 'id' => $id,
    'download' => 'csv']))->out() .
    '" class="btn btn-outline-primary">';
echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"' .
    ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' .
    ' style="margin-right: 6px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline' .
    ' points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
echo get_string('exportcsv', 'local_groupmanager');
echo '</a>';
echo '</div>';

if (empty($logs)) {
    echo '<div class="gm-empty-state">';
    echo '<p>No audit log entries found.</p>';
    echo '</div>';
} else {
    echo '<div class="gm-table-container">';
    echo '<table class="gm-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Timestamp</th>';
    echo '<th>Group</th>';
    echo '<th>Action</th>';
    echo '<th>User</th>';
    echo '<th>Description</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($logs as $log) {
        $actionclass = '';
        if (in_array($log->action, ['locked', 'archived'])) {
            $actionclass = 'gm-action-warning';
        } else if ($log->action === 'unlocked') {
            $actionclass = 'gm-action-success';
        }

        echo '<tr>';
        echo '<td class="gm-timestamp">' . userdate($log->timecreated, '%d %b %Y, %H:%M') . '</td>';
        echo '<td>' . ($log->group ? format_string($log->group->name) : '<em>Deleted</em>') . '</td>';
        echo '<td><span class="gm-action-badge ' . $actionclass . '">' . get_string(
            'action_' . $log->action,
            'local_groupmanager'
        ) . '</span></td>';
        echo '<td>' . ($log->user ? fullname($log->user) : '<em>System</em>') . '</td>';
        echo '<td>' . format_string($log->description) . '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}

echo '</div>';

echo $OUTPUT->footer();
