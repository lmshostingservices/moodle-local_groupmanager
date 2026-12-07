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
 * Compliance report for Groups Management.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);

$course = get_course($courseid);
require_login($course);

$context = context_course::instance($courseid);
require_capability('local/groupmanager:viewreports', $context);

$PAGE->set_url('/local/groupmanager/report.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('compliancereport', 'local_groupmanager'));
// Set empty heading - plugin has its own custom header in content.
$PAGE->set_heading('');

$PAGE->requires->css('/local/groupmanager/styles.css');

$groups = $DB->get_records('local_groupmanager_groups', ['courseid' => $courseid], 'startdate ASC');

foreach ($groups as $g) {
    $g->membercount = $DB->count_records('groups_members', ['groupid' => $g->groupid]);
    $g->overridecount = $DB->count_records('local_groupmanager_overrides', ['managedgroupid' => $g->id]);
    $g->lockcount = $DB->count_records_select(
        'local_groupmanager_logs',
        'managedgroupid = ? AND action IN (?, ?)',
        [$g->id, 'locked', 'unlocked']
    );

    $enddate = $g->enddate;
    if (!$enddate && $g->duration) {
        $enddate = $g->startdate + ($g->duration * 86400);
    }
    $g->calculated_enddate = $enddate;
}

if ($download === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="compliance_report_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        'Intake Name',
        'Start Date',
        'End Date',
        'Status',
        'Students',
        'Overrides',
        'Lock Events',
        'Compliance Status',
    ]);

    foreach ($groups as $g) {
        $compliancestatus = ($g->overridecount == 0 && $g->lockcount == 0) ? 'Fully Compliant' : 'Reviewed Required';

        fputcsv($out, [
            $g->name,
            userdate($g->startdate, '%Y-%m-%d'),
            $g->calculated_enddate ? userdate($g->calculated_enddate, '%Y-%m-%d') : 'No end date',
            ucfirst($g->status),
            $g->membercount,
            $g->overridecount,
            $g->lockcount,
            $compliancestatus,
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
echo '<h2>' . get_string('compliancereport', 'local_groupmanager') . '</h2>';
echo '<p class="gm-subtitle">Course Intake Report - RTO/AVETMISS Aligned</p>';
echo '</div>';

echo '<div class="gm-report-header">';
echo '<div class="gm-report-meta">';
echo '<div class="gm-meta-item"><strong>Course:</strong> ' . format_string($course->fullname) . '</div>';
echo '<div class="gm-meta-item"><strong>Generated:</strong> ' . userdate(time(), '%d %B %Y, %H:%M') . '</div>';
echo '<div class="gm-meta-item"><strong>Total Intakes:</strong> ' . count($groups) . '</div>';
echo '</div>';
echo '<div class="gm-header-actions">';
echo '<a href="' . (new moodle_url('/local/groupmanager/report.php', ['courseid' => $courseid, 'download' => 'csv']))->out()
    . '" class="btn btn-primary">';
echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"' .
    ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' .
    ' style="margin-right: 6px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline' .
    ' points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>';
echo get_string('exportcsv', 'local_groupmanager');
echo '</a>';
echo '</div>';
echo '</div>';

$totalstudents = 0;
$totaloverrides = 0;
$compliantgroups = 0;
foreach ($groups as $g) {
    $totalstudents += $g->membercount;
    $totaloverrides += $g->overridecount;
    if ($g->overridecount == 0 && $g->lockcount == 0) {
        $compliantgroups++;
    }
}
$compliancerate = count($groups) > 0 ? round(($compliantgroups / count($groups)) * 100) : 100;

echo '<div class="gm-compliance-summary">';
echo '<div class="gm-compliance-card gm-compliance-good">';
echo '<div class="gm-compliance-value">' . $compliancerate . '%</div>';
echo '<div class="gm-compliance-label">Compliance Rate</div>';
echo '</div>';
echo '<div class="gm-compliance-card">';
echo '<div class="gm-compliance-value">' . $totalstudents . '</div>';
echo '<div class="gm-compliance-label">Total Students</div>';
echo '</div>';
echo '<div class="gm-compliance-card">';
echo '<div class="gm-compliance-value">' . $totaloverrides . '</div>';
echo '<div class="gm-compliance-label">Total Overrides</div>';
echo '</div>';
echo '<div class="gm-compliance-card">';
echo '<div class="gm-compliance-value">' . $compliantgroups . '/' . count($groups) . '</div>';
echo '<div class="gm-compliance-label">Clean Intakes</div>';
echo '</div>';
echo '</div>';

if (empty($groups)) {
    echo '<div class="gm-empty-state">';
    echo '<p>No intake groups to report on.</p>';
    echo '</div>';
} else {
    echo '<h3 class="gm-section-title">Intake Details</h3>';

    echo '<div class="gm-table-container">';
    echo '<table class="gm-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Intake Name</th>';
    echo '<th>Access Period</th>';
    echo '<th>Status</th>';
    echo '<th>Students</th>';
    echo '<th>Overrides</th>';
    echo '<th>Compliance</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($groups as $g) {
        $isclean = ($g->overridecount == 0 && $g->lockcount == 0);

        echo '<tr>';
        echo '<td><strong>' . format_string($g->name) . '</strong></td>';
        echo '<td>';
        echo userdate($g->startdate, '%d %b %Y');
        echo ' &ndash; ';
        echo $g->calculated_enddate ? userdate($g->calculated_enddate, '%d %b %Y') : 'Ongoing';
        echo '</td>';
        echo '<td>' . local_groupmanager_status_badge($g->status) . '</td>';
        echo '<td>' . $g->membercount . '</td>';
        echo '<td>';
        if ($g->overridecount > 0) {
            echo '<span class="gm-override-badge">' . $g->overridecount . ' override(s)</span>';
        } else {
            echo '<span class="text-muted">None</span>';
        }
        echo '</td>';
        echo '<td>';
        if ($isclean) {
            echo '<span class="gm-compliance-badge gm-compliance-clean">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"' .
                ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                ' stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4' .
                ' 12 14.01 9 11.01"/></svg>';
            echo ' Audit Ready';
            echo '</span>';
        } else {
            echo '<span class="gm-compliance-badge gm-compliance-review">';
            echo '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24"' .
                ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"' .
                ' stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12"' .
                ' y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
            echo ' Review Required';
            echo '</span>';
        }
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}

echo '<div class="gm-report-footer">';
echo '<h4>AVETMISS / RTO Compliance Notes</h4>';
echo '<ul>';
echo '<li><strong>Access Period:</strong> Defines when students had access to course content (training period for AVETMISS).</li>';
echo '<li><strong>Overrides:</strong> Any manual extensions or access changes are logged for audit purposes.</li>';
echo '<li><strong>Audit Ready:</strong> Intakes with no overrides or manual interventions meet standard' .
    ' compliance requirements.</li>';
echo '<li><strong>Review Required:</strong> Intakes with overrides should have documented justification' .
    ' available for auditors.</li>';
echo '</ul>';
echo '</div>';

echo '</div>';

echo $OUTPUT->footer();
