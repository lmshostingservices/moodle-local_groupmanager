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
 * Edit/create managed group page.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/grouplib.php');
require_once($CFG->libdir . '/formslib.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('courseid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);
$pregroupid = optional_param('pregroupid', 0, PARAM_INT); // Pre-select a group in the dropdown.

$course = get_course($courseid);
require_login($course);

$context = context_course::instance($courseid);
require_capability('local/groupmanager:manage', $context);

$PAGE->set_url('/local/groupmanager/edit.php', ['courseid' => $courseid, 'id' => $id]);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');

if ($id) {
    $PAGE->set_title(get_string('editgroup', 'local_groupmanager'));
    $existing = $DB->get_record('local_groupmanager_groups', ['id' => $id, 'courseid' => $courseid], '*', MUST_EXIST);
} else {
    $PAGE->set_title(get_string('addnewgroup', 'local_groupmanager'));
    $existing = null;
}

// Set empty heading - plugin has its own custom header in content.
$PAGE->set_heading('');

$PAGE->requires->css('/local/groupmanager/styles.css');

/**
 * Group form.
 *
 * @package    local_groupmanager
 */
class group_form extends moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        global $DB;

        $mform = $this->_form;
        $courseid = $this->_customdata['courseid'];
        $existing = $this->_customdata['existing'];

        $mform->addElement('hidden', 'courseid', $courseid);
        $mform->setType('courseid', PARAM_INT);

        if ($existing) {
            $mform->addElement('hidden', 'id', $existing->id);
            $mform->setType('id', PARAM_INT);
        }

        $mform->addElement('header', 'general', 'Intake Group Details');

        if ($existing) {
            $mform->addElement(
                'static',
                'groupinfo',
                get_string('selectgroup', 'local_groupmanager'),
                format_string(groups_get_group_name($existing->groupid))
            );
            $mform->addElement('hidden', 'groupid', $existing->groupid);
            $mform->setType('groupid', PARAM_INT);
        } else {
            $existingmanagedids = $DB->get_fieldset_select('local_groupmanager_groups', 'groupid', 'courseid = ?', [$courseid]);

            $groups = groups_get_all_groups($courseid);
            $groupoptions = [0 => '-- Create new group --'];
            foreach ($groups as $g) {
                if (!in_array($g->id, $existingmanagedids)) {
                    $groupoptions[$g->id] = $g->name;
                }
            }

            $mform->addElement('select', 'groupid', get_string('selectgroup', 'local_groupmanager'), $groupoptions);
            $pregroupid = $this->_customdata['pregroupid'] ?? 0;
            $mform->setDefault('groupid', $pregroupid ?: 0);
            $mform->addHelpButton('groupid', 'selectgroup', 'local_groupmanager');
        }

        $mform->addElement('text', 'name', get_string('intakename', 'local_groupmanager'));
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addHelpButton('name', 'intakename', 'local_groupmanager');

        $mform->addElement('header', 'timing', 'Access Window');

        $mform->addElement('date_selector', 'startdate', get_string('startdate', 'local_groupmanager'));
        $mform->addRule('startdate', null, 'required', null, 'client');
        $mform->addHelpButton('startdate', 'startdate', 'local_groupmanager');

        $mform->addElement('date_selector', 'enddate', get_string('enddate', 'local_groupmanager'), ['optional' => true]);
        $mform->addHelpButton('enddate', 'enddate', 'local_groupmanager');

        $mform->addElement('text', 'duration', get_string('duration', 'local_groupmanager') . ' (days)');
        $mform->setType('duration', PARAM_INT);
        $mform->addHelpButton('duration', 'duration', 'local_groupmanager');
        $mform->disabledIf('duration', 'enddate[enabled]', 'checked');

        $mform->addElement('text', 'graceperiod', get_string('graceperiod', 'local_groupmanager') . ' (days)');
        $mform->setType('graceperiod', PARAM_INT);
        $mform->setDefault('graceperiod', 0);
        $mform->addHelpButton('graceperiod', 'graceperiod', 'local_groupmanager');

        $this->add_action_buttons(true, $existing ? get_string('savechanges') : get_string('addnewgroup', 'local_groupmanager'));
    }

    /**
     * Validation.
     *
     * @param \stdClass $data
     * @param mixed $files
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        if (!empty($data['enddate']) && $data['enddate'] < $data['startdate']) {
            $errors['enddate'] = get_string('error_endbeforestart', 'local_groupmanager');
        }

        return $errors;
    }
}

$form = new group_form(null, ['courseid' => $courseid, 'existing' => $existing, 'pregroupid' => $pregroupid]);

if ($existing) {
    $formdata = clone $existing;
    $formdata->enddate = $existing->enddate ?: 0;
    $form->set_data($formdata);
}

if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]));
}

if ($data = $form->get_data()) {
    $now = time();

    if ($id) {
        $record = $DB->get_record('local_groupmanager_groups', ['id' => $id], '*', MUST_EXIST);
        $olddata = clone $record;

        $record->name = $data->name;
        $record->startdate = $data->startdate;
        $record->enddate = !empty($data->enddate) ? $data->enddate : null;
        $record->duration = !empty($data->duration) ? $data->duration : null;
        $record->graceperiod = $data->graceperiod ?? 0;
        $record->timemodified = $now;

        if (!$record->manuallock) {
            $record->status = local_groupmanager_calculate_status($record);
        }

        $DB->update_record('local_groupmanager_groups', $record);

        local_groupmanager_log_action(
            $id,
            $courseid,
            'updated',
            ['name' => $olddata->name, 'startdate' => $olddata->startdate, 'enddate' => $olddata->enddate],
            ['name' => $record->name, 'startdate' => $record->startdate, 'enddate' => $record->enddate],
            'Group updated'
        );

        redirect(
            new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
            get_string('groupupdated', 'local_groupmanager')
        );
    } else {
        $groupid = $data->groupid;
        if (empty($groupid)) {
            $newgroup = new stdClass();
            $newgroup->name = $data->name;
            $newgroup->courseid = $courseid;
            $newgroup->description = 'Created by Groups Management';
            $newgroup->descriptionformat = FORMAT_HTML;
            $newgroup->timecreated = $now;
            $newgroup->timemodified = $now;
            $groupid = groups_create_group($newgroup);
        }

        $record = new stdClass();
        $record->courseid = $courseid;
        $record->groupid = $groupid;
        $record->name = $data->name;
        $record->startdate = $data->startdate;
        $record->enddate = !empty($data->enddate) ? $data->enddate : null;
        $record->duration = !empty($data->duration) ? $data->duration : null;
        $record->graceperiod = $data->graceperiod ?? 0;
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
            ['name' => $record->name, 'startdate' => $record->startdate],
            'Group created'
        );

        redirect(
            new moodle_url('/local/groupmanager/index.php', ['courseid' => $courseid]),
            get_string('groupcreated', 'local_groupmanager')
        );
    }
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
echo '<h2>' . ($id ? get_string('editgroup', 'local_groupmanager') : get_string('addnewgroup', 'local_groupmanager')) . '</h2>';
echo '</div>';

$form->display();

echo '</div>';

if (!$id) {
    $groupnames = [];
    $groups = groups_get_all_groups($courseid);
    foreach ($groups as $g) {
        $groupnames[$g->id] = $g->name;
    }
    echo '    <script>' . "\n";
    echo '    document.addEventListener(\'DOMContentLoaded\', function () {' . "\n";
    echo '        var groupSelect = document.getElementById(\'id_groupid\');' . "\n";
    echo '        var nameField = document.getElementById(\'id_name\');' . "\n";
    echo '        var groupNames = ';

    echo json_encode($groupnames);
    echo ';' . "\n";
    echo '        if (groupSelect && nameField) {' . "\n";
    echo '            groupSelect.addEventListener(\'change\', function () {' . "\n";
    echo '                var selectedId = this.value;' . "\n";
    echo '                if (selectedId && groupNames[selectedId]) {' . "\n";
    echo '                    if (nameField.value === \'\' || nameField.dataset.autofilled === \'true\') {' . "\n";
    echo '                        nameField.value = groupNames[selectedId];' . "\n";
    echo '                        nameField.dataset.autofilled = \'true\';' . "\n";
    echo '                    }' . "\n";
    echo '                }' . "\n";
    echo '            });' . "\n";
    echo '            nameField.addEventListener(\'input\', function () {' . "\n";
    echo '                this.dataset.autofilled = \'false\';' . "\n";
    echo '            });' . "\n";
    echo '        }' . "\n";
    echo '    });' . "\n";
    echo '    </script>' . "\n";
}

echo $OUTPUT->footer();
