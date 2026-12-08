# Changelog - Groups Management Local Plugin

All notable changes to this plugin will be documented in this file.

## [2.0.26] - 2026-12-08

### Changed
- Settings help, the unlock message and file headers say LMS Labs instead of an old product name.
- Privacy: the plugin now declares the lms-labs.com unlock check as an outside service (only the Site ID and API key are sent, no user data).

## [2.0.25] - 2026-12-08

### Fixed
- **Learners are kept out of a course outside their group's access period.** Until now only a banner was shown: a learner whose intake had not opened yet could still open the course and its activities. Learners whose group has not started, has ended (after any grace period and extension) or is locked are now sent to a "Course not available" page that says why and when it opens. A new setting, "Block access outside the access period" (on by default), turns this off if you only want the notice.
- The learner notice ("Your course access ends in 3 days") is now a standard Moodle notification inside the page. It used to be added at the very top of the page, where the theme's fixed navigation bar covered it.
- A settings heading that was hard-coded English is now translatable; file headers credit LMS Labs.

## [2.0.24] - 2026-12-07

### Changed
- Supports Moodle 5.3. The declared supported range now runs to Moodle 5.3 (tested on 5.3.2), so the plugins overview no longer warns that this plugin does not support the site's Moodle version. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## [2.0.3] - 2025-12-24

### Fixed
- Course selector page now shown when accessed without courseid parameter
- Prevents "missing required parameter" error when accessed from AI Quick Links dropdown

## [2.0.2] - 2025-12-22

### Changed
- Added official Moodle 5.x compatibility declaration (`$plugin->supported = [400, 500]`)



## [2.0.1] - 2025-12-20

### Changed
- Migrated to centralized download architecture
- Updated versioned ZIP filename

## [2.0.0] - 2025-12-01

### Added
- Enhanced group management
- Bulk operations
- Auto-grouping rules
- Integration with availability_groupmanager

## [1.0.0] - 2025-06-01

### Added
- Initial release
- Group management interface
- Moodle 4.0+ compatibility
