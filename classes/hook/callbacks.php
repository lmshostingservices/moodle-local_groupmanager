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
 * @copyright 2025 LMS Labs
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

        $courseid = (int)$COURSE->id;
        if ($courseid == SITEID) {
            return;
        }

        $state = \local_groupmanager_get_learner_state($courseid, (int)$USER->id);
        if (!$state || !$state->message || $state->blocked) {
            return;
        }

        // Shown as a standard Moodle notification inside the page content, so the
        // theme's fixed navigation bar can never cover it.
        $type = $state->state === 'ending' ? \core\output\notification::NOTIFY_WARNING
            : \core\output\notification::NOTIFY_INFO;
        \core\notification::add(
            \html_writer::tag('strong', $state->message) . ' ' . s($state->description),
            $type
        );
    }
}
