# Changelog

All notable changes to the Data Feed Export plugin will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2025-01-26

### Added
- **Dimension Ordering**: Dimensions are now exported in the exact order they are selected
- **Visual Order Badges**: Blue numbered badges show selection position on each checkbox
- **Reorder Panel**: New panel with up/down arrows to rearrange selected dimensions
- **Dimension Search**: Search bar to quickly filter and find dimensions
- **Auto-fill Name Button**: Generate feed name automatically from selected dimensions
- **Advanced Filter System**: Filter exported data with 10 different operators
  - Equals / Not equals
  - Contains / Does not contain
  - Starts with / Ends with
  - Matches regex / Does not match regex
  - Is empty / Is not empty
- **Searchable Filter Dropdowns**: Type-to-search functionality in filter dimension selection
- **Multiple Filters**: Support for multiple filters with AND logic
- **Delete All Feeds**: Admin button to delete all feeds at once (with double confirmation)
- **Filters Column**: New database column to store filter configurations

### Fixed
- CSV download now works correctly with proper HTTP headers
- Entry page and exit page data properly extracted from visit action details
- Output buffering issues resolved for clean file downloads
- DevicesDetection strpos() null parameter warning

### Changed
- Controller now extends PluginController for better download handling
- Improved error handling during CSV export
- Added UTF-8 BOM to CSV files for Excel compatibility

## [1.0.0] - 2025-01-14

### Added
- Initial release
- Create and manage data feed configurations
- Select from 50+ available dimensions
- Export visit log data as CSV
- Date range and period selection
- Row limit configuration
- Feed list with edit and delete options
