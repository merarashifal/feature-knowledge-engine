<?php
/**
 * View: Audit Logs Screen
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
 * @var array<int, array<string, mixed>> $available_files
 * @var string                           $selected_file
 * @var array<int, string>               $lines
 */
?>
<div class="wrap ake-admin-wrap">
	<div class="ake-dashboard-header">
		<div>
			<h1 class="wp-heading-inline">
				<span class="dashicons dashicons-text-page" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
				<?php esc_html_e( 'Antarman Knowledge Engine — Audit Logs', 'antarman-knowledge-engine' ); ?>
			</h1>
			<p class="description">
				<?php esc_html_e( 'Inspect rotating RFC-5424 daily audit logs stored in storage/logs/.', 'antarman-knowledge-engine' ); ?>
			</p>
		</div>
		<div class="ake-header-actions">
			<button type="button" id="ake-clear-logs-btn" class="button button-secondary">
				<span class="dashicons dashicons-trash" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Clear All Logs', 'antarman-knowledge-engine' ); ?>
			</button>
		</div>
	</div>

	<div class="ake-card" style="margin-top:15px; margin-bottom:15px;">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex; align-items:center; gap:12px;">
			<input type="hidden" name="page" value="ake-logs" />
			<label for="ake-log-file-select"><strong><?php esc_html_e( 'Select Log File:', 'antarman-knowledge-engine' ); ?></strong></label>
			<select name="file" id="ake-log-file-select" onchange="this.form.submit()">
				<?php if ( empty( $available_files ) ) : ?>
					<option value=""><?php esc_html_e( 'No log files found', 'antarman-knowledge-engine' ); ?></option>
				<?php else : ?>
					<?php foreach ( $available_files as $f ) : ?>
						<option value="<?php echo esc_attr( $f['filename'] ); ?>" <?php selected( $selected_file, $f['filename'] ); ?>>
							<?php echo esc_html( $f['filename'] ); ?> (<?php echo esc_html( $f['size_human'] ); ?> — <?php echo esc_html( $f['modified'] ); ?>)
						</option>
					<?php endforeach; ?>
				<?php endif; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Refresh', 'antarman-knowledge-engine' ); ?></button>
		</form>
	</div>

	<div class="ake-card">
		<h2 style="display:flex; justify-content:space-between; align-items:center;">
			<span><?php echo esc_html( ! empty( $selected_file ) ? $selected_file : __( 'No log selected', 'antarman-knowledge-engine' ) ); ?></span>
			<span class="ake-muted" style="font-size:13px; font-weight:normal;">
				<?php
				printf(
					/* translators: %d: line count */
					esc_html__( 'Showing last %d lines', 'antarman-knowledge-engine' ),
					count( $lines )
				);
				?>
			</span>
		</h2>

		<?php if ( empty( $lines ) ) : ?>
			<p class="ake-muted"><?php esc_html_e( 'Selected log file is empty or does not exist.', 'antarman-knowledge-engine' ); ?></p>
		<?php else : ?>
			<div class="ake-log-terminal">
				<?php foreach ( $lines as $line ) : ?>
					<div class="ake-log-line"><?php echo esc_html( $line ); ?></div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
