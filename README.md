# Database Table Inspector

A WordPress plugin that analyzes your database tables to identify unused tables and their associated plugins for safe cleanup.

## Features

- **Comprehensive Table Analysis** - Scans all database tables and categorizes them by plugin
- **Usage Detection** - Searches through your codebase to determine if tables are actually being used
- **Plugin Identification** - Automatically identifies which plugin created each table
- **Safe Deletion** - Provides a safe way to delete unused tables with confirmation
- **Detailed Information** - Shows table size, row count, creation date, and usage status
- **User-Friendly Interface** - Clean admin interface with modal details and status indicators

## Installation

1. Upload the plugin files to the `/wp-content/plugins/database-table-inspector` directory
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Navigate to **Tools > DB Inspector** to access the database analysis tools

## Usage

### Viewing Table Analysis

1. Go to **Tools > DB Inspector** in your WordPress admin
2. The plugin will automatically analyze all tables with your WordPress prefix
3. Tables are categorized by plugin, with unknown tables listed separately
4. Each table shows:
   - Table name and short name
   - Size in MB
   - Number of rows
   - Creation date
   - Usage status (In Use or Potentially Unused)

### Understanding Usage Status

- **In Use**: The table is referenced in your codebase (plugins, themes, or WordPress core)
- **Potentially Unused**: No references found in the codebase search

### Viewing Detailed Information

Click **View Details** on any table to see:
- Complete table information
- List of files that reference the table
- Line numbers where references occur

### Safe Table Deletion

⚠️ **Always backup your database before deleting tables!**

1. Only tables marked as "Potentially Unused" can be deleted
2. Click **Delete** on a table you want to remove
3. Confirm the deletion in the popup dialog
4. The table will be permanently removed from your database

## Safety Features

- Prevents deletion of core WordPress tables
- Double-checks table usage before allowing deletion
- Requires administrator privileges for all operations
- Shows detailed information before any destructive actions

## Plugin Recognition

The plugin recognizes tables from popular plugins including:

- Elementor
- Jet Engine
- Yoast SEO
- Advanced Custom Fields
- WP Mail SMTP
- WP All Import Pro
- WP Optimize
- WP Search with Algolia
- And many more...

## Custom Plugin Tables

For custom plugins, tables are identified based on naming patterns. The plugin includes mappings for common patterns and can be extended to recognize additional plugins.

## Troubleshooting

### Tables Not Recognized

If a table isn't recognized as belonging to a specific plugin:
1. Check if the plugin is still active
2. Look for naming patterns in the table name
3. Use "View Details" to see if the table is referenced in code

### False Positives

The usage detection searches through PHP files in:
- `/wp-content/plugins/`
- `/wp-content/themes/`
- `/wp-includes/`

If a table is used in a non-standard way (e.g., dynamic SQL), it might be marked as unused incorrectly.

### Performance

The initial analysis may take some time on large sites with many plugins. The plugin searches through all PHP files to determine usage.

## Development

### Extending Plugin Recognition

To add recognition for additional plugins, modify the `identify_plugin_from_table()` method in `class-database-table-inspector.php`:

```php
$plugin_mappings = array(
    'your_plugin_*' => 'Your Plugin Name',
    // Add more mappings...
);
```

### Hooks and Filters

The plugin provides several WordPress hooks for customization:

- `db_inspector_before_table_analysis` - Before table analysis
- `db_inspector_after_table_analysis` - After table analysis
- `db_inspector_table_usage_check` - Custom usage checking

## Security

- All database operations use WordPress's `$wpdb` class
- SQL queries are properly prepared and escaped
- User capabilities are checked for all operations
- AJAX requests include nonce verification

## Requirements

- WordPress 5.0 or higher
- PHP 7.4 or higher
- Administrator privileges

## License

GPL v2 or later

## Support

For support and feature requests, please contact the plugin author or create an issue in the plugin repository.

## Changelog

### 1.0.0
- Initial release
- Table analysis and categorization
- Usage detection
- Safe table deletion
- Admin interface with modals
- Plugin identification system
