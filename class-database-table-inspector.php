<?php
/**
 * Main plugin class.
 *
 * @package DatabaseTableInspector
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Database Table Inspector class.
 */
class DatabaseTableInspector {

	/**
	 * Plugin instance.
	 *
	 * @var DatabaseTableInspector
	 */
	private static $instance = null;

	/**
	 * Get plugin instance.
	 *
	 * @return DatabaseTableInspector
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'wp_ajax_db_inspector_delete_table', array( $this, 'ajax_delete_table' ) );
		add_action( 'wp_ajax_db_inspector_get_table_details', array( $this, 'ajax_get_table_details' ) );
		add_action( 'wp_ajax_db_inspector_clear_cache', array( $this, 'ajax_clear_cache' ) );
		add_action( 'wp_ajax_db_inspector_mark_table_in_use', array( $this, 'ajax_mark_table_in_use' ) );
		add_action( 'wp_ajax_db_inspector_set_custom_plugin_name', array( $this, 'ajax_set_custom_plugin_name' ) );
		add_action( 'wp_ajax_db_inspector_get_custom_plugin_names', array( $this, 'ajax_get_custom_plugin_names' ) );
		add_action( 'wp_ajax_db_inspector_bulk_delete_tables', array( $this, 'ajax_bulk_delete_tables' ) );
		add_action( 'wp_ajax_db_inspector_bulk_set_plugin_name', array( $this, 'ajax_bulk_set_plugin_name' ) );
		add_action( 'wp_ajax_db_inspector_bulk_mark_tables_in_use', array( $this, 'ajax_bulk_mark_tables_in_use' ) );
		add_action( 'wp_ajax_db_inspector_bulk_reset_table_status', array( $this, 'ajax_bulk_reset_table_status' ) );
	}

	/**
	 * Initialize plugin.
	 */
	public function init() {
		// Load text domain for translations.
		load_plugin_textdomain( 'database-table-inspector', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu() {
		add_management_page(
			__( 'Database Table Inspector', 'database-table-inspector' ),
			__( 'DB Inspector', 'database-table-inspector' ),
			'manage_options',
			'database-table-inspector',
			array( $this, 'admin_page' )
		);
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'tools_page_database-table-inspector' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'db-inspector-admin',
			DB_INSPECTOR_PLUGIN_URL . 'assets/admin.css',
			array(),
			DB_INSPECTOR_VERSION
		);

		wp_enqueue_script(
			'db-inspector-admin',
			DB_INSPECTOR_PLUGIN_URL . 'assets/admin.js',
			array( 'jquery' ),
			DB_INSPECTOR_VERSION,
			true
		);

		wp_localize_script(
			'db-inspector-admin',
			'dbInspector',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'nonce'             => wp_create_nonce( 'db_inspector_nonce' ),
				'confirmDelete'     => __( 'Are you sure you want to delete this table? This action cannot be undone.', 'database-table-inspector' ),
				'deleting'          => __( 'Deleting...', 'database-table-inspector' ),
				'success'           => __( 'Table deleted successfully.', 'database-table-inspector' ),
				'error'             => __( 'Error deleting table.', 'database-table-inspector' ),
				'loading'           => __( 'Loading...', 'database-table-inspector' ),
				'tableInfo'         => __( 'Table Info', 'database-table-inspector' ),
				'usageInfo'         => __( 'Usage Info', 'database-table-inspector' ),
				'tableName'         => __( 'Table Name', 'database-table-inspector' ),
				'tableSize'         => __( 'Table Size', 'database-table-inspector' ),
				'rowCount'          => __( 'Row Count', 'database-table-inspector' ),
				'createdDate'       => __( 'Created Date', 'database-table-inspector' ),
				'unknown'           => __( 'Unknown', 'database-table-inspector' ),
				'inUse'             => __( 'In Use', 'database-table-inspector' ),
				// translators: %d is the number of files.
				'foundInFiles'      => __( 'Found in %d file(s)', 'database-table-inspector' ),
				'potentiallyUnused' => __( 'Potentially Unused', 'database-table-inspector' ),
				// translators: %d is the number of files searched.
				'searchedFiles'     => __( 'Searched %d files', 'database-table-inspector' ),
				'lines'             => __( 'Lines', 'database-table-inspector' ),
				'markInUse'         => __( 'Mark as In Use', 'database-table-inspector' ),
				'marking'           => __( 'Marking...', 'database-table-inspector' ),
				'markedSuccess'     => __( 'Table marked as in use successfully.', 'database-table-inspector' ),
				'setPluginName'     => __( 'Set Plugin Name', 'database-table-inspector' ),
				'pluginName'        => __( 'Plugin Name', 'database-table-inspector' ),
				'saving'            => __( 'Saving...', 'database-table-inspector' ),
				'savedSuccess'      => __( 'Plugin name saved successfully.', 'database-table-inspector' ),
				'enterPluginName'   => __( 'Enter plugin name:', 'database-table-inspector' ),
				'selectPluginName'  => __( 'Select or enter plugin name:', 'database-table-inspector' ),
				'customName'        => __( 'Custom name...', 'database-table-inspector' ),
				'bulkSetPluginName' => __( 'Set Plugin Name for Selected Tables', 'database-table-inspector' ),
				'bulkDeleteConfirm' => __( 'Are you sure you want to delete the selected tables? This action cannot be undone.', 'database-table-inspector' ),
				'bulkDeleteSuccess' => __( 'Selected tables deleted successfully.', 'database-table-inspector' ),
				'bulkEditSuccess'   => __( 'Plugin names updated successfully.', 'database-table-inspector' ),
				'noTablesSelected'  => __( 'Please select at least one table.', 'database-table-inspector' ),
			)
		);
	}

	/**
	 * Admin page callback.
	 */
	public function admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'database-table-inspector' ) );
		}

		$tables_data = $this->analyze_database_tables();

		include DB_INSPECTOR_PLUGIN_DIR . 'templates/admin-page.php';
	}

	/**
	 * Analyze database tables.
	 *
	 * @return array Tables data organized by plugin.
	 */
	public function analyze_database_tables() {
		// Check cache first.
		$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
		$cached_result = get_transient( $cache_key );
		
		if ( false !== $cached_result ) {
			return $cached_result;
		}

		global $wpdb;

		// First try to get all tables using SHOW TABLES (more reliable).
		$all_tables = $wpdb->get_results( 'SHOW TABLES', ARRAY_N );
		
		if ( empty( $all_tables ) ) {
			return array(
				'core_count'     => 0,
				'plugin_tables'  => array(),
				'unknown_tables' => array(),
				'total_tables'   => 0,
				'prefix'         => $wpdb->prefix,
			);
		}

		// Filter tables by prefix and get details.
		$tables = array();
		foreach ( $all_tables as $table ) {
			$table_name = $table[0];
			
			// Only process tables with our prefix.
			if ( strpos( $table_name, $wpdb->prefix ) !== 0 ) {
				continue;
			}

			// Get table details using SHOW TABLE STATUS (more reliable than information_schema).
			$table_status = $wpdb->get_row( $wpdb->prepare(
				"SHOW TABLE STATUS LIKE %s",
				$table_name
			), ARRAY_A );

			$tables[] = array(
				'table_name' => $table_name,
				'size_mb'    => $table_status ? round( ( $table_status['Data_length'] + $table_status['Index_length'] ) / 1024 / 1024, 2 ) : 0,
				'table_rows' => $table_status ? $table_status['Rows'] : 0,
				'create_time' => $table_status ? $table_status['Create_time'] : null,
			);
		}

		$table_prefix = $wpdb->prefix;

		// Core WordPress tables.
		$core_tables = array(
			'posts',
			'postmeta',
			'comments',
			'commentmeta',
			'terms',
			'termmeta',
			'term_relationships',
			'term_taxonomy',
			'users',
			'usermeta',
			'options',
			'links',
		);

		$plugin_tables    = array();
		$unknown_tables   = array();
		$core_table_count = 0;

		foreach ( $tables as $table ) {
			$table_name = isset( $table['table_name'] ) ? $table['table_name'] : '';
			
			if ( empty( $table_name ) ) {
				continue;
			}
			
			$short_name = str_replace( $table_prefix, '', $table_name );

			if ( in_array( $short_name, $core_tables, true ) ) {
				++$core_table_count;
				continue;
			}

			// Check usage (with caching).
			$usage = $this->check_table_usage( $table_name );

			// Identify plugin.
			$plugin = $this->identify_plugin_from_table( $table_name );
			

			$table_info = array(
				'name'       => $table_name,
				'short_name' => $short_name,
				'size'       => isset( $table['size_mb'] ) ? $table['size_mb'] : 0,
				'rows'       => isset( $table['table_rows'] ) ? $table['table_rows'] : 0,
				'created'    => isset( $table['create_time'] ) ? $table['create_time'] : null,
				'usage'      => $usage,
				'plugin'     => $plugin,
			);

			if ( $plugin ) {
				if ( ! isset( $plugin_tables[ $plugin ] ) ) {
					$plugin_tables[ $plugin ] = array();
				}
				$plugin_tables[ $plugin ][] = $table_info;
			} else {
				$unknown_tables[] = $table_info;
			}
		}

		$result = array(
			'core_count'     => $core_table_count,
			'plugin_tables'  => $plugin_tables,
			'unknown_tables' => $unknown_tables,
			'total_tables'   => count( $tables ),
			'prefix'         => $table_prefix,
		);

		// Cache result for 30 minutes.
		set_transient( $cache_key, $result, 30 * MINUTE_IN_SECONDS );

		return $result;
	}

	/**
	 * Get table details.
	 *
	 * @param string $table_name Table name.
	 * @return array Table details.
	 */
	private function get_table_details( $table_name ) {
		global $wpdb;

		$details = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT 
					ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb,
					table_rows,
					create_time
				FROM information_schema.tables 
				WHERE table_schema = %s AND table_name = %s',
				DB_NAME,
				$table_name
			),
			ARRAY_A
		);

		return array(
			'size'    => $details ? $details['size_mb'] : 0,
			'rows'    => $details ? $details['table_rows'] : 0,
			'created' => $details ? $details['create_time'] : null,
		);
	}

	/**
	 * Check if table is referenced in code.
	 *
	 * @param string $table_name Table name.
	 * @return array Usage information.
	 */
	private function check_table_usage( $table_name ) {
		// Check for manual override first.
		$manual_overrides = get_option( 'db_inspector_manual_overrides', array() );
		if ( isset( $manual_overrides[ $table_name ] ) && $manual_overrides[ $table_name ]['in_use'] ) {
			return array(
				'found'         => true,
				'references'    => array(
					array(
						'file'  => 'Manual Override',
						'lines' => array(),
					),
				),
				'files_searched' => 0,
				'manual_override' => true,
			);
		}

		// Check cache first.
		$cache_key = 'db_inspector_usage_' . md5( $table_name );
		$cached_result = get_transient( $cache_key );
		
		if ( false !== $cached_result ) {
			return $cached_result;
		}

		$search_paths = array(
			WP_CONTENT_DIR . '/plugins/',
			WP_CONTENT_DIR . '/themes/',
		);

		$found      = false;
		$references = array();
		$file_count = 0;
		$max_files  = 50; // Limit files to scan for performance.

		foreach ( $search_paths as $path ) {
			if ( ! is_dir( $path ) ) {
				continue;
			}

			try {
				$iterator = new RecursiveIteratorIterator(
					new RecursiveDirectoryIterator( $path, RecursiveDirectoryIterator::SKIP_DOTS )
				);

				foreach ( $iterator as $file ) {
					if ( $file_count >= $max_files ) {
						break 2; // Break out of both loops.
					}

					if ( $file->isFile() && 'php' === $file->getExtension() ) {
						++$file_count;
						
						// Skip large files for performance.
						if ( $file->getSize() > 512 * 1024 ) { // Skip files > 512KB.
							continue;
						}

						$content = file_get_contents( $file->getPathname() );

						if ( strpos( $content, $table_name ) !== false ) {
							$found        = true;
							$references[] = array(
								'file'  => str_replace( ABSPATH, '', $file->getPathname() ),
								'lines' => $this->find_table_references_in_content( $content, $table_name ),
							);
							
							// Limit references to prevent memory issues.
							if ( count( $references ) >= 5 ) {
								break 2;
							}
						}
					}
				}
			} catch ( Exception $e ) {
				// Skip directories that can't be read.
				continue;
			}
		}

		$result = array(
			'found'          => $found,
			'references'     => $references,
			'files_searched' => $file_count,
		);

		// Cache result for 1 hour.
		set_transient( $cache_key, $result, HOUR_IN_SECONDS );

		return $result;
	}

	/**
	 * Find specific table references in file content.
	 *
	 * @param string $content File content.
	 * @param string $table_name Table name.
	 * @return array Line numbers where table is referenced.
	 */
	private function find_table_references_in_content( $content, $table_name ) {
		$lines      = explode( "\n", $content );
		$references = array();

		foreach ( $lines as $line_num => $line ) {
			if ( strpos( $line, $table_name ) !== false ) {
				$references[] = $line_num + 1;
			}
		}

		return $references;
	}

	/**
	 * Identify plugin from table name.
	 *
	 * @param string $table_name Table name.
	 * @return string|false Plugin name or false if unknown.
	 */
	private function identify_plugin_from_table( $table_name ) {
		// Check for custom plugin names first.
		$custom_plugin_names = get_option( 'db_inspector_custom_plugin_names', array() );
		if ( isset( $custom_plugin_names[ $table_name ] ) ) {
			return $custom_plugin_names[ $table_name ]['plugin_name'];
		}

		// Get short name for pattern matching.
		global $wpdb;
		$short_name = str_replace( $wpdb->prefix, '', $table_name );

		$plugin_mappings = array(
			// Elementor.
			'elementor_*'         => 'Elementor',
			'e_*'                 => 'Elementor',

			// Jet Engine.
			'jet_*'               => 'Jet Engine',

			// Yoast SEO.
			'yoast_*'             => 'Yoast SEO',
			'wpseo_*'             => 'Yoast SEO',

			// Advanced Custom Fields.
			'acf_*'               => 'Advanced Custom Fields',

			// WP Mail SMTP.
			'wp_mail_smtp_*'      => 'WP Mail SMTP',

			// WP All Import.
			'pmxi_*'              => 'WP All Import Pro',

			// WP Optimize.
			'wp_optimize_*'       => 'WP Optimize',

			// WP Search with Algolia.
			'algolia_*'           => 'WP Search with Algolia',

			// User Switching.
			'user_switching_*'    => 'User Switching',

			// Duplicate Post.
			'duplicate_post_*'    => 'Duplicate Post',

			// Interactive Geo Maps.
			'igm_*'               => 'Interactive Geo Maps',

			// Happy Elementor Addons.
			'hea_*'               => 'Happy Elementor Addons',

			// WP File Manager.
			'wp_file_manager_*'   => 'WP File Manager',

			// Rank Math.
			'rank_math_*'         => 'Rank Math SEO',

			// Migration Alert.
			'migration_alert_*'   => 'Migration Alert',

			// Custom plugins (based on your setup).
			'peppermoney_*'       => 'Pepper Money Custom',
			'pm_*'                => 'Pepper Money Custom',
			'product_finder_*'    => 'Product Finder',
			'mini_retail_*'       => 'Mini Retail Calculator',
			'secured_unsecured_*' => 'Secured Unsecured Comparison',
			'form_to_pdf_*'       => 'Form to PDF',
			'csv_custom_*'        => 'Import CSV to Custom Table',
			'crosspost_*'         => 'Simple WP Crosspost',

			// Additional common patterns.
			'wp_*'                => 'WordPress Core/Plugin',
			'woocommerce_*'       => 'WooCommerce',
			'wc_*'                => 'WooCommerce',
			'bbpress_*'           => 'bbPress',
			'buddypress_*'        => 'BuddyPress',
			'wpcf7_*'             => 'Contact Form 7',
			'cf7_*'               => 'Contact Form 7',
			'gravityforms_*'      => 'Gravity Forms',
			'gf_*'                => 'Gravity Forms',
		);

		foreach ( $plugin_mappings as $pattern => $plugin ) {
			if ( fnmatch( $pattern, $short_name ) ) {
				return $plugin;
			}
		}

		return false;
	}

	/**
	 * AJAX handler for table deletion.
	 */
	public function ajax_delete_table() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_name'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid table name.', 'database-table-inspector' ) );
		}

		$table_name = sanitize_text_field( wp_unslash( $_POST['table_name'] ) );

		if ( empty( $table_name ) ) {
			wp_send_json_error( esc_html__( 'Invalid table name.', 'database-table-inspector' ) );
		}

		global $wpdb;

		// Double-check the table exists and is not a core table.
		$core_tables = array(
			'posts',
			'postmeta',
			'comments',
			'commentmeta',
			'terms',
			'termmeta',
			'term_relationships',
			'term_taxonomy',
			'users',
			'usermeta',
			'options',
			'links',
		);

		$short_name = str_replace( $wpdb->prefix, '', $table_name );

		if ( in_array( $short_name, $core_tables, true ) ) {
			wp_send_json_error( esc_html__( 'Cannot delete core WordPress tables.', 'database-table-inspector' ) );
		}

		// Check if table exists.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			wp_send_json_error( esc_html__( 'Table does not exist.', 'database-table-inspector' ) );
		}

		// Perform deletion.
		$result = $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS `%1$s`', $table_name ) );

		if ( false !== $result ) {
			wp_send_json_success( esc_html__( 'Table deleted successfully.', 'database-table-inspector' ) );
		} else {
			wp_send_json_error( esc_html__( 'Failed to delete table.', 'database-table-inspector' ) );
		}
	}

	/**
	 * AJAX handler for getting table details.
	 */
	public function ajax_get_table_details() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_name'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid table name.', 'database-table-inspector' ) );
		}

		$table_name = sanitize_text_field( wp_unslash( $_POST['table_name'] ) );

		if ( empty( $table_name ) ) {
			wp_send_json_error( esc_html__( 'Invalid table name.', 'database-table-inspector' ) );
		}

		$details = $this->get_table_details( $table_name );
		$usage   = $this->check_table_usage( $table_name );

		wp_send_json_success(
			array(
				'details' => $details,
				'usage'   => $usage,
			)
		);
	}

	/**
	 * AJAX handler for clearing cache.
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		// Clear all plugin transients.
		global $wpdb;
		$wpdb->query( $wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			'_transient_db_inspector_%'
		) );

		// Optionally clear custom plugin names (uncomment if needed).
		// delete_option( 'db_inspector_custom_plugin_names' );

		wp_send_json_success( esc_html__( 'Cache cleared successfully.', 'database-table-inspector' ) );
	}

	/**
	 * AJAX handler for marking table as in use.
	 */
	public function ajax_mark_table_in_use() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_name'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid table name.', 'database-table-inspector' ) );
		}

		$table_name = sanitize_text_field( wp_unslash( $_POST['table_name'] ) );

		if ( empty( $table_name ) ) {
			wp_send_json_error( esc_html__( 'Invalid table name.', 'database-table-inspector' ) );
		}

		// Store the manual override in WordPress options.
		$manual_overrides = get_option( 'db_inspector_manual_overrides', array() );
		$manual_overrides[ $table_name ] = array(
			'in_use' => true,
			'timestamp' => current_time( 'mysql' ),
			'user_id' => get_current_user_id(),
		);
		
		update_option( 'db_inspector_manual_overrides', $manual_overrides );

		// Clear cache to force refresh.
		$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
		delete_transient( $cache_key );

		wp_send_json_success( esc_html__( 'Table marked as in use successfully.', 'database-table-inspector' ) );
	}

	/**
	 * AJAX handler for setting custom plugin name.
	 */
	public function ajax_set_custom_plugin_name() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_name'] ) || ! isset( $_POST['plugin_name'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid parameters.', 'database-table-inspector' ) );
		}

		$table_name = sanitize_text_field( wp_unslash( $_POST['table_name'] ) );
		$plugin_name = sanitize_text_field( wp_unslash( $_POST['plugin_name'] ) );

		if ( empty( $table_name ) || empty( $plugin_name ) ) {
			wp_send_json_error( esc_html__( 'Table name and plugin name are required.', 'database-table-inspector' ) );
		}

		// Store the custom plugin name in WordPress options.
		$custom_plugin_names = get_option( 'db_inspector_custom_plugin_names', array() );
		$custom_plugin_names[ $table_name ] = array(
			'plugin_name' => $plugin_name,
			'timestamp' => current_time( 'mysql' ),
			'user_id' => get_current_user_id(),
		);
		
		$result = update_option( 'db_inspector_custom_plugin_names', $custom_plugin_names );

		// Clear cache to force refresh.
		$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
		delete_transient( $cache_key );

		wp_send_json_success( esc_html__( 'Plugin name saved successfully.', 'database-table-inspector' ) );
	}

	/**
	 * AJAX handler for getting custom plugin names.
	 */
	public function ajax_get_custom_plugin_names() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		$custom_plugin_names = get_option( 'db_inspector_custom_plugin_names', array() );
		
		// Extract unique plugin names.
		$unique_names = array();
		foreach ( $custom_plugin_names as $table_data ) {
			if ( isset( $table_data['plugin_name'] ) ) {
				$unique_names[] = $table_data['plugin_name'];
			}
		}
		
		// Remove duplicates and sort.
		$unique_names = array_unique( $unique_names );
		sort( $unique_names );

		wp_send_json_success( $unique_names );
	}

	/**
	 * AJAX handler for bulk deleting tables.
	 */
	public function ajax_bulk_delete_tables() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_names'] ) || ! is_array( $_POST['table_names'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid table names.', 'database-table-inspector' ) );
		}

		$table_names = array_map( 'sanitize_text_field', wp_unslash( $_POST['table_names'] ) );
		$deleted_count = 0;
		$errors = array();

		foreach ( $table_names as $table_name ) {
			if ( empty( $table_name ) ) {
				continue;
			}

			// Check if table exists and is not a core table.
			global $wpdb;
			$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '" . esc_sql( $table_name ) . "'" );
			
			if ( ! $table_exists ) {
				$errors[] = sprintf( esc_html__( 'Table %s does not exist.', 'database-table-inspector' ), $table_name );
				continue;
			}

			// Check if it's a core WordPress table.
			$table_prefix = $wpdb->prefix;
			$short_name = str_replace( $table_prefix, '', $table_name );
			$core_tables = array(
				'posts', 'postmeta', 'comments', 'commentmeta', 'terms', 'termmeta',
				'term_relationships', 'term_taxonomy', 'users', 'usermeta', 'options', 'links',
			);

			if ( in_array( $short_name, $core_tables, true ) ) {
				$errors[] = sprintf( esc_html__( 'Cannot delete core WordPress table: %s', 'database-table-inspector' ), $table_name );
				continue;
			}

			// Delete the table.
			$result = $wpdb->query( "DROP TABLE IF EXISTS `" . esc_sql( $table_name ) . "`" );
			
			if ( $result !== false ) {
				++$deleted_count;
			} else {
				$errors[] = sprintf( esc_html__( 'Failed to delete table: %s', 'database-table-inspector' ), $table_name );
			}
		}

		// Clear cache to force refresh.
		$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
		delete_transient( $cache_key );

		if ( $deleted_count > 0 ) {
			$message = sprintf( esc_html__( 'Successfully deleted %d table(s).', 'database-table-inspector' ), $deleted_count );
			if ( ! empty( $errors ) ) {
				$message .= ' ' . esc_html__( 'Some errors occurred:', 'database-table-inspector' ) . ' ' . implode( ', ', $errors );
			}
			wp_send_json_success( $message );
		} else {
			wp_send_json_error( esc_html__( 'No tables were deleted.', 'database-table-inspector' ) . ' ' . implode( ', ', $errors ) );
		}
	}

	/**
	 * AJAX handler for bulk setting plugin names.
	 */
	public function ajax_bulk_set_plugin_name() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_names'] ) || ! is_array( $_POST['table_names'] ) || ! isset( $_POST['plugin_name'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid parameters.', 'database-table-inspector' ) );
		}

		$table_names = array_map( 'sanitize_text_field', wp_unslash( $_POST['table_names'] ) );
		$plugin_name = sanitize_text_field( wp_unslash( $_POST['plugin_name'] ) );

		if ( empty( $plugin_name ) ) {
			wp_send_json_error( esc_html__( 'Plugin name is required.', 'database-table-inspector' ) );
		}

		$updated_count = 0;
		$custom_plugin_names = get_option( 'db_inspector_custom_plugin_names', array() );

		foreach ( $table_names as $table_name ) {
			if ( empty( $table_name ) ) {
				continue;
			}

			$custom_plugin_names[ $table_name ] = array(
				'plugin_name' => $plugin_name,
				'timestamp' => current_time( 'mysql' ),
				'user_id' => get_current_user_id(),
			);
			++$updated_count;
		}

		$result = update_option( 'db_inspector_custom_plugin_names', $custom_plugin_names );

		if ( $result ) {
			// Clear cache to force refresh.
			$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
			delete_transient( $cache_key );

			$message = sprintf( esc_html__( 'Successfully updated plugin name for %d table(s).', 'database-table-inspector' ), $updated_count );
			wp_send_json_success( $message );
		} else {
			wp_send_json_error( esc_html__( 'Failed to update plugin names.', 'database-table-inspector' ) );
		}
	}

	/**
	 * AJAX handler for bulk marking tables as in use.
	 */
	public function ajax_bulk_mark_tables_in_use() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_names'] ) || ! is_array( $_POST['table_names'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid table names.', 'database-table-inspector' ) );
		}

		$table_names = array_map( 'sanitize_text_field', wp_unslash( $_POST['table_names'] ) );
		$marked_count = 0;
		$manual_overrides = get_option( 'db_inspector_manual_overrides', array() );

		foreach ( $table_names as $table_name ) {
			if ( empty( $table_name ) ) {
				continue;
			}

			$manual_overrides[ $table_name ] = array(
				'in_use' => true,
				'timestamp' => current_time( 'mysql' ),
				'user_id' => get_current_user_id(),
			);
			++$marked_count;
		}

		$result = update_option( 'db_inspector_manual_overrides', $manual_overrides );

		if ( $result ) {
			// Clear cache to force refresh.
			$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
			delete_transient( $cache_key );

			$message = sprintf( esc_html__( 'Successfully marked %d table(s) as in use.', 'database-table-inspector' ), $marked_count );
			wp_send_json_success( $message );
		} else {
			wp_send_json_error( esc_html__( 'Failed to mark tables as in use.', 'database-table-inspector' ) );
		}
	}

	/**
	 * AJAX handler for bulk resetting table status.
	 */
	public function ajax_bulk_reset_table_status() {
		check_ajax_referer( 'db_inspector_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'database-table-inspector' ) );
		}

		if ( ! isset( $_POST['table_names'] ) || ! is_array( $_POST['table_names'] ) ) {
			wp_send_json_error( esc_html__( 'Invalid table names.', 'database-table-inspector' ) );
		}

		$table_names = array_map( 'sanitize_text_field', wp_unslash( $_POST['table_names'] ) );
		$reset_count = 0;
		$manual_overrides = get_option( 'db_inspector_manual_overrides', array() );

		foreach ( $table_names as $table_name ) {
			if ( empty( $table_name ) ) {
				continue;
			}

			// Remove the manual override for this table.
			if ( isset( $manual_overrides[ $table_name ] ) ) {
				unset( $manual_overrides[ $table_name ] );
				++$reset_count;
			}
		}

		$result = update_option( 'db_inspector_manual_overrides', $manual_overrides );

		if ( $result ) {
			// Clear cache to force refresh.
			$cache_key = 'db_inspector_analysis_' . get_current_blog_id();
			delete_transient( $cache_key );

			$message = sprintf( esc_html__( 'Successfully reset status for %d table(s).', 'database-table-inspector' ), $reset_count );
			wp_send_json_success( $message );
		} else {
			wp_send_json_error( esc_html__( 'Failed to reset table status.', 'database-table-inspector' ) );
		}
	}
}
