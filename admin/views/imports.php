<?php
/**
 * View: Imports Screen — Ingestion Control Room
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
	<div class="ake-dashboard-header">
		<div>
			<h1 class="wp-heading-inline">
				<span class="dashicons dashicons-upload" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
				<?php esc_html_e( 'Antarman Knowledge Engine — GeoNames Ingestion Pipeline', 'antarman-knowledge-engine' ); ?>
			</h1>
			<p class="description">
				<?php esc_html_e( 'High-throughput, chunked batch ingestion with automatic Knowledge Graph entity projection.', 'antarman-knowledge-engine' ); ?>
			</p>
		</div>
		<div class="ake-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-downloads' ) ); ?>" class="button">
				<span class="dashicons dashicons-download" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Stage Datasets', 'antarman-knowledge-engine' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-dashboard' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-dashboard" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'View Telemetry', 'antarman-knowledge-engine' ); ?>
			</a>
		</div>
	</div>

	<!-- Ingestion Pipeline Console Card -->
	<div class="ake-card" style="margin-bottom:24px;">
		<h2>
			<span class="dashicons dashicons-controls-play"></span>
			<?php esc_html_e( 'GeoNames Batch Ingestion Orchestrator', 'antarman-knowledge-engine' ); ?>
		</h2>

		<div style="display:flex; gap:20px; flex-wrap:wrap; align-items:flex-end; margin-bottom:20px; background:#f8fafc; padding:16px; border-radius:6px; border:1px solid #e2e8f0;">
			<div>
				<label for="ake-ingest-country" style="display:block; font-weight:600; margin-bottom:4px;">
					<?php esc_html_e( 'Target Country:', 'antarman-knowledge-engine' ); ?>
				</label>
				<select id="ake-ingest-country" style="min-width:140px; font-weight:bold;">
					<option value="IN" selected>India (IN)</option>
					<option value="NP">Nepal (NP)</option>
					<option value="LK">Sri Lanka (LK)</option>
					<option value="US">United States (US)</option>
					<option value="GB">United Kingdom (GB)</option>
				</select>
			</div>

			<div>
				<label for="ake-ingest-batch-size" style="display:block; font-weight:600; margin-bottom:4px;">
					<?php esc_html_e( 'Batch Chunk Size:', 'antarman-knowledge-engine' ); ?>
				</label>
				<select id="ake-ingest-batch-size" style="min-width:140px;">
					<option value="500">500 rows / batch</option>
					<option value="1000" selected>1,000 rows / batch</option>
					<option value="2000">2,000 rows / batch</option>
				</select>
			</div>

			<div>
				<button type="button" id="ake-start-ingestion-btn" class="button button-primary button-hero" style="font-size:14px; height:40px; padding:0 24px;">
					<span class="dashicons dashicons-update" style="vertical-align:text-top; margin-right:4px;"></span>
					<?php esc_html_e( 'Start Full Ingestion Pipeline', 'antarman-knowledge-engine' ); ?>
				</button>
			</div>
		</div>

		<!-- Progress Bar Container -->
		<div id="ake-progress-container" style="display:none; margin-bottom:20px;">
			<div style="display:flex; justify-content:space-between; margin-bottom:6px;">
				<strong id="ake-progress-step-label"><?php esc_html_e( 'Initializing...', 'antarman-knowledge-engine' ); ?></strong>
				<span id="ake-progress-percentage" style="font-weight:bold; color:#2271b1;">0%</span>
			</div>
			<div style="background:#e2e8f0; border-radius:10px; height:18px; width:100%; overflow:hidden;">
				<div id="ake-progress-bar" style="background:#2271b1; width:0%; height:100%; transition:width 0.3s ease;"></div>
			</div>
		</div>

		<!-- Pipeline Stage Checklist -->
		<div class="ake-grid-2col" style="margin-top:16px;">
			<div class="ake-card" style="padding:16px; background:#fff;">
				<h4 style="margin:0 0 10px 0; font-size:13px; text-transform:uppercase; color:#646970;">
					<?php esc_html_e( 'Pipeline Stages', 'antarman-knowledge-engine' ); ?>
				</h4>
				<ul style="margin:0; padding:0; list-style:none;">
					<li id="stage-countries" style="padding:6px 0; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between;">
						<span>1. Global Countries (<code>ake_country</code>)</span>
						<span class="ake-stage-status ake-muted">Waiting</span>
					</li>
					<li id="stage-states" style="padding:6px 0; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between;">
						<span>2. States & Provinces (<code>ake_state</code>)</span>
						<span class="ake-stage-status ake-muted">Waiting</span>
					</li>
					<li id="stage-districts" style="padding:6px 0; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between;">
						<span>3. Districts & Admin2 (<code>ake_district</code>)</span>
						<span class="ake-stage-status ake-muted">Waiting</span>
					</li>
					<li id="stage-places" style="padding:6px 0; display:flex; justify-content:space-between;">
						<span>4. Places & Knowledge Graph Auto-Projection (<code>ake_place</code>, <code>ake_entity</code>)</span>
						<span class="ake-stage-status ake-muted">Waiting</span>
					</li>
				</ul>
			</div>

			<!-- Live Terminal Console -->
			<div class="ake-card" style="padding:16px; background:#0f172a; color:#f1f5f9;">
				<h4 style="margin:0 0 10px 0; font-size:12px; text-transform:uppercase; color:#94a3b8; font-family:monospace;">
					<?php esc_html_e( 'Console Output', 'antarman-knowledge-engine' ); ?>
				</h4>
				<div id="ake-ingest-terminal" class="ake-log-terminal" style="max-height:160px; padding:0; background:transparent;">
					<div class="ake-log-line" style="color:#94a3b8;"><?php esc_html_e( 'Click "Start Full Ingestion Pipeline" to begin.', 'antarman-knowledge-engine' ); ?></div>
				</div>
			</div>
		</div>
	</div>

	<!-- Headless & Standalone API Notice -->
	<div class="ake-card" style="border-left:4px solid #3b82f6;">
		<h3 style="margin-top:0;">
			<span class="dashicons dashicons-terminal"></span>
			<?php esc_html_e( 'Headless & Standalone CLI Execution (For API Backends & Microservices)', 'antarman-knowledge-engine' ); ?>
		</h3>
		<p style="margin-bottom:8px; font-size:13px; color:#475569;">
			<?php esc_html_e( 'You can also bypass HTTP timeouts completely and ingest millions of records directly from terminal or container using the standalone AKE binary:', 'antarman-knowledge-engine' ); ?>
		</p>
		<pre style="background:#0f172a; color:#38bdf8; padding:12px; border-radius:6px; font-size:13px; overflow-x:auto;">php bin/ake import:geonames --country=IN --batch-size=1000</pre>
	</div>
</div>
