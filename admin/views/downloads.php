<?php
/**
 * View: Downloads Screen — Remote Dataset Staging Center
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

$storage       = \AKE\Storage::get_instance();
$downloads_dir = $storage->get_downloads_dir();

$datasets = array(
	'country_info' => array(
		'title'       => __( 'Country Information (countryInfo.txt)', 'antarman-knowledge-engine' ),
		'file'        => 'countryInfo.txt',
		'description' => __( 'ISO2/3 country codes, capitals, currencies, phone codes, and continents.', 'antarman-knowledge-engine' ),
		'estimated'   => '~250 KB',
	),
	'admin1_codes' => array(
		'title'       => __( 'States / Admin1 Codes (admin1CodesASCII.txt)', 'antarman-knowledge-engine' ),
		'file'        => 'admin1CodesASCII.txt',
		'description' => __( 'First-order administrative divisions for all global countries.', 'antarman-knowledge-engine' ),
		'estimated'   => '~150 KB',
	),
	'admin2_codes' => array(
		'title'       => __( 'Districts / Admin2 Codes (admin2Codes.txt)', 'antarman-knowledge-engine' ),
		'file'        => 'admin2Codes.txt',
		'description' => __( 'Second-order administrative divisions (districts/counties).', 'antarman-knowledge-engine' ),
		'estimated'   => '~1.8 MB',
	),
	'places_in'    => array(
		'title'       => __( 'India Master Places (IN.zip)', 'antarman-knowledge-engine' ),
		'file'        => 'IN.zip',
		'description' => __( 'All 500,000+ populated places, temples, rivers, mountains, and sacred sites across India.', 'antarman-knowledge-engine' ),
		'estimated'   => '~23 MB (compressed)',
	),
);
?>
<div class="wrap ake-admin-wrap">
	<div class="ake-dashboard-header">
		<div>
			<h1 class="wp-heading-inline">
				<span class="dashicons dashicons-download" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
				<?php esc_html_e( 'Antarman Knowledge Engine — Remote Dataset Staging', 'antarman-knowledge-engine' ); ?>
			</h1>
			<p class="description">
				<?php esc_html_e( 'Download and verify official GeoNames archives into protected storage before ingestion.', 'antarman-knowledge-engine' ); ?>
			</p>
		</div>
		<div class="ake-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-import' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-upload" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Go to Ingestion Pipeline &rarr;', 'antarman-knowledge-engine' ); ?>
			</a>
		</div>
	</div>

	<!-- Storage Status Banner -->
	<div class="ake-notice-box" style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center;">
		<div>
			<strong><?php esc_html_e( 'Staging Directory:', 'antarman-knowledge-engine' ); ?></strong>
			<code><?php echo esc_html( $downloads_dir ); ?></code>
		</div>
		<div>
			<span class="ake-pill ake-pill-success"><?php esc_html_e( 'Secure Storage Protected', 'antarman-knowledge-engine' ); ?></span>
		</div>
	</div>

	<!-- Download Cards Grid -->
	<div class="ake-grid-2col">
		<?php foreach ( $datasets as $key => $meta ) :
			$dest_file = $downloads_dir . $meta['file'];
			$exists    = file_exists( $dest_file ) && filesize( $dest_file ) > 0;
			$size      = $exists ? \AKE\Utils::bytes_to_human( (int) filesize( $dest_file ) ) : $meta['estimated'];
		?>
			<div class="ake-card" id="card-<?php echo esc_attr( $key ); ?>">
				<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
					<h3 style="margin:0; font-size:15px; font-weight:600; color:#1d2327;">
						<?php echo esc_html( $meta['title'] ); ?>
					</h3>
					<span class="ake-status-badge">
						<?php if ( $exists ) : ?>
							<span class="ake-pill ake-pill-success"><?php echo esc_html( sprintf( __( 'Ready (%s)', 'antarman-knowledge-engine' ), $size ) ); ?></span>
						<?php else : ?>
							<span class="ake-pill ake-pill-warning"><?php esc_html_e( 'Not Downloaded', 'antarman-knowledge-engine' ); ?></span>
						<?php endif; ?>
					</span>
				</div>
				<p style="margin:0 0 16px 0; color:#646970; font-size:13px; min-height:36px;">
					<?php echo esc_html( $meta['description'] ); ?>
				</p>
				<div style="display:flex; justify-content:space-between; align-items:center;">
					<span class="ake-muted" style="font-size:12px;">File: <code><?php echo esc_html( $meta['file'] ); ?></code></span>
					<button type="button"
						class="button ake-download-btn <?php echo $exists ? 'button-secondary' : 'button-primary'; ?>"
						data-key="<?php echo esc_attr( $key ); ?>"
						data-file="<?php echo esc_attr( $meta['file'] ); ?>">
						<span class="dashicons dashicons-download" style="vertical-align:text-top;"></span>
						<?php echo $exists ? esc_html__( 'Re-Download', 'antarman-knowledge-engine' ) : esc_html__( 'Download', 'antarman-knowledge-engine' ); ?>
					</button>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<!-- Custom Country Downloader Card -->
	<div class="ake-card" style="margin-top:24px;">
		<h2>
			<span class="dashicons dashicons-admin-site-alt3"></span>
			<?php esc_html_e( 'Download Other Country Datasets (Worldwide Ready)', 'antarman-knowledge-engine' ); ?>
		</h2>
		<p class="ake-muted" style="margin-top:0;">
			<?php esc_html_e( 'Enter any ISO 2-letter country code (e.g., US, NP, LK, GB, CA, AU) to download its official GeoNames places archive.', 'antarman-knowledge-engine' ); ?>
		</p>
		<div style="display:flex; gap:12px; align-items:center; max-width:500px;">
			<input type="text" id="ake-custom-country" class="regular-text" placeholder="e.g. NP, LK, US" maxlength="2" style="text-transform:uppercase; font-weight:bold; width:120px;" />
			<button type="button" id="ake-custom-country-download-btn" class="button button-secondary">
				<span class="dashicons dashicons-download" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Download Country Archive', 'antarman-knowledge-engine' ); ?>
			</button>
		</div>
		<div id="ake-custom-download-status" style="margin-top:10px; font-size:13px;"></div>
	</div>
</div>
