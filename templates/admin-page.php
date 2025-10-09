<?php
/**
 * Admin page template for Database Table Inspector.
 *
 * @package DatabaseTableInspector
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap">
	<h1><?php esc_html_e( 'Database Table Inspector', 'database-table-inspector' ); ?></h1>

	<div class="db-inspector-summary">
		<div class="summary-card">
			<h3><?php esc_html_e( 'Database Summary', 'database-table-inspector' ); ?></h3>
			<p>
				<strong><?php esc_html_e( 'Table Prefix:', 'database-table-inspector' ); ?></strong>
				<code><?php echo esc_html( $tables_data['prefix'] ); ?></code>
			</p>
			<p>
				<strong><?php esc_html_e( 'Total Tables:', 'database-table-inspector' ); ?></strong>
				<?php echo esc_html( $tables_data['total_tables'] ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Core Tables:', 'database-table-inspector' ); ?></strong>
				<?php echo esc_html( $tables_data['core_count'] ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Plugin Tables:', 'database-table-inspector' ); ?></strong>
				<?php echo esc_html( count( $tables_data['plugin_tables'] ) ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Unknown Tables:', 'database-table-inspector' ); ?></strong>
				<?php echo esc_html( count( $tables_data['unknown_tables'] ) ); ?>
			</p>
			<p>
				<button type="button" class="button button-secondary" id="clear-cache">
					<?php esc_html_e( 'Clear Cache & Refresh', 'database-table-inspector' ); ?>
				</button>
				<small style="display: block; margin-top: 5px; color: #666;">
					<?php esc_html_e( 'Analysis results are cached for 30 minutes for better performance.', 'database-table-inspector' ); ?>
				</small>
			</p>
		</div>
	</div>

	<!-- WordPress Standard Bulk Actions -->
	<div class="tablenav top">
		<div class="alignleft actions bulkactions">
			<label for="bulk-action-selector-top" class="screen-reader-text"><?php esc_html_e( 'Select bulk action', 'database-table-inspector' ); ?></label>
			<select name="action" id="bulk-action-selector-top">
				<option value="-1"><?php esc_html_e( 'Bulk actions', 'database-table-inspector' ); ?></option>
				<option value="set-plugin-name"><?php esc_html_e( 'Set Plugin Name', 'database-table-inspector' ); ?></option>
				<option value="mark-in-use"><?php esc_html_e( 'Mark as In Use', 'database-table-inspector' ); ?></option>
				<option value="reset-status"><?php esc_html_e( 'Reset Status', 'database-table-inspector' ); ?></option>
				<option value="delete"><?php esc_html_e( 'Delete', 'database-table-inspector' ); ?></option>
			</select>
			<input type="submit" id="doaction" class="button action" value="<?php esc_attr_e( 'Apply', 'database-table-inspector' ); ?>">
		</div>
		<div class="alignleft actions">
			<span id="bulk-selection-count" class="displaying-num" style="display: none;"></span>
		</div>
		<br class="clear">
	</div>

	<?php if ( ! empty( $tables_data['plugin_tables'] ) ) : ?>
		<h2><?php esc_html_e( 'Plugin Tables', 'database-table-inspector' ); ?></h2>

		<?php foreach ( $tables_data['plugin_tables'] as $plugin_name => $tables ) : ?>
			<div class="plugin-section">
				<div class="plugin-header">
					<h3><?php echo esc_html( $plugin_name ); ?>
						<span class="table-count">(<?php echo count( $tables ); ?> <?php esc_html_e( 'tables', 'database-table-inspector' ); ?>)</span>
					</h3>
				</div>

				<table class="wp-list-table widefat fixed striped tables">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column">
								<input type="checkbox" id="select-all-plugin-<?php echo esc_attr( sanitize_title( $plugin_name ) ); ?>" class="select-all-plugin">
							</td>
							<th scope="col" class="manage-column column-table-name column-primary">
								<?php esc_html_e( 'Table Name', 'database-table-inspector' ); ?>
							</th>
							<th scope="col" class="manage-column column-size">
								<?php esc_html_e( 'Size', 'database-table-inspector' ); ?>
							</th>
							<th scope="col" class="manage-column column-rows">
								<?php esc_html_e( 'Rows', 'database-table-inspector' ); ?>
							</th>
							<th scope="col" class="manage-column column-created">
								<?php esc_html_e( 'Created', 'database-table-inspector' ); ?>
							</th>
							<th scope="col" class="manage-column column-status">
								<?php esc_html_e( 'Usage Status', 'database-table-inspector' ); ?>
							</th>
							<th scope="col" class="manage-column column-actions">
								<?php esc_html_e( 'Actions', 'database-table-inspector' ); ?>
							</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $tables as $table ) : ?>
							<tr class="<?php echo $table['usage']['found'] ? 'table-in-use' : 'table-unused'; ?>">
								<th scope="row" class="check-column">
									<input type="checkbox" class="table-checkbox" value="<?php echo esc_attr( $table['name'] ); ?>" data-plugin="<?php echo esc_attr( $plugin_name ); ?>">
								</th>
								<td class="column-table-name column-primary">
									<strong><code><?php echo esc_html( $table['name'] ); ?></code></strong>
									<div class="row-actions">
										<span class="short-name"><?php echo esc_html( $table['short_name'] ); ?></span>
									</div>
								</td>
								<td class="column-size"><?php echo esc_html( $table['size'] ); ?> MB</td>
								<td class="column-rows"><?php echo esc_html( number_format( $table['rows'] ) ); ?></td>
								<td class="column-created">
									<?php if ( $table['created'] ) : ?>
										<?php echo esc_html( gmdate( 'Y-m-d H:i:s', strtotime( $table['created'] ) ) ); ?>
									<?php else : ?>
										<em><?php esc_html_e( 'Unknown', 'database-table-inspector' ); ?></em>
									<?php endif; ?>
								</td>
								<td class="column-status">
									<?php if ( $table['usage']['found'] ) : ?>
										<span class="status-badge status-in-use">
											<?php esc_html_e( 'In Use', 'database-table-inspector' ); ?>
										</span>
										<br>
										<small>
											<?php
											// translators: %d is the number of files.
											printf(
												esc_html__( 'Found in %d file(s)', 'database-table-inspector' ),
												count( $table['usage']['references'] )
											);
											?>
										</small>
									<?php else : ?>
										<span class="status-badge status-unused">
											<?php esc_html_e( 'Potentially Unused', 'database-table-inspector' ); ?>
										</span>
										<br>
										<small>
											<?php
											// translators: %d is the number of files searched.
											printf(
												esc_html__( 'Searched %d files', 'database-table-inspector' ),
												esc_html( $table['usage']['files_searched'] )
											);
											?>
										</small>
									<?php endif; ?>
								</td>
								<td class="column-actions">
									<button type="button"
											class="button button-small view-details"
											data-table="<?php echo esc_attr( $table['name'] ); ?>">
										<?php esc_html_e( 'View Details', 'database-table-inspector' ); ?>
									</button>

									<?php if ( ! $table['usage']['found'] ) : ?>
										<button type="button"
												class="button button-small button-danger delete-table"
												data-table="<?php echo esc_attr( $table['name'] ); ?>">
											<?php esc_html_e( 'Delete', 'database-table-inspector' ); ?>
										</button>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<?php if ( ! empty( $tables_data['unknown_tables'] ) ) : ?>
		<h2><?php esc_html_e( 'Unknown Tables', 'database-table-inspector' ); ?></h2>

		<div class="unknown-section">
			<table class="wp-list-table widefat fixed striped tables">
				<thead>
					<tr>
						<td class="manage-column column-cb check-column">
							<input type="checkbox" id="select-all-unknown" class="select-all-unknown">
						</td>
						<th scope="col" class="manage-column column-table-name column-primary">
							<?php esc_html_e( 'Table Name', 'database-table-inspector' ); ?>
						</th>
						<th scope="col" class="manage-column column-size">
							<?php esc_html_e( 'Size', 'database-table-inspector' ); ?>
						</th>
						<th scope="col" class="manage-column column-rows">
							<?php esc_html_e( 'Rows', 'database-table-inspector' ); ?>
						</th>
						<th scope="col" class="manage-column column-created">
							<?php esc_html_e( 'Created', 'database-table-inspector' ); ?>
						</th>
						<th scope="col" class="manage-column column-status">
							<?php esc_html_e( 'Usage Status', 'database-table-inspector' ); ?>
						</th>
						<th scope="col" class="manage-column column-actions">
							<?php esc_html_e( 'Actions', 'database-table-inspector' ); ?>
						</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $tables_data['unknown_tables'] as $table ) : ?>
						<tr class="<?php echo $table['usage']['found'] ? 'table-in-use' : 'table-unused'; ?>">
							<th scope="row" class="check-column">
								<input type="checkbox" class="table-checkbox" value="<?php echo esc_attr( $table['name'] ); ?>" data-plugin="unknown">
							</th>
							<td class="column-table-name column-primary">
								<strong><code><?php echo esc_html( $table['name'] ); ?></code></strong>
								<div class="row-actions">
									<span class="short-name"><?php echo esc_html( $table['short_name'] ); ?></span>
								</div>
							</td>
							<td class="column-size"><?php echo esc_html( $table['size'] ); ?> MB</td>
							<td class="column-rows"><?php echo esc_html( number_format( $table['rows'] ) ); ?></td>
							<td class="column-created">
								<?php if ( $table['created'] ) : ?>
									<?php echo esc_html( gmdate( 'Y-m-d H:i:s', strtotime( $table['created'] ) ) ); ?>
								<?php else : ?>
									<em><?php esc_html_e( 'Unknown', 'database-table-inspector' ); ?></em>
								<?php endif; ?>
							</td>
							<td class="column-status">
								<?php if ( $table['usage']['found'] ) : ?>
									<span class="status-badge status-in-use">
										<?php esc_html_e( 'In Use', 'database-table-inspector' ); ?>
									</span>
									<br>
									<small>
										<?php
										// translators: %d is the number of files.
										printf(
											esc_html__( 'Found in %d file(s)', 'database-table-inspector' ),
											count( $table['usage']['references'] )
										);
										?>
									</small>
								<?php else : ?>
									<span class="status-badge status-unused">
										<?php esc_html_e( 'Potentially Unused', 'database-table-inspector' ); ?>
									</span>
									<br>
									<small>
										<?php
										// translators: %d is the number of files searched.
										printf(
											esc_html__( 'Searched %d files', 'database-table-inspector' ),
											esc_html( $table['usage']['files_searched'] )
										);
										?>
									</small>
								<?php endif; ?>
							</td>
							<td>
								<button type="button"
										class="button button-small view-details"
										data-table="<?php echo esc_attr( $table['name'] ); ?>">
									<?php esc_html_e( 'View Details', 'database-table-inspector' ); ?>
								</button>

								<?php if ( ! $table['usage']['found'] ) : ?>
									<button type="button"
											class="button button-small button-danger delete-table"
											data-table="<?php echo esc_attr( $table['name'] ); ?>">
										<?php esc_html_e( 'Delete', 'database-table-inspector' ); ?>
									</button>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<?php if ( empty( $tables_data['plugin_tables'] ) && empty( $tables_data['unknown_tables'] ) ) : ?>
		<div class="notice notice-info">
			<p><?php esc_html_e( 'No plugin tables found. All tables appear to be core WordPress tables.', 'database-table-inspector' ); ?></p>
		</div>
	<?php endif; ?>
</div>

<!-- Modal for table details -->
<div id="table-details-modal" class="db-inspector-modal" style="display: none;">
	<div class="modal-content">
		<div class="modal-header">
			<h2><?php esc_html_e( 'Table Details', 'database-table-inspector' ); ?></h2>
			<span class="close">&times;</span>
		</div>
		<div class="modal-body">
			<div id="table-details-content">
				<p><?php esc_html_e( 'Loading...', 'database-table-inspector' ); ?></p>
			</div>
		</div>
	</div>
</div>

<!-- Loading overlay -->
<div id="loading-overlay" style="display: none;">
	<div class="loading-spinner"></div>
	<p><?php esc_html_e( 'Processing...', 'database-table-inspector' ); ?></p>
</div>
