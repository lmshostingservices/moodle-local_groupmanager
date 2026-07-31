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
 * Plugin version and other meta-data.
 *
 * @package   local_groupmanager
 * @copyright 2025 Essay Grader AI
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_groupmanager';
$plugin->version   = 2026072300216;
$plugin->requires  = 2022041900;   // Moodle 4.0+
$plugin->supported  = [400, 500];  // Moodle 4.0 to 5.x
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '2.0.22'; // FIX: Added require_once(lib.php) as first statement in hook callback — Moodle 4.x fires hook listeners before auto-loading lib.php, so local_groupmanager_user_is_affected() was undefined when the assignment grader page triggered the before_standard_top_of_body_html hook. // FEAT: Configurable affected roles. New "Roles Subject to Restrictions" admin setting controls which Moodle roles are subject to group access banners, content blocking, and auto-suspend. Default: Students only (preserves existing behaviour). No DB schema changes.
