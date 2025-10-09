<?php
/**
 * Plugin Name: Database Table Inspector
 * Description: Analyze WordPress database tables to identify unused tables and their associated plugins for safe cleanup.
 * Version: 1.0.0
 * Author: Andy Brooks
 * License: GPL v2 or later
 * Text Domain: database-table-inspector
 *
 * @package DatabaseTableInspector
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'DB_INSPECTOR_VERSION', '1.0.0' );
define( 'DB_INSPECTOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DB_INSPECTOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include the main class file.
require_once DB_INSPECTOR_PLUGIN_DIR . 'class-database-table-inspector.php';

// Initialize the plugin.
DatabaseTableInspector::get_instance();
