<?php
/**
 * View: Exports Screen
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
 * @var array<string, string> $drivers
 */
?>
<div class="wrap ake-admin-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-share" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — Export Framework', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<div class="ake-card" style="margin-top:20px; margin-bottom:20px;">
		<h2><?php esc_html_e( 'Dataset Extraction & Syndication', 'antarman-knowledge-engine' ); ?></h2>
		<p>
			<?php esc_html_e( 'Extract high-fidelity knowledge graph slices, geographic boundary sets, and entity-relationship trees in multiple standardized formats.', 'antarman-knowledge-engine' ); ?>
		</p>
	</div>

	<h2><?php esc_html_e( 'Supported Export Formats', 'antarman-knowledge-engine' ); ?></h2>
	<div class="ake-grid-2col" style="margin-top:15px;">
		<?php foreach ( $drivers as $format_key => $format_label ) : ?>
			<div class="ake-card">
				<h3 style="margin-top:0;">
					<span class="dashicons dashicons-media-document"></span>
					<?php echo esc_html( $format_label ); ?>
				</h3>
				<p><code>format: <?php echo esc_html( $format_key ); ?></code></p>
				<button type="button" class="button" disabled>
					<?php esc_html_e( 'Exporter Ready (Queued for Phase 2)', 'antarman-knowledge-engine' ); ?>
				</button>
			</div>
		<?php endforeach; ?>
	</div>
</div>
