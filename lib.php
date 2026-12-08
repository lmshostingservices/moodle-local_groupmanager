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
 * Library functions for local_groupmanager.
 *
 * @package   local_groupmanager
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Determine whether a user is subject to group access restrictions.
 *
 * Replaces the raw capability check so that admins can configure which roles
 * are affected via Site Admin → Local plugins → Groups Management → "Roles
 * subject to restrictions". Site admins always bypass regardless of settings.
 *
 * @param context_course $context Course context.
 * @param int|null       $userid  Defaults to $USER->id.
 * @return bool True if this user IS subject to restrictions (should be checked).
 */
function local_groupmanager_user_is_affected($context, $userid = null) {
    global $USER;
    if ($userid === null) {
        $userid = $USER->id;
    }

    // Site admins always bypass.
    if (is_siteadmin($userid)) {
        return false;
    }

    // Build the list of affected role shortnames from admin settings.
    $rolemap = [
        'student'        => 'affect_student',
        'teacher'        => 'affect_teacher',
        'editingteacher' => 'affect_editingteacher',
        'manager'        => 'affect_manager',
    ];
    $affectedshortnames = [];
    foreach ($rolemap as $shortname => $configkey) {
        if (get_config('local_groupmanager', $configkey)) {
            $affectedshortnames[] = $shortname;
        }
    }

    // No roles configured → restrictions disabled for everyone.
    if (empty($affectedshortnames)) {
        return false;
    }

    // Check if the user holds any affected role in this course context.
    $userroles = get_user_roles($context, $userid, true);
    foreach ($userroles as $role) {
        if (in_array($role->shortname, $affectedshortnames)) {
            return true;
        }
    }

    return false;
}

/**
 * Extend course navigation with Groups Management link.
 * Works for both Moodle 4.x and 5.x
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_groupmanager_extend_navigation_course($navigation, $course, $context) {
    if (has_capability('local/groupmanager:view', $context)) {
        $url = new moodle_url('/local/groupmanager/index.php', ['courseid' => $course->id]);
        $node = navigation_node::create(
            get_string('managegroups', 'local_groupmanager'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'groupmanager',
            new pix_icon('i/group', '')
        );
        $navigation->add_node($node);
    }
}

/**
 * Add link to course settings.
 *
 * @param settings_navigation $settingsnav
 * @param context $context
 */
function local_groupmanager_extend_settings_navigation(settings_navigation $settingsnav, context $context) {
    if ($context->contextlevel != CONTEXT_COURSE) {
        return;
    }

    $course = get_course($context->instanceid);
    if (!$course || $course->id == SITEID) {
        return;
    }

    if (!has_capability('local/groupmanager:view', $context)) {
        return;
    }

    $coursenode = $settingsnav->find('courseadmin', navigation_node::TYPE_COURSE);
    if (!$coursenode) {
        return;
    }

    $usersnode = $coursenode->find('users', navigation_node::TYPE_CONTAINER);
    if ($usersnode) {
        $url = new moodle_url('/local/groupmanager/index.php', ['courseid' => $course->id]);
        $usersnode->add(
            get_string('managegroups', 'local_groupmanager'),
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'groupmanager',
            new pix_icon('i/group', '')
        );
    }
}


/**
 * Get managed group for a user in a course.
 *
 * @param int $courseid
 * @param int $userid
 * @return stdClass|null
 */
function local_groupmanager_get_user_managed_group($courseid, $userid) {
    global $DB;

    $usergroups = groups_get_user_groups($courseid, $userid);
    if (empty($usergroups[0])) {
        return null;
    }

    foreach ($usergroups[0] as $groupid) {
        $mg = $DB->get_record('local_groupmanager_groups', ['groupid' => $groupid, 'courseid' => $courseid, 'archived' => 0]);
        if ($mg) {
            return $mg;
        }
    }

    return null;
}

/**
 * Check if user has access based on group availability.
 *
 * @param int $courseid
 * @param int $userid
 * @return bool
 */
function local_groupmanager_user_has_access($courseid, $userid) {
    global $DB;

    $context = context_course::instance($courseid);
    if (!local_groupmanager_user_is_affected($context, $userid)) {
        return true;
    }

    $mg = local_groupmanager_get_user_managed_group($courseid, $userid);
    if (!$mg) {
        // User not in any managed group - safer default is to deny access
        // This prevents students escaping restrictions by not being in a group.
        return false;
    }

    if ($mg->manuallock) {
        return false;
    }

    $now = time();

    if ($now < $mg->startdate) {
        return false;
    }

    $enddate = $mg->enddate;
    if (!$enddate && $mg->duration) {
        $enddate = $mg->startdate + ($mg->duration * 86400);
    }

    if (!$enddate) {
        return true;
    }

    $override = $DB->get_record('local_groupmanager_overrides', [
        'managedgroupid' => $mg->id,
        'userid' => $userid,
    ]);
    if ($override && $override->extendeduntil && $override->extendeduntil > $now) {
        return true;
    }

    $graceend = $enddate + ($mg->graceperiod * 86400);

    return $now <= $graceend;
}

/**
 * Work out where a learner stands in their managed group's access period.
 *
 * @param int $courseid
 * @param int $userid
 * @return stdClass|null Null when the user is not restricted or not in a managed group.
 *         Otherwise an object with state (locked, upcoming, completed, ending or active),
 *         blocked (bool), message and description.
 */
function local_groupmanager_get_learner_state(int $courseid, int $userid): ?stdClass {
    global $DB;

    if (!local_groupmanager_user_is_affected(context_course::instance($courseid), $userid)) {
        return null;
    }
    $mg = local_groupmanager_get_user_managed_group($courseid, $userid);
    if (!$mg) {
        return null;
    }

    $now = time();
    $enddate = $mg->enddate;
    if (!$enddate && $mg->duration) {
        $enddate = $mg->startdate + ($mg->duration * DAYSECS);
    }
    $graceend = $enddate ? $enddate + ($mg->graceperiod * DAYSECS) : null;
    $override = $DB->get_record('local_groupmanager_overrides', ['managedgroupid' => $mg->id, 'userid' => $userid]);
    if ($override && $override->extendeduntil && $override->extendeduntil > $now) {
        $enddate = $override->extendeduntil;
        $graceend = $enddate;
    }

    $state = (object)['state' => 'active', 'blocked' => false, 'message' => '', 'description' => '', 'group' => $mg];
    if ($mg->manuallock) {
        $state->state = 'locked';
        $state->message = get_string('banner_locked', 'local_groupmanager');
        $state->description = get_string('banner_locked_desc', 'local_groupmanager');
    } else if ($now < $mg->startdate) {
        $state->state = 'upcoming';
        $state->message = get_string(
            'banner_upcoming',
            'local_groupmanager',
            userdate($mg->startdate, get_string('strftimedatefullshort'))
        );
        $state->description = get_string('banner_upcoming_desc', 'local_groupmanager');
    } else if ($graceend && $now > $graceend) {
        $state->state = 'completed';
        $state->message = get_string('banner_completed', 'local_groupmanager');
        $state->description = get_string('banner_completed_desc', 'local_groupmanager');
    } else if ($enddate) {
        $until = ($now > $enddate) ? $graceend : $enddate;
        $daysremaining = (int)ceil(($until - $now) / DAYSECS);
        if ($now > $enddate || $daysremaining <= 7) {
            $state->state = 'ending';
            $state->message = get_string('banner_ending', 'local_groupmanager', $daysremaining);
            $state->description = get_string('banner_ending_desc', 'local_groupmanager');
        }
    }
    $state->blocked = in_array($state->state, ['locked', 'upcoming', 'completed'])
        && get_config('local_groupmanager', 'blockaccess') !== '0';
    return $state;
}

/**
 * Keep learners out of a course outside their group's access period.
 *
 * Called by require_login() once the user may otherwise enter the course. Learners
 * whose group has not opened yet, has ended (after any grace period and extension)
 * or is locked are sent to a page that explains why.
 *
 * @param stdClass|int|null $courseorid
 * @param bool $autologinguest
 * @param cm_info|stdClass|null $cm
 * @param bool $setwantsurltome
 * @param bool $preventredirect
 */
function local_groupmanager_after_require_login(
    $courseorid = null,
    $autologinguest = null,
    $cm = null,
    $setwantsurltome = null,
    $preventredirect = null
): void {
    global $USER;

    if (during_initial_install() || !isloggedin() || isguestuser()) {
        return;
    }
    $courseid = is_object($courseorid) ? (int)$courseorid->id : (int)$courseorid;
    if (!$courseid || $courseid == SITEID) {
        return;
    }
    $state = local_groupmanager_get_learner_state($courseid, (int)$USER->id);
    if (!$state || !$state->blocked) {
        return;
    }
    if ($preventredirect || AJAX_SCRIPT || WS_SERVER || CLI_SCRIPT) {
        throw new moodle_exception('noaccess', 'local_groupmanager');
    }
    redirect(new moodle_url('/local/groupmanager/noaccess.php', ['id' => $courseid]));
}

/**
 * Update group status based on dates.
 *
 * @param stdClass $group
 * @return string New status
 */
function local_groupmanager_calculate_status($group) {
    if ($group->manuallock) {
        return 'locked';
    }

    if ($group->archived) {
        return 'archived';
    }

    $now = time();

    if ($now < $group->startdate) {
        return 'upcoming';
    }

    $enddate = $group->enddate;
    if (!$enddate && $group->duration) {
        $enddate = $group->startdate + ($group->duration * 86400);
    }

    if (!$enddate) {
        return 'active';
    }

    $graceend = $enddate + ($group->graceperiod * 86400);

    if ($now > $graceend) {
        return 'completed';
    }

    if ($now > $enddate) {
        return 'ending';
    }

    $daysremaining = ceil(($enddate - $now) / 86400);
    if ($daysremaining <= 7) {
        return 'ending';
    }

    return 'active';
}

/**
 * Log an action for audit trail.
 *
 * @param int $managedgroupid
 * @param int $courseid
 * @param string $action
 * @param mixed $oldvalue
 * @param mixed $newvalue
 * @param string $description
 */
function local_groupmanager_log_action($managedgroupid, $courseid, $action, $oldvalue = null, $newvalue = null, $description = '') {
    global $DB, $USER;

    $log = new stdClass();
    $log->managedgroupid = $managedgroupid;
    $log->courseid = $courseid;
    $log->userid = $USER->id ?? 0;
    $log->action = $action;
    $log->oldvalue = $oldvalue ? json_encode($oldvalue) : null;
    $log->newvalue = $newvalue ? json_encode($newvalue) : null;
    $log->description = $description;
    $log->ipaddress = getremoteaddr();
    $log->timecreated = time();

    $DB->insert_record('local_groupmanager_logs', $log);
}

/**
 * Get status badge HTML.
 *
 * @param string $status
 * @return string HTML
 */
function local_groupmanager_status_badge($status) {
    $classes = [
        'upcoming' => 'gm-badge-upcoming',
        'active' => 'gm-badge-active',
        'ending' => 'gm-badge-ending',
        'completed' => 'gm-badge-completed',
        'locked' => 'gm-badge-locked',
        'archived' => 'gm-badge-archived',
    ];

    $class = $classes[$status] ?? 'gm-badge-default';
    $label = get_string('status_' . $status, 'local_groupmanager');

    return '<span class="gm-status-badge ' . $class . '">' . $label . '</span>';
}

/**
 * Fragment for AJAX group form.
 *
 * @param array $args
 * @return string HTML
 */
function local_groupmanager_output_fragment_group_form($args) {
    global $CFG;
    require_once($CFG->dirroot . '/local/groupmanager/classes/form/group_form.php');

    $courseid = $args['courseid'];
    $groupid = $args['groupid'] ?? 0;

    $form = new \local_groupmanager\form\group_form(null, [
        'courseid' => $courseid,
        'groupid' => $groupid,
    ]);

    return $form->render();
}

/**
 * Suspend all active enrolments for a user in a course.
 * Only suspends existing enrolments — does not touch users not enrolled.
 *
 * @param int $courseid
 * @param int $userid
 */
function local_groupmanager_suspend_user_enrolments($courseid, $userid) {
    global $DB;
    $instances = $DB->get_records('enrol', ['courseid' => $courseid]);
    foreach ($instances as $instance) {
        $plugin = enrol_get_plugin($instance->enrol);
        if (!$plugin) {
            continue;
        }
        $ue = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
        if ($ue && $ue->status == ENROL_USER_ACTIVE) {
            $plugin->update_user_enrol($instance, $userid, ENROL_USER_SUSPENDED);
        }
    }
}

/**
 * Re-activate all suspended enrolments for a user in a course.
 *
 * @param int $courseid
 * @param int $userid
 */
function local_groupmanager_reactivate_user_enrolments($courseid, $userid) {
    global $DB;
    $instances = $DB->get_records('enrol', ['courseid' => $courseid]);
    foreach ($instances as $instance) {
        $plugin = enrol_get_plugin($instance->enrol);
        if (!$plugin) {
            continue;
        }
        $ue = $DB->get_record('user_enrolments', ['enrolid' => $instance->id, 'userid' => $userid]);
        if ($ue && $ue->status == ENROL_USER_SUSPENDED) {
            $plugin->update_user_enrol($instance, $userid, ENROL_USER_ACTIVE);
        }
    }
}

// REMOVED: cm_info_dynamic and cm_info_view hooks
// These hooks are INEFFECTIVE in Moodle 4.2+ because:
// 1. Moodle evaluates availability conditions BEFORE these hooks run
// 2. Course modinfo is cached before visibility hooks execute
// 3. set_user_visible(false) does not affect course index, mobile views, or completion
// The CORRECT solution is to use availability_groupmanager plugin which implements
// Availability\condition::is_available() - this runs BEFORE modinfo is cached.
// See: availability/condition/groupmanager/classes/condition.php.
