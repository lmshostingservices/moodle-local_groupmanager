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
 * Language strings for local_groupmanager.
 *
 * @package   local_groupmanager
 * @copyright 2025 LMS Labs
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['access_ended'] = 'Access period has ended';
$string['access_notstarted'] = 'Access opens on {$a}';
$string['access_restricted'] = 'Access restricted by group schedule';
$string['accessintegrity'] = 'Access Integrity';
$string['accesstimeline'] = 'Access Timeline';
$string['action_archived'] = 'Group archived';
$string['action_created'] = 'Group created';
$string['action_dates_changed'] = 'Dates changed';
$string['action_extension_granted'] = 'Extension granted';
$string['action_extension_removed'] = 'Extension removed';
$string['action_locked'] = 'Group locked';
$string['action_status_changed'] = 'Status changed';
$string['action_unlocked'] = 'Group unlocked';
$string['action_updated'] = 'Group updated';
$string['actions'] = 'Actions';
$string['activeintake'] = 'Active Intake';
$string['addnewgroup'] = 'Add New Intake Group';
$string['affect_editingteacher'] = 'Editing Teachers';
$string['affect_editingteacher_desc'] = 'Editing Teachers (role: editingteacher) are subject to group access restrictions. Leave unticked to allow editing teachers to access courses freely regardless of group dates.';
$string['affect_manager'] = 'Managers';
$string['affect_manager_desc'] = 'Managers (role: manager) are subject to group access restrictions. It is recommended to leave this unticked so managers can always access courses for administrative purposes.';
$string['affect_student'] = 'Students';
$string['affect_student_desc'] = 'Students (role: student) are subject to group start/end date restrictions and access banners.';
$string['affect_teacher'] = 'Non-Editing Teachers';
$string['affect_teacher_desc'] = 'Non-Editing Teachers (role: teacher) are subject to group access restrictions. Tick this if non-editing teachers should see banners and be blocked when a group period has ended.';
$string['affected_roles_heading'] = 'Roles Subject to Restrictions';
$string['affected_roles_heading_desc'] = 'Choose which Moodle roles are subject to group access restrictions (banners, content blocking, auto-suspend, and cron checks). Roles not ticked here bypass all restrictions. Default: Students only.';
$string['apicredentials'] = 'API Credentials';
$string['apicredentials_desc'] = 'Enter your LMS Labs credentials to enable plugin unlock verification. These credentials are available from your LMS Labs dashboard at lms-labs.com.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API Key from the LMS Labs dashboard.';
$string['archive'] = 'Archive';
$string['auditlog'] = 'Audit Log';
$string['auditready'] = 'Audit Ready';
$string['autosuspend'] = 'Auto-Suspend Expired Students';
$string['autosuspend_desc'] = 'When enabled, the nightly cron task will automatically suspend the Moodle enrolment of any student whose group access period (including grace period) has ended. Suspended students remain enrolled in Moodle but are hidden from the active participants list. Their enrolment is automatically re-activated if their access period is extended via an individual override or the group end date is pushed forward.';
$string['banner_active'] = 'Intake active: {$a}';
$string['banner_completed'] = 'This course access period has ended.';
$string['banner_completed_desc'] = 'Please contact your trainer if you require an extension.';
$string['banner_ending'] = 'Your course access ends in {$a} days';
$string['banner_ending_desc'] = 'Please complete outstanding activities.';
$string['banner_locked'] = 'This course is currently locked.';
$string['banner_locked_desc'] = 'Please contact your administrator for assistance.';
$string['banner_upcoming'] = 'Your course will open on {$a}';
$string['banner_upcoming_desc'] = 'You\'ll gain full access on this date.';
$string['blockaccess'] = 'Block access outside the access period';
$string['blockaccess_desc'] = 'When enabled, learners whose group has not opened yet, has ended (after any grace period and extension) or is locked cannot open the course or its activities. They see a page that explains why. When disabled, they can still open the course and only see a notice.';
$string['bulkimport'] = 'Quick Import';
$string['bulkimport_desc'] = 'Quickly add existing course groups as managed intakes with default settings.';
$string['bulkimport_success'] = '{$a} intake group(s) imported successfully. You can edit individual settings as needed.';
$string['centralconfig_fallback'] = '(Fallback - Central Config takes priority if installed)';
$string['compliancereport'] = 'Compliance Report';
$string['compliancestatus'] = 'Compliance Status';
$string['createnewgroup'] = 'Create New Group';
$string['currentstatus'] = 'Current Status';
$string['debug_mode'] = 'Enable Debug Mode';
$string['debug_mode_desc'] = 'When enabled, detailed logs are written for each activity showing: user group membership, access check results, dates, and restriction actions. Check your PHP error log or enable Developer debugging in Site Administration > Development > Debugging.';
$string['debugging'] = 'Debugging';
$string['debugging_desc'] = 'Enable debug mode to troubleshoot activity visibility issues. Debug output appears in PHP error logs and on-screen when Developer debugging is enabled in Moodle.';
$string['defaultgraceperiod'] = 'Default Grace Period';
$string['defaultgraceperiod_desc'] = 'Default number of days to allow after end date before full lockout.';
$string['defaultvisibility'] = 'Default Visibility Mode';
$string['defaultvisibility_desc'] = 'How content should appear to students outside the access window by default.';
$string['delete'] = 'Delete';
$string['duration'] = 'Duration';
$string['duration_days'] = '{$a} days';
$string['duration_help'] = 'Number of days from the start date until access ends. This is useful for rolling intakes where each student gets the same amount of time. Only used when End Date is not set.';
$string['edit'] = 'Edit';
$string['editgroup'] = 'Edit Intake Group';
$string['enablenotifications'] = 'Enable Notifications';
$string['enablenotifications_desc'] = 'Send email notifications for intake events.';
$string['enddate'] = 'End Date';
$string['enddate_help'] = 'The fixed date when access will end. Leave blank if you prefer to use duration (number of days) instead. If both are set, the end date takes priority.';
$string['endsdate'] = 'Ends {$a}';
$string['enrolledusers'] = 'Enrolled';
$string['error_cannotdelete'] = 'Cannot delete group with enrolled students';
$string['error_endbeforestart'] = 'End date must be after start date';
$string['error_groupalreadymanaged'] = 'This group is already managed';
$string['error_invaliddate'] = 'Invalid date';
$string['error_nogroupselected'] = 'Please select a group';
$string['exportcsv'] = 'Export CSV';
$string['exportpdf'] = 'Export PDF';
$string['exportreport'] = 'Export Report';
$string['extendaccess'] = 'Extend Access';
$string['extenduntil'] = 'Extend Until';
$string['extensiongranted'] = 'Extension granted successfully';
$string['gotodashboard'] = 'Go to my dashboard';
$string['graceperiod'] = 'Grace Period';
$string['graceperiod_help'] = 'Extra days after the end date before content is fully locked. During this grace period, students see an "Ending Soon" warning banner but can still access content to complete their work.';
$string['grantextension'] = 'Grant Extension';
$string['grouparchived'] = 'Group has been archived';
$string['groupavailability'] = 'Group Availability';
$string['groupcreated'] = 'Intake group created successfully';
$string['grouplocked'] = 'Group has been locked';
$string['groupmanager:bypass'] = 'Bypass group availability restrictions';
$string['groupmanager:manage'] = 'Manage group availability windows';
$string['groupmanager:override'] = 'Override group availability';
$string['groupmanager:view'] = 'View group availability status';
$string['groupmanager:viewreports'] = 'View group availability reports';
$string['groupname'] = 'Group Name';
$string['groupunlocked'] = 'Group has been unlocked';
$string['groupupdated'] = 'Intake group updated successfully';
$string['importselected'] = 'Import Selected Groups';
$string['intakemanagement'] = 'Intake Management';
$string['intakename'] = 'Intake Name';
$string['intakename_help'] = 'A descriptive name for this intake period, e.g., "2025 Jan-Mar Intake" or "February 2025 Cohort". This name appears in the management table and student banners.';
$string['intakereport'] = 'Intake Report';
$string['linkexistinggroup'] = 'Link Existing Group';
$string['lock'] = 'Lock';
$string['managegroups'] = 'Groups Management';
$string['manualoverride'] = 'Manual Override';
$string['modulename'] = 'Groups Management';
$string['noaccess'] = 'You cannot open this course at the moment.';
$string['noaccess_title'] = 'Course not available';
$string['noactiveintake'] = 'No active intake';
$string['noavailablegroups'] = 'No available groups to import';
$string['noavailablegroups_desc'] = 'All existing course groups are already being managed, or no groups exist in this course yet.';
$string['noearlyaccess'] = 'No early access incidents';
$string['nolateaccess'] = 'No late access incidents';
$string['notifybeforeend'] = 'Notify Days Before End';
$string['notifybeforeend_desc'] = 'Number of days before intake ends to send warning notification.';
$string['overridecount'] = '{$a} override(s) applied';
$string['overridereason'] = 'Override Reason';
$string['overridereason_help'] = 'Provide a reason for this override. This will be recorded in the audit log.';
$string['overridewarning'] = 'You are overriding cohort availability rules. This action will be logged for audit purposes.';
$string['pluginname'] = 'Groups Management';
$string['privacy:metadata:lmslabs'] = 'The plugin asks lms-labs.com whether this site has unlocked it. No user data is sent.';
$string['privacy:metadata:lmslabs:siteid'] = 'The Site ID and API key that identify this Moodle site at lms-labs.com.';
$string['privacy:metadata:local_groupmanager_logs'] = 'Audit log of group availability changes';
$string['privacy:metadata:local_groupmanager_logs:action'] = 'The action performed';
$string['privacy:metadata:local_groupmanager_logs:timecreated'] = 'When the action occurred';
$string['privacy:metadata:local_groupmanager_logs:userid'] = 'User who made the change';
$string['privacy:metadata:local_groupmanager_overrides'] = 'Individual student access overrides';
$string['privacy:metadata:local_groupmanager_overrides:reason'] = 'Reason for the override';
$string['privacy:metadata:local_groupmanager_overrides:userid'] = 'Student receiving the override';
$string['selectgroup'] = 'Select Moodle Group';
$string['selectgroup_help'] = 'Choose an existing Moodle group to manage, or select "Create new group" to automatically create one. The group will have time-controlled access applied to all its members.';
$string['settings'] = 'Groups Management Settings';
$string['settings_desc'] = 'Configure default behaviour for Groups Management across all courses.';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your unique Site ID from the LMS Labs dashboard.';
$string['startdate'] = 'Start Date';
$string['startdate_help'] = 'The date when students in this group will gain access to course content. Before this date, students will see an "Upcoming" banner and content will be restricted based on your visibility setting.';
$string['startsdate'] = 'Starts {$a}';
$string['status'] = 'Status';
$string['status_active'] = 'Active';
$string['status_archived'] = 'Archived';
$string['status_completed'] = 'Completed';
$string['status_ending'] = 'Ending Soon';
$string['status_locked'] = 'Locked';
$string['status_upcoming'] = 'Upcoming';
$string['task_updatestatus'] = 'Update group availability status';
$string['unlock'] = 'Unlock';
$string['unlock_required'] = 'This plugin requires 1000 AI credits to unlock. Please visit your LMS Labs dashboard at lms-labs.com to unlock this plugin.';
$string['viewauditlog'] = 'View Audit Log';
$string['viewdetails'] = 'View Details';
$string['visibility'] = 'Content Visibility';
$string['visibility_greyed'] = 'Greyed out (visible but inaccessible)';
$string['visibility_help'] = 'Controls how course content appears to students outside their access window. "Hidden" completely hides locked content. "Greyed out" shows content titles but prevents access, helping students see what\'s coming.';
$string['visibility_hidden'] = 'Hidden (content not visible)';
