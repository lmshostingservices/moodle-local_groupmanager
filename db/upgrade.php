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
 * Upgrade steps for local_groupmanager.
 *
 * @package    local_groupmanager
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_local_groupmanager_upgrade($oldversion) {

    // v2.0.12: FIX — unlock_verifier.php switched from raw PHP curl_init() to Moodle's \curl
    // class (require_once $CFG->libdir/filelib.php). Raw curl_init() bypassed Moodle's SSL
    // cert bundle, causing silent API call failures on Moodle hosting environments.
    // Moodle \curl uses the correct CA bundle and respects proxy settings.
    // No DB schema changes. version.php → 2026041000212.
    if ($oldversion < 2026041000212) {
        upgrade_plugin_savepoint(true, 2026041000212, 'local', 'groupmanager');
    }

    // v2.0.13: FIX — unlock_verifier no longer caches negative (unlocked=false) results.
    // Previously a 1-hour cached negative would block the unlock from being detected after
    // the admin paid for it on lms-labs.com. Fix: negative results are never written
    // to cache; positive results are cached for 24 hours. Added permanent DB flag
    // (unlocked_permanently) via set_config so once unlocked the API is never hit again,
    // surviving all cache purges and Moodle upgrades. No DB schema changes.
    // version.php → 2026062300213.
    if ($oldversion < 2026062300213) {
        upgrade_plugin_savepoint(true, 2026062300213, 'local', 'groupmanager');
    }

    // v2.0.14: FIX — course selector now uses get_user_capability_course() instead of
    // enrol_get_my_courses() so admins/managers who are not enrolled in every course can
    // still see all courses in the Groups Management landing page. No DB schema changes.
    // version.php → 2026062900001.
    if ($oldversion < 2026062900001) {
        upgrade_plugin_savepoint(true, 2026062900001, 'local', 'groupmanager');
    }

    // v2.0.15: FEAT — all native Moodle groups now visible below the managed groups table.
    // Admins see every group in the course; unmanaged ones get a "Set Up" button that
    // pre-selects the group in edit.php via the new pregroupid URL param. No DB schema changes.
    // version.php → 2026062900002.
    if ($oldversion < 2026062900002) {
        upgrade_plugin_savepoint(true, 2026062900002, 'local', 'groupmanager');
    }

    // v2.0.16: UX — bulk import now uses start/end date pickers instead of a duration
    // (days) field. Date picker values are converted to Unix timestamps in JS before POST.
    // No DB schema changes. version.php → 2026062900003.
    if ($oldversion < 2026062900003) {
        upgrade_plugin_savepoint(true, 2026062900003, 'local', 'groupmanager');
    }

    // v2.0.17: FEAT — Auto-suspend expired enrolments. New "Auto-Suspend Expired Students"
    // setting in plugin admin. When enabled, the nightly cron (update_status_task) suspends
    // Moodle enrolments for students whose group grace period has ended. Enrolments are
    // re-activated automatically when an individual override extends access or the group
    // end date is pushed forward. No DB schema changes. version.php → 2026062900004.
    if ($oldversion < 2026062900004) {
        upgrade_plugin_savepoint(true, 2026062900004, 'local', 'groupmanager');
    }

    if ($oldversion < 2026072000005) {
        // AFFECTED-ROLES-SETTING (v2.0.18): New admin setting "Roles Subject to Restrictions"
        // lets admins choose which Moodle roles (student, teacher, editingteacher, manager) are
        // subject to group access banners, content blocking, and auto-suspend. Replaces the
        // hard-coded capability check with a role-shortname lookup against plugin config.
        // Default config (affect_student=1, others=0) preserves the existing behaviour.
        // No DB schema changes.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['lib.php', 'version.php', 'settings.php', 'db/upgrade.php',
                      'classes/hook/callbacks.php', 'classes/task/update_status_task.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) {
                    opcache_invalidate($_full, true);
                }
            }
        }
        upgrade_plugin_savepoint(true, 2026072000005, 'local', 'groupmanager');
    }

    if ($oldversion < 2026072300213) {
        // FIX-API-DOMAIN: Updated all API endpoint URLs from lms-labs.com to lms-labs.com.
        // lms-labs.com has no DNS resolution from Moodle server side; lms-labs.com is the
        // correct working domain. All ajax.php, api_client, unlock_verifier, lib.php calls updated.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) {
                    opcache_invalidate($_full, true);
                }
            }
        } elseif (function_exists('opcache_reset')) {
            opcache_reset();
        }
        upgrade_plugin_savepoint(true, 2026072300213, 'local', 'groupmanager');
    }

    if ($oldversion < 2026072300214) {
        // FIX-API-DOMAIN: Reverted API endpoint to lms-labs.com (correct domain).
        // essaygraderai.app was the original single-plugin domain; lms-labs.com is correct.
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300214, 'local', 'groupmanager');
    }

    if ($oldversion < 2026072300215) {
        // Domain update: lms-labs.com → lms-labs.com
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'lib.php', 'db/upgrade.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) { opcache_invalidate($_full, true); }
            }
        } elseif (function_exists('opcache_reset')) { opcache_reset(); }
        upgrade_plugin_savepoint(true, 2026072300215, 'local', 'groupmanager');
    }

    return true;
}