=== Database Table Inspector ===
Contributors: yourname
Tags: database, tables, cleanup, optimization, maintenance
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Analyze WordPress database tables to identify unused tables and their associated plugins for safe cleanup.

== Description ==

Database Table Inspector is a powerful WordPress plugin that helps you analyze your database tables to identify which ones are unused and which plugins created them. This is essential for maintaining a clean and optimized WordPress database.

**Key Features:**

* **Comprehensive Table Analysis** - Scans all database tables and categorizes them by plugin
* **Usage Detection** - Searches through your codebase to determine if tables are actually being used
* **Plugin Identification** - Automatically identifies which plugin created each table
* **Safe Deletion** - Provides a safe way to delete unused tables with confirmation
* **Detailed Information** - Shows table size, row count, creation date, and usage status
* **User-Friendly Interface** - Clean admin interface with modal details and status indicators

**Perfect for:**

* WordPress developers maintaining multiple sites
* Site administrators looking to optimize their database
* Plugin developers who need to clean up after plugin removal
* Anyone who wants to understand their WordPress database structure

**Safety Features:**

* Prevents deletion of core WordPress tables
* Double-checks table usage before allowing deletion
* Provides detailed information before any destructive actions
* Requires administrator privileges for all operations

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/database-table-inspector` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Use the Tools->DB Inspector menu to access the database analysis tools

== Frequently Asked Questions ==

= Is it safe to delete tables? =

The plugin includes multiple safety checks:
- Prevents deletion of core WordPress tables
- Searches your codebase to verify if tables are in use
- Requires administrator privileges
- Shows detailed information before deletion

However, always backup your database before making any changes.

= What happens if I delete a table that's actually needed? =

The plugin searches through your plugins, themes, and WordPress core files to detect table usage. However, if a table is referenced in a way that's not detectable, you may need to restore from backup.

= Can I see which files reference a table? =

Yes! Click "View Details" on any table to see exactly which files reference it and on which lines.

= Does this work with custom table prefixes? =

Yes, the plugin automatically detects your WordPress table prefix and only analyzes tables with that prefix.

== Screenshots ==

1. Main dashboard showing table analysis
2. Plugin table categorization
3. Table details modal with usage information
4. Safe deletion confirmation

== Changelog ==

= 1.0.0 =
* Initial release
* Table analysis and categorization
* Usage detection
* Safe table deletion
* Admin interface with modals
* Plugin identification system

== Upgrade Notice ==

= 1.0.0 =
Initial release of Database Table Inspector.

== Privacy Policy ==

This plugin does not collect, store, or transmit any personal data. All analysis is performed locally on your WordPress installation.
