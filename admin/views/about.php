<?php
/**
 * View: About Screen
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
		<span class="dashicons dashicons-info" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'About Antarman Knowledge Engine', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<div class="ake-card" style="margin-top:20px; line-height:1.7;">
		<h2><?php esc_html_e( 'Architecture & Ecosystem Blueprint', 'antarman-knowledge-engine' ); ?></h2>
		<p>
			<strong>Antarman Knowledge Engine (AKE)</strong> is the foundational semantic knowledge graph and geospatial entity hub engineered for the Antarman digital ecosystem.
		</p>
		<p>
			Unlike simple location databases, AKE treats places, cultural heritage monuments, sacred temples, deities, historical figures, astronomical observatories, rivers, and mountains as connected graph nodes with rich metadata, multilingual vernacular aliases, and AI-ready vector attributes.
		</p>

		<h3><?php esc_html_e( 'Active Ecosystem Consumers', 'antarman-knowledge-engine' ); ?></h3>
		<ul style="list-style-type:disc; padding-left:24px;">
			<li><strong>MeraRashifal.com</strong> — Astro-geospatial Muhurta & Horoscope localization</li>
			<li><strong>ZodiacBee.com</strong> — Global birth-chart coordinates & astronomical timezones</li>
			<li><strong>Palm Reading AI</strong> — Cultural and geographic behavioral models</li>
			<li><strong>Numerology & Vastu</strong> — Spatial direction calculation and regional vastu principles</li>
			<li><strong>Panchang Services</strong> — Micro-local sunrise, sunset, and planetary transit data</li>
			<li><strong>AI Report Generator</strong> — Contextual narrative generation enriched by temple & lore graphs</li>
			<li><strong>Baby Names</strong> — Sanskrit, Vedic, and regional linguistic etymology database</li>
		</ul>

		<h3><?php esc_html_e( 'Engine Versioning', 'antarman-knowledge-engine' ); ?></h3>
		<p>
			Engine Version: <code>v<?php echo esc_html( AKE_VERSION ); ?></code><br>
			Database Schema: <code>v<?php echo esc_html( (string) get_option( 'ake_db_version', AKE_DB_VERSION ) ); ?></code><br>
			Designed & Maintained by: <strong>Antarman Technologies</strong>
		</p>
	</div>
</div>
