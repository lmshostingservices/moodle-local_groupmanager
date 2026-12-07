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
 * Bulk import existing groups as managed intakes.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/grouplib.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);

$context = context_course::instance($courseid);
require_capability('local/groupmanager:manage', $context);

$PAGE->set_url('/local/groupmanager/bulkimport.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('bulkimport', 'local_groupmanager'));
// Set empty heading - plugin has its own custom header in content.
$PAGE->set_heading('');

$PAGE->requires->css('/local/groupmanager/styles.css');

$existingmanagedids = $DB->get_fieldset_select('local_groupmanager_groups', 'groupid', 'courseid = ?', [$courseid]);
$allgroups = groups_get_all_groups($courseid);
$availablegroups = [];
foreach ($allgroups as $g) {
    if (!in_array($g->id, $existingmanagedids)) {
        $g->membercount = $DB->count_records('groups_members', ['groupid' => $g->id]);
        $availablegroups[$g->id] = $g;
    }
}

if ($confirm && !empty(optional_param_array('selectedgroups', [], PARAM_INT))) {
    require_sesskey();

    $selectedids = optional_param_array('selectedgroups', [], PARAM_INT);
    $starttimestamp = optional_param('startdate', 0, PARAM_INT);
    $endtimestamp   = optional_param('enddate', 0, PARAM_INT);
    if (!$starttimestamp) {
        $starttimestamp = mktime(0, 0, 0, date('n'), date('j'), date('Y')); // Today midnight.
    }

    $now = time();
    $importcount = 0;

    foreach ($selectedids as $groupid) {
        $groupid = (int)$groupid;
        if (!isset($availablegroups[$groupid])) {
            continue;
        }

        $group = $availablegroups[$groupid];

        $record = new stdClass();
        $record->courseid = $courseid;
        $record->groupid = $groupid;
        $record->name = $group->name;
        $record->startdate = $starttimestamp;
        $record->enddate = $endtimestamp ?: null;
        $record->duration = null;
        $record->graceperiod = 0;
        $record->visibility = 'hidden';
        $record->manuallock = 0;
        $record->archived = 0;
        $record->createdby = $USER->id;
        $record->timecreated = $now;
        $record->timemodified = $now;
        $record->status = local_groupmanager_calculate_status($record);

        $newid = $DB->insert_record('local_groupmanager_groups', $record);

        local_groupmanager_log_action(
            $newid,
            $courseid,
            'created',
            null,
            ['name' => $record->name, 'startdate' => $record->startdate, 'source' => 'bulk_import'],
            'Group created via bulk import'
        );

        $importcount++;
    }

    redirect(
        new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
        get_string('bulkimport_success', 'local_groupmanager', $importcount),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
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
echo '<h2>' . get_string('bulkimport', 'local_groupmanager') . '</h2>';
echo '<p class="text-muted" style="margin-top: 8px;">' . get_string('bulkimport_desc', 'local_groupmanager') . '</p>';
echo '</div>';

if (empty($availablegroups)) {
    echo '<div class="gm-empty-state">';
    echo '<div class="gm-empty-icon">';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path' .
        ' d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22' .
        ' 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    echo '</div>';
    echo '<h3>' . get_string('noavailablegroups', 'local_groupmanager') . '</h3>';
    echo '<p>' . get_string('noavailablegroups_desc', 'local_groupmanager') . '</p>';
    echo '<a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]))->out() .
        '" class="btn btn-secondary">Back to Groups</a>';
    echo '</div>';
} else {
    echo '<form method="post" action="">';
    echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
    echo '<input type="hidden" name="confirm" value="1">';

    $todayval = date('Y-m-d');
    echo '<div class="gm-bulk-settings" style="background: #f8fafc; padding: 16px; border-radius: 8px; margin-bottom: 20px;">';
    echo '<div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end;">';
    echo '<div>';
    echo '<label for="startdate_display" style="font-weight: 500; display: block; margin-bottom: 4px;">Start Date</label>';
    echo '<input type="date" id="startdate_display" value="' . $todayval . '" class="form-control" style="width: 160px;">';
    echo '<input type="hidden" name="startdate" id="startdate">';
    echo '</div>';
    echo '<div>';
    echo '<label for="enddate_display" style="font-weight: 500; display: block; margin-bottom: 4px;">End Date' .
        ' <span style="font-weight:normal;color:#6b7280;">(optional)</span></label>';
    echo '<input type="date" id="enddate_display" class="form-control" style="width: 160px;">';
    echo '<input type="hidden" name="enddate" id="enddate">';
    echo '</div>';
    echo '<div style="color: #6b7280; font-size: 14px; flex: 1; min-width: 200px;">';
    echo '<strong>Note:</strong> All selected groups will be imported with these dates. You can edit individual' .
        ' groups after import.';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '<div class="gm-bulk-actions" style="margin-bottom: 16px; display: flex; gap: 12px; align-items: center;">';
    echo '<button type="button" id="selectAll" class="btn btn-sm btn-outline-secondary">Select All</button>';
    echo '<button type="button" id="selectNone" class="btn btn-sm btn-outline-secondary">Deselect All</button>';
    echo '<span id="selectedCount" style="color: #6b7280; font-size: 14px;">0 groups selected</span>';
    echo '</div>';

    echo '<div class="gm-bulk-list" style="border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">';
    echo '<table class="table" style="margin: 0;">';
    echo '<thead style="background: #f1f5f9;">';
    echo '<tr>';
    echo '<th style="width: 40px; text-align: center;"><input type="checkbox" id="checkAll"></th>';
    echo '<th>Group Name</th>';
    echo '<th style="width: 120px; text-align: center;">Members</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($availablegroups as $group) {
        echo '<tr>';
        echo '<td style="text-align: center;">';
        echo '<input type="checkbox" name="selectedgroups[]" value="' . $group->id . '" class="group-checkbox">';
        echo '</td>';
        echo '<td>';
        echo '<strong>' . format_string($group->name) . '</strong>';
        if (!empty($group->description)) {
            echo '<br><small class="text-muted">' . shorten_text(strip_tags($group->description), 60) . '</small>';
        }
        echo '</td>';
        echo '<td style="text-align: center;">';
        echo '<span class="badge badge-secondary">' . $group->membercount . '</span>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';

    echo '<div style="margin-top: 20px; display: flex; gap: 12px;">';
    echo '<button type="submit" class="btn btn-primary" id="importBtn" disabled>';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"' .
        ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' .
        ' style="margin-right: 6px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline' .
        ' points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>';
    echo get_string('importselected', 'local_groupmanager');
    echo '</button>';
    echo '<a href="' . (new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]))->out() .
        '" class="btn btn-secondary">Cancel</a>';
    echo '</div>';

    echo '</form>';
    echo '    <script>' . "\n";
    echo '    document.addEventListener(\'DOMContentLoaded\', function () {' . "\n";
    echo '        var checkboxes = document.querySelectorAll(\'.group-checkbox\');' . "\n";
    echo '        var checkAll = document.getElementById(\'checkAll\');' . "\n";
    echo '        var selectAllBtn = document.getElementById(\'selectAll\');' . "\n";
    echo '        var selectNoneBtn = document.getElementById(\'selectNone\');' . "\n";
    echo '        var selectedCount = document.getElementById(\'selectedCount\');' . "\n";
    echo '        var importBtn = document.getElementById(\'importBtn\');' . "\n";
    echo '        var startDisplay = document.getElementById(\'startdate_display\');' . "\n";
    echo '        var endDisplay = document.getElementById(\'enddate_display\');' . "\n";
    echo '        var startHidden = document.getElementById(\'startdate\');' . "\n";
    echo '        var endHidden = document.getElementById(\'enddate\');' . "\n";
    echo '        // Convert YYYY-MM-DD to Unix timestamp (midnight UTC) for PHP' . "\n";
    echo '        function dateToTimestamp(val) {' . "\n";
    echo '            if (!val) return \'\';' . "\n";
    echo '            var parts = val.split(\'-\');' . "\n";
    echo '            return Math.floor(Date.UTC(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2])) / 1000);' . "\n";
    echo '        }' . "\n";
    echo '        function syncDates() {' . "\n";
    echo '            startHidden.value = startDisplay.value ? dateToTimestamp(startDisplay.value) : \'\';' . "\n";
    echo '            endHidden.value   = endDisplay.value   ? dateToTimestamp(endDisplay.value)   : \'\';' . "\n";
    echo '        }' . "\n";
    echo '        startDisplay.addEventListener(\'change\', syncDates);' . "\n";
    echo '        endDisplay.addEventListener(\'change\', syncDates);' . "\n";
    echo '        syncDates(); // initialise with today\'s start date' . "\n";
    echo '        function updateCount() {' . "\n";
    echo '            var count = document.querySelectorAll(\'.group-checkbox:checked\').length;' . "\n";
    echo '            selectedCount.textContent = count + \' group\' + (count !== 1 ? \'s\' : \'\') + \' selected\';' . "\n";
    echo '            importBtn.disabled = count === 0;' . "\n";
    echo '            checkAll.checked = count === checkboxes.length && count > 0;' . "\n";
    echo '            checkAll.indeterminate = count > 0 && count < checkboxes.length;' . "\n";
    echo '        }' . "\n";
    echo '        checkboxes.forEach(function (cb) {' . "\n";
    echo '            cb.addEventListener(\'change\', updateCount);' . "\n";
    echo '        });' . "\n";
    echo '        checkAll.addEventListener(\'change\', function () {' . "\n";
    echo '            checkboxes.forEach(function (cb) { cb.checked = checkAll.checked; });' . "\n";
    echo '            updateCount();' . "\n";
    echo '        });' . "\n";
    echo '        selectAllBtn.addEventListener(\'click\', function () {' . "\n";
    echo '            checkboxes.forEach(function (cb) { cb.checked = true; });' . "\n";
    echo '            updateCount();' . "\n";
    echo '        });' . "\n";
    echo '        selectNoneBtn.addEventListener(\'click\', function () {' . "\n";
    echo '            checkboxes.forEach(function (cb) { cb.checked = false; });' . "\n";
    echo '            updateCount();' . "\n";
    echo '        });' . "\n";
    echo '        updateCount();' . "\n";
    echo '    });' . "\n";
    echo '    </script>' . "\n";
}

echo '</div>';

echo $OUTPUT->footer();
