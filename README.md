# Data Feed Export Plugin for Matomo

A powerful Matomo plugin that allows you to create customizable data feed configurations and export visit log data as CSV files with selected dimensions, custom ordering, and advanced filtering capabilities.

## Features

### 📊 Customizable Data Feeds
- Create multiple feed configurations for different export needs
- Select from 50+ available dimensions (visitor data, referrers, devices, locations, e-commerce, etc.)
- Save feed configurations for repeated use

### 🔢 Dimension Ordering
- **Selection Order Tracking**: Dimensions are exported in the exact order you select them
- **Visual Order Badges**: Blue numbered badges show the position of each selected dimension
- **Reorder Panel**: Use up/down arrows to rearrange dimensions after selection
- **Auto-fill Name**: Generate feed names automatically from selected dimensions

### 🔍 Search & Filter
- **Dimension Search**: Quickly find dimensions with the search bar
- **Advanced Filters**: Filter exported data with 10 different operators:
  - Equals / Not equals
  - Contains / Does not contain
  - Starts with / Ends with
  - Matches regex / Does not match regex
  - Is empty / Is not empty
- **Searchable Filter Dropdowns**: Type to search when selecting filter dimensions
- **Multiple Filters**: Add multiple filters with AND logic

### 📥 CSV Export
- Download visit data as CSV files
- UTF-8 BOM included for Excel compatibility
- Proper entry/exit page extraction from visit actions
- Configurable date range and row limits

## Screenshots

### Main Interface
![Main Interface](screenshots/main-interface.png)
*The main Data Feed Export interface showing the list of configured feeds*

### Dimension Selection with Order Badges
![Dimension Selection](screenshots/dimension-selection.png)
*Select dimensions with visual order badges and search functionality*

### Reorder Panel
![Reorder Panel](screenshots/reorder-panel.png)
*Reorder selected dimensions using the arrow buttons*

### Filter Configuration
![Filter Configuration](screenshots/filter-configuration.png)
*Configure advanced filters with searchable dimension dropdowns*

### Export Dialog
![Export Dialog](screenshots/export-dialog.png)
*Set date range and export your data as CSV*

## Installation

1. Download or clone this repository into your Matomo plugins directory:
   ```bash
   cd /path/to/matomo/plugins
   git clone https://github.com/Chardonneaur/DataFeedExport.git
   ```

2. Activate the plugin in Matomo:
   - Go to **Administration > Plugins**
   - Find "Data Feed Export" in the list
   - Click **Activate**

3. The plugin will automatically create the required database table on activation.

## Usage

### Creating a Feed

1. Navigate to **Administration > Data Feed Export**
2. Click **+ Create New Feed**
3. Enter a feed name and optional description
4. Select dimensions by clicking checkboxes (order matters!)
5. Optionally add filters to narrow down the exported data
6. Click **Save Feed**

### Selecting Dimensions

- **Click checkboxes** to select dimensions - they'll be numbered in selection order
- **Use the search bar** to quickly find specific dimensions
- **Quick select buttons**:
  - *Select All*: Select all dimensions
  - *Deselect All*: Clear selection
  - *Select Common*: Select frequently used dimensions
- **Auto-fill button**: Generate a feed name from selected dimensions

### Reordering Dimensions

After selecting dimensions, use the **Selected Fields** panel below the checkbox list:
- Click **▲** to move a dimension up
- Click **▼** to move a dimension down
- Click **✕** to remove a dimension

### Adding Filters

1. Click **+ Add Filter** in the Filters section
2. Select a dimension from the searchable dropdown
3. Choose an operator (equals, contains, regex, etc.)
4. Enter the filter value (not needed for "is empty" / "is not empty")
5. Add more filters as needed (all filters must match - AND logic)

### Exporting Data

1. Click **Export CSV** on a saved feed
2. Select the period (Day, Week, Month, Year, or Range)
3. Enter the date (e.g., "today", "yesterday", "2024-01-15")
4. Set the maximum number of rows
5. Click **Download CSV**

## Available Dimensions

### Visit Information
- Visit ID, Visitor ID, IP Address, Fingerprint, User ID
- Server Date/Time, Visit Duration, Number of Actions
- Days Since First/Last Visit, Visit Count

### Referrer Data
- Referrer Type, Name, Keyword, URL
- Search Engine details, Social Network details

### Device & Browser
- Device Type, Brand, Model
- Operating System (name, version, code)
- Browser (name, version, family)
- Screen Resolution, Plugins

### Location
- Continent, Country, Region, City
- Latitude, Longitude
- Language

### Pages
- Entry Page Title & URL
- Exit Page Title & URL

### E-commerce
- Revenue, Conversions, Items
- Abandoned Carts data

### Other
- Goal Conversions, Events, Site Searches

## API Methods

The plugin provides the following API methods:

| Method | Description |
|--------|-------------|
| `getAvailableDimensionsList` | Get all available dimensions |
| `getFeeds` | Get all feeds for a site |
| `getFeed` | Get a specific feed |
| `createFeed` | Create a new feed |
| `updateFeed` | Update an existing feed |
| `deleteFeed` | Delete a feed |
| `deleteAllFeeds` | Delete all feeds for a site |
| `exportFeed` | Export feed data as CSV |

## Database Schema

The plugin creates a `datafeed` table with the following structure:

| Column | Type | Description |
|--------|------|-------------|
| `idfeed` | INT | Primary key |
| `idsite` | INT | Associated Matomo site ID |
| `login` | VARCHAR(100) | Creator's login |
| `name` | VARCHAR(255) | Feed name |
| `description` | VARCHAR(500) | Optional description |
| `dimensions` | TEXT | JSON array of selected dimensions |
| `filters` | TEXT | JSON array of filter configurations |
| `ts_created` | TIMESTAMP | Creation timestamp |
| `deleted` | TINYINT | Soft delete flag |

## Filter Operators

| Operator | Description | Example |
|----------|-------------|---------|
| `equals` | Exact match | country = "France" |
| `not_equals` | Not exact match | country ≠ "France" |
| `contains` | Contains substring (case-insensitive) | url contains "product" |
| `not_contains` | Does not contain substring | url not contains "admin" |
| `starts_with` | Starts with string | url starts with "https" |
| `ends_with` | Ends with string | url ends with ".pdf" |
| `regex` | Matches regular expression | url matches "product-[0-9]+" |
| `not_regex` | Does not match regex | url not matches "test\|staging" |
| `is_empty` | Field is empty or null | userId is empty |
| `is_not_empty` | Field has a value | userId is not empty |

## Requirements

- Matomo 4.x or 5.x
- PHP 7.4 or higher
- MySQL 5.7 or higher

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

This plugin is licensed under the GPL v3 or later. See the [LICENSE](LICENSE) file for details.

## Support

- **Issues**: [GitHub Issues](https://github.com/Chardonneaur/DataFeedExport/issues)
- **Matomo Forums**: [forum.matomo.org](https://forum.matomo.org)

## Changelog

### Version 1.2.0
- Removed public token-based access feature (public.php and datafeed_root.php)
- Simplified authentication model - feeds now require Matomo authentication only
- Removed `regenerateToken` and `exportFeedByToken` API methods
- Cleaned up database schema by removing token column

### Version 1.1.0
- Added dimension selection order tracking with visual badges
- Added reorder panel with up/down arrows
- Added dimension search bar
- Added auto-fill feed name button
- Added advanced filter system with 10 operators
- Added searchable dropdown for filter dimensions
- Added "Delete All Feeds" button
- Fixed CSV download functionality
- Fixed entry/exit page data extraction

### Version 1.0.0
- Initial release
- Basic feed creation and CSV export

---

Made with ❤️ for the Matomo community
