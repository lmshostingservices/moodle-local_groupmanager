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
 * Explains to a learner why a course is not open to them right now.
 *
 * @package   local_groupmanager
 * @copyright 2026 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);

// No course is passed here, so the access-period check does not send the learner back.
require_login();

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/groupmanager/noaccess.php', ['id' => $courseid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('noaccess_title', 'local_groupmanager'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => context_course::instance($courseid)]));

$state = local_groupmanager_get_learner_state($courseid, (int)$USER->id);
if (!$state || !$state->blocked) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('noaccess_title', 'local_groupmanager'));
echo $OUTPUT->notification(
    html_writer::tag('strong', $state->message) . ' ' . s($state->description),
    \core\output\notification::NOTIFY_INFO,
    false
);
echo $OUTPUT->single_button(new moodle_url('/my/'), get_string('gotodashboard', 'local_groupmanager'), 'get');
echo $OUTPUT->footer();
