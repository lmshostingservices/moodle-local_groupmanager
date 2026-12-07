# Changelog - Groups Management Local Plugin

All notable changes to this plugin will be documented in this file.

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
