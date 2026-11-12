<?php
/**
 * View: Main Dashboard Telemetry Screen
 *
 * @package           AKE
 * @subpackage        AKE/Admin/Views
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Variables passed from controller:
 *
 * @var array<string, mixed> $data
 */
$system         = $data['system'];
$storage_health = $data['storage_health'];
$table_metrics  = $data['table_metrics'];
$job_metrics    = $data['job_metrics'];
$queue_metrics  = $data['queue_metrics'];
$recent_jobs    = $data['recent_jobs'];
$latest_logs    = $data['latest_logs'];
?>
<div class="wrap ake-admin-wrap">
	<div class="ake-dashboard-header">
		<div>
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'Antarman Knowledge Engine', 'antarman-knowledge-engine' ); ?>
			</h1>
			<span class="ake-badge ake-badge-primary">v<?php echo esc_html( $system['plugin_version'] ); ?></span>
			<span class="ake-badge ake-badge-info">DB v<?php echo esc_html( (string) $system['db_version'] ); ?></span>
			<p class="description">
				<?php esc_html_e( 'Central Knowledge Graph, Entity Management System, and Geospatial Engine.', 'antarman-knowledge-engine' ); ?>
			</p>
		</div>
		<div class="ake-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-logs' ) ); ?>" class="button">
				<span class="dashicons dashicons-visibility" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'View Logs', 'antarman-knowledge-engine' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-settings' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-admin-generic" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Configure', 'antarman-knowledge-engine' ); ?>
			</a>
		</div>
	</div>

	<!-- Metric Highlights Row -->
	<div class="ake-stat-grid">
		<div class="ake-stat-card">
			<div class="ake-stat-number"><?php echo esc_html( (string) $job_metrics['pending'] ); ?></div>
			<div class="ake-stat-label"><?php esc_html_e( 'Pending Jobs', 'antarman-knowledge-engine' ); ?></div>
		</div>
		<div class="ake-stat-card">
			<div class="ake-stat-number"><?php echo esc_html( (string) $job_metrics['running'] ); ?></div>
			<div class="ake-stat-label"><?php esc_html_e( 'Active Jobs', 'antarman-knowledge-engine' ); ?></div>
		</div>
		<div class="ake-stat-card">
			<div class="ake-stat-number"><?php echo esc_html( (string) $job_metrics['completed'] ); ?></div>
			<div class="ake-stat-label"><?php esc_html_e( 'Completed Jobs', 'antarman-knowledge-engine' ); ?></div>
		</div>
		<div class="ake-stat-card">
			<div class="ake-stat-number"><?php echo esc_html( (string) $job_metrics['failed'] ); ?></div>
			<div class="ake-stat-label"><?php esc_html_e( 'Failed Jobs', 'antarman-knowledge-engine' ); ?></div>
		</div>
	</div>

	<div class="ake-grid-2col">
		<!-- Column 1: System Telemetry & Storage Status -->
		<div class="ake-col">
			<!-- System Telemetry Card -->
			<div class="ake-card">
				<h2>
					<span class="dashicons dashicons-dashboard"></span>
					<?php esc_html_e( 'System & Hardware Telemetry', 'antarman-knowledge-engine' ); ?>
				</h2>
				<table class="ake-table-compact">
					<tbody>
						<tr>
							<td><strong><?php esc_html_e( 'PHP Version', 'antarman-knowledge-engine' ); ?></strong></td>
							<td><code><?php echo esc_html( $system['php_version'] ); ?></code> (PHP 8.1+ Compatible)</td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'MySQL / MariaDB', 'antarman-knowledge-engine' ); ?></strong></td>
							<td><code><?php echo esc_html( $system['mysql_version'] ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'WordPress Core', 'antarman-knowledge-engine' ); ?></strong></td>
							<td><code>v<?php echo esc_html( $system['wp_version'] ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Current Memory Usage', 'antarman-knowledge-engine' ); ?></strong></td>
							<td>
								<strong><?php echo esc_html( $system['memory_stats']['current_human'] ); ?></strong>
								<span class="ake-muted">(Peak: <?php echo esc_html( $system['memory_stats']['peak_human'] ); ?>)</span>
							</td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Memory Limit', 'antarman-knowledge-engine' ); ?></strong></td>
							<td><code><?php echo esc_html( $system['memory_stats']['limit'] ); ?></code></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Upload Max Filesize', 'antarman-knowledge-engine' ); ?></strong></td>
							<td><?php echo esc_html( $system['upload_limit_text'] ); ?></td>
						</tr>
						<tr>
							<td><strong><?php esc_html_e( 'Max Execution Time', 'antarman-knowledge-engine' ); ?></strong></td>
							<td><?php echo esc_html( (string) $system['max_execution_sec'] ); ?>s</td>
						</tr>
					</tbody>
				</table>
			</div>

			<!-- Storage Health Card -->
			<div class="ake-card">
				<h2>
					<span class="dashicons dashicons-portfolio"></span>
					<?php esc_html_e( 'Storage Engine Health', 'antarman-knowledge-engine' ); ?>
				</h2>
				<table class="ake-table-compact">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Subdirectory', 'antarman-knowledge-engine' ); ?></th>
							<th><?php esc_html_e( 'Status', 'antarman-knowledge-engine' ); ?></th>
							<th><?php esc_html_e( 'Files', 'antarman-knowledge-engine' ); ?></th>
							<th><?php esc_html_e( 'Size', 'antarman-knowledge-engine' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $storage_health as $key => $dir ) : ?>
							<tr>
								<td>
									<code>storage/<?php echo esc_html( $key ); ?>/</code>
								</td>
								<td>
									<?php if ( $dir['writable'] ) : ?>
										<span class="ake-pill ake-pill-success"><?php esc_html_e( 'Writable', 'antarman-knowledge-engine' ); ?></span>
									<?php elseif ( $dir['exists'] ) : ?>
										<span class="ake-pill ake-pill-warning"><?php esc_html_e( 'Read-Only', 'antarman-knowledge-engine' ); ?></span>
									<?php else : ?>
										<span class="ake-pill ake-pill-danger"><?php esc_html_e( 'Missing', 'antarman-knowledge-engine' ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( (string) $dir['file_count'] ); ?></td>
								<td><?php echo esc_html( $dir['size_human'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- Column 2: Database Schema & Live Queue -->
		<div class="ake-col">
			<!-- Table Status Card -->
			<div class="ake-card">
				<h2>
					<span class="dashicons dashicons-editor-table"></span>
					<?php esc_html_e( 'Database Schema Status (14 Tables)', 'antarman-knowledge-engine' ); ?>
				</h2>
				<div class="ake-table-scroll">
					<table class="ake-table-compact">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Table Name', 'antarman-knowledge-engine' ); ?></th>
								<th><?php esc_html_e( 'Status', 'antarman-knowledge-engine' ); ?></th>
								<th><?php esc_html_e( 'Rows', 'antarman-knowledge-engine' ); ?></th>
								<th><?php esc_html_e( 'Disk Size', 'antarman-knowledge-engine' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $table_metrics as $t_key => $table ) : ?>
								<tr>
									<td><code><?php echo esc_html( $table['name'] ); ?></code></td>
									<td>
										<?php if ( $table['exists'] ) : ?>
											<span class="ake-pill ake-pill-success"><?php esc_html_e( 'Active', 'antarman-knowledge-engine' ); ?></span>
										<?php else : ?>
											<span class="ake-pill ake-pill-danger"><?php esc_html_e( 'Not Created', 'antarman-knowledge-engine' ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( number_format_i18n( $table['rows'] ) ); ?></td>
									<td><?php echo esc_html( $table['size_human'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>

			<!-- Recent Batch Jobs Card -->
			<div class="ake-card">
				<h2>
					<span class="dashicons dashicons-list-view"></span>
					<?php esc_html_e( 'Recent Background Jobs', 'antarman-knowledge-engine' ); ?>
				</h2>
				<?php if ( empty( $recent_jobs ) ) : ?>
					<p class="ake-muted"><?php esc_html_e( 'No background jobs recorded yet. Future dataset imports and exports will be monitored here.', 'antarman-knowledge-engine' ); ?></p>
				<?php else : ?>
					<table class="ake-table-compact">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Job', 'antarman-knowledge-engine' ); ?></th>
								<th><?php esc_html_e( 'Type', 'antarman-knowledge-engine' ); ?></th>
								<th><?php esc_html_e( 'Status', 'antarman-knowledge-engine' ); ?></th>
								<th><?php esc_html_e( 'Progress', 'antarman-knowledge-engine' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $recent_jobs as $job ) : ?>
								<tr>
									<td><strong>#<?php echo esc_html( (string) $job->id ); ?></strong> <?php echo esc_html( $job->title ); ?></td>
									<td><code><?php echo esc_html( $job->job_type ); ?></code></td>
									<td><span class="ake-pill ake-pill-info"><?php echo esc_html( $job->status ); ?></span></td>
									<td><?php echo esc_html( (string) $job->processed_items ); ?> / <?php echo esc_html( (string) $job->total_items ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<!-- Full Width: Latest Audit Log Entries -->
	<div class="ake-card" style="margin-top:20px;">
		<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
			<h2 style="margin:0;">
				<span class="dashicons dashicons-text-page"></span>
				<?php esc_html_e( 'Today\'s Latest Audit Log Tail', 'antarman-knowledge-engine' ); ?>
			</h2>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-logs' ) ); ?>" class="button button-small">
				<?php esc_html_e( 'Open Full Log Viewer &rarr;', 'antarman-knowledge-engine' ); ?>
			</a>
		</div>

		<?php if ( empty( $latest_logs ) ) : ?>
			<p class="ake-muted"><?php esc_html_e( 'No log entries written today.', 'antarman-knowledge-engine' ); ?></p>
		<?php else : ?>
			<div class="ake-log-terminal">
				<?php foreach ( $latest_logs as $log_line ) : ?>
					<div class="ake-log-line"><?php echo esc_html( $log_line ); ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
