<?php
/**
 * View: Downloads Screen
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
		<span class="dashicons dashicons-download" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — Dataset Downloads', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<div class="ake-card" style="margin-top:20px;">
		<h2><?php esc_html_e( 'Remote Dataset Staging Center', 'antarman-knowledge-engine' ); ?></h2>
		<p>
			<?php esc_html_e( 'This module manages automated retrieval and verification of remote geospatial archives (such as GeoNames IN.zip, allCountries.zip, admin codes) staged into storage/downloads/.', 'antarman-knowledge-engine' ); ?>
		</p>
		<div class="ake-notice-box">
			<strong><?php esc_html_e( 'Phase 1 Notice:', 'antarman-knowledge-engine' ); ?></strong>
			<?php esc_html_e( 'Core framework active. Automated GeoNames remote fetching and decompression scheduled for Phase 2.', 'antarman-knowledge-engine' ); ?>
		</div>
	</div>
</div>
