<?php
/**
 * View: System Tools Screen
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
?>
<div class="wrap ake-admin-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-admin-tools" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — Tools & Diagnostics', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<div class="ake-grid-2col" style="margin-top:20px;">
		<!-- Diagnostics & Integrity -->
		<div class="ake-card">
			<h2><?php esc_html_e( 'Cache & Storage Maintenance', 'antarman-knowledge-engine' ); ?></h2>
			<p><?php esc_html_e( 'Flush transient geospatial cache files and purge stale temp exports.', 'antarman-knowledge-engine' ); ?></p>
			<button type="button" class="button" disabled>
				<?php esc_html_e( 'Flush Transient Cache', 'antarman-knowledge-engine' ); ?>
			</button>
		</div>

		<!-- Database Schema Verification -->
		<div class="ake-card">
			<h2><?php esc_html_e( 'Schema Integrity Verification', 'antarman-knowledge-engine' ); ?></h2>
			<p><?php esc_html_e( 'Re-run dbDelta schema verification to ensure all 14 tables and indexes match canonical definitions.', 'antarman-knowledge-engine' ); ?></p>
			<button type="button" class="button" disabled>
				<?php esc_html_e( 'Verify Schema Integrity', 'antarman-knowledge-engine' ); ?>
			</button>
		</div>
	</div>
</div>
