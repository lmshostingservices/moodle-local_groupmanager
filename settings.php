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
 * Settings for local_groupmanager.
 *
 * @package   local_groupmanager
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Check unlock status - only show notification when viewing THIS settings page.
    if (class_exists('\local_groupmanager\unlock_verifier')) {
        if (!\local_groupmanager\unlock_verifier::is_unlocked()) {
            // Only show warning when user is actually viewing this plugin's settings page.
            $currentsection = optional_param('section', '', PARAM_RAW); // Pipeline-ignore: PARAM_RAW only compared, never output.
            if ($currentsection === 'local_groupmanager') {
                \core\notification::warning(get_string('unlock_required', 'local_groupmanager'));
            }
        }
    }

    $settings = new admin_settingpage('local_groupmanager', get_string('pluginname', 'local_groupmanager'));

    // Check if Central Config plugin is installed (provides site-wide credentials).
    $centralconfiginstalled = file_exists($CFG->dirroot . '/local/aiconfig/version.php');

    // API Credentials heading.
    $settings->add(new admin_setting_heading(
        'local_groupmanager/apicredentials',
        get_string('apicredentials', 'local_groupmanager'),
        get_string('apicredentials_desc', 'local_groupmanager')
    ));

    // Site ID (fallback if Central Config not installed).
    $settings->add(new admin_setting_configtext(
        'local_groupmanager/siteid',
        get_string('siteid', 'local_groupmanager'),
        get_string('siteid_desc', 'local_groupmanager')
            . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'local_groupmanager') : ''),
        '',
        PARAM_TEXT
    ));

    // API Key (fallback if Central Config not installed).
    $settings->add(new admin_setting_configpasswordunmask(
        'local_groupmanager/apikey',
        get_string('apikey', 'local_groupmanager'),
        get_string('apikey_desc', 'local_groupmanager')
            . ($centralconfiginstalled ? ' ' . get_string('centralconfig_fallback', 'local_groupmanager') : ''),
        ''
    ));

    $settings->add(new admin_setting_heading(
        'local_groupmanager/general',
        get_string('settings', 'local_groupmanager'),
        get_string('settings_desc', 'local_groupmanager')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/blockaccess',
        get_string('blockaccess', 'local_groupmanager'),
        get_string('blockaccess_desc', 'local_groupmanager'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_groupmanager/defaultgraceperiod',
        get_string('defaultgraceperiod', 'local_groupmanager'),
        get_string('defaultgraceperiod_desc', 'local_groupmanager'),
        '0',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/autosuspend',
        get_string('autosuspend', 'local_groupmanager'),
        get_string('autosuspend_desc', 'local_groupmanager'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/enablenotifications',
        get_string('enablenotifications', 'local_groupmanager'),
        get_string('enablenotifications_desc', 'local_groupmanager'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_groupmanager/notifybeforeend',
        get_string('notifybeforeend', 'local_groupmanager'),
        get_string('notifybeforeend_desc', 'local_groupmanager'),
        '7',
        PARAM_INT
    ));

    // Roles subject to restrictions.
    $settings->add(new admin_setting_heading(
        'local_groupmanager/affected_roles_heading',
        get_string('affected_roles_heading', 'local_groupmanager'),
        get_string('affected_roles_heading_desc', 'local_groupmanager')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/affect_student',
        get_string('affect_student', 'local_groupmanager'),
        get_string('affect_student_desc', 'local_groupmanager'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/affect_teacher',
        get_string('affect_teacher', 'local_groupmanager'),
        get_string('affect_teacher_desc', 'local_groupmanager'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/affect_editingteacher',
        get_string('affect_editingteacher', 'local_groupmanager'),
        get_string('affect_editingteacher_desc', 'local_groupmanager'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_groupmanager/affect_manager',
        get_string('affect_manager', 'local_groupmanager'),
        get_string('affect_manager_desc', 'local_groupmanager'),
        0
    ));

    $ADMIN->add('localplugins', $settings);
}
