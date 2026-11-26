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
 * @var array<int, array<string, mixed>> $history
 */
?>
<div class="wrap ake-admin-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-share" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — Export & Syndication Pipeline', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<div class="ake-card" style="margin-top:20px; margin-bottom:20px;">
		<h2><?php esc_html_e( 'Dataset Extraction & Knowledge Syndication', 'antarman-knowledge-engine' ); ?></h2>
		<p>
			<?php esc_html_e( 'Extract high-fidelity knowledge graph slices, geographic boundary sets, and entity-relationship trees in multiple standardized formats. Uses cursor-based zero-memory streaming to handle millions of records safely with SHA-256 verification.', 'antarman-knowledge-engine' ); ?>
		</p>
	</div>

	<!-- Export Generator Panel -->
	<div class="ake-card" style="margin-bottom:25px;">
		<h2 style="margin-top:0;">
			<span class="dashicons dashicons-database-export" style="margin-right:6px;"></span>
			<?php esc_html_e( 'Generate Dataset Artifact', 'antarman-knowledge-engine' ); ?>
		</h2>

		<form id="ake-export-form" style="margin-top:15px;">
			<div class="ake-grid-2col" style="gap:20px; margin-bottom:20px;">
				<!-- Format Selection -->
				<div>
					<label style="font-weight:600; display:block; margin-bottom:8px;">
						<?php esc_html_e( '1. Select Export Format', 'antarman-knowledge-engine' ); ?>:
					</label>
					<div style="display:flex; flex-direction:column; gap:8px;">
						<?php
						$first = true;
						foreach ( $drivers as $f_key => $f_label ) :
							?>
							<label style="display:flex; align-items:center; gap:8px; padding:8px 12px; background:#1e293b; border:1px solid #334155; border-radius:6px; cursor:pointer;">
								<input type="radio" name="export_format" value="<?php echo esc_attr( $f_key ); ?>" <?php checked( $first ); ?>>
								<div>
									<strong><?php echo esc_html( strtoupper( $f_key ) ); ?></strong> —
									<span style="color:#94a3b8;"><?php echo esc_html( $f_label ); ?></span>
								</div>
							</label>
							<?php
							$first = false;
						endforeach;
						?>
					</div>
				</div>

				<!-- Scope & Options -->
				<div>
					<label for="export_scope" style="font-weight:600; display:block; margin-bottom:8px;">
						<?php esc_html_e( '2. Target Scope / Table', 'antarman-knowledge-engine' ); ?>:
					</label>
					<select id="export_scope" name="export_scope" style="width:100%; max-width:350px; padding:6px 10px; margin-bottom:15px;">
						<option value="places"><?php esc_html_e( 'Geographic Places (ake_place)', 'antarman-knowledge-engine' ); ?></option>
						<option value="entities"><?php esc_html_e( 'Knowledge Graph Entities (ake_entity)', 'antarman-knowledge-engine' ); ?></option>
						<option value="entity_relation"><?php esc_html_e( 'Graph Relationship Edges (ake_entity_relation)', 'antarman-knowledge-engine' ); ?></option>
						<option value="country"><?php esc_html_e( 'Countries (ake_country)', 'antarman-knowledge-engine' ); ?></option>
						<option value="state"><?php esc_html_e( 'States & Provinces (ake_state)', 'antarman-knowledge-engine' ); ?></option>
						<option value="district"><?php esc_html_e( 'Districts (ake_district)', 'antarman-knowledge-engine' ); ?></option>
					</select>

					<label style="font-weight:600; display:block; margin-bottom:8px;">
						<?php esc_html_e( '3. Compression & Performance', 'antarman-knowledge-engine' ); ?>:
					</label>
					<label style="display:flex; align-items:center; gap:8px; margin-bottom:20px; cursor:pointer;">
						<input type="checkbox" id="export_compress" name="export_compress" value="1" checked>
						<span><?php esc_html_e( 'Compress output into .zip archive (recommended for reduced size & faster transfer)', 'antarman-knowledge-engine' ); ?></span>
					</label>

					<button type="submit" id="ake-generate-export-btn" class="button button-primary button-large" style="display:flex; align-items:center; gap:8px;">
						<span class="dashicons dashicons-cloud-saved"></span>
						<?php esc_html_e( 'Stream & Generate Export', 'antarman-knowledge-engine' ); ?>
					</button>
				</div>
			</div>
		</form>

		<!-- Progress / Result Alert -->
		<div id="ake-export-status-box" style="display:none; padding:15px; border-radius:6px; margin-top:15px;">
			<div id="ake-export-status-content"></div>
		</div>
	</div>

	<!-- Export Artifact History -->
	<h2>
		<span class="dashicons dashicons-backup" style="margin-right:6px;"></span>
		<?php esc_html_e( 'Generated Artifact Archives', 'antarman-knowledge-engine' ); ?>
	</h2>

	<div class="ake-card" style="padding:0; overflow:hidden; margin-top:10px;">
		<table class="wp-list-table widefat fixed striped" style="border:none;">
			<thead>
				<tr>
					<th style="width:25%;"><?php esc_html_e( 'Artifact Name', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:10%;"><?php esc_html_e( 'Format', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:12%;"><?php esc_html_e( 'Records', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:12%;"><?php esc_html_e( 'Size', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:23%;"><?php esc_html_e( 'SHA-256 Checksum', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:18%;"><?php esc_html_e( 'Created At', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:100px; text-align:right;"><?php esc_html_e( 'Action', 'antarman-knowledge-engine' ); ?></th>
				</tr>
			</thead>
			<tbody id="ake-export-history-tbody">
				<?php if ( empty( $history ) ) : ?>
					<tr id="ake-no-exports-row">
						<td colspan="7" style="text-align:center; padding:20px; color:#94a3b8;">
							<?php esc_html_e( 'No export artifacts generated yet. Select options above to build your first archive.', 'antarman-knowledge-engine' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $history as $row ) : ?>
						<?php
						$download_url = admin_url( 'admin-post.php?action=ake_download_export&file=' . urlencode( (string) $row['file_name'] ) . '&nonce=' . wp_create_nonce( 'ake_download_export' ) );
						?>
						<tr>
							<td>
								<strong><code><?php echo esc_html( (string) $row['file_name'] ); ?></code></strong>
							</td>
							<td>
								<span class="ake-pill ake-pill-info"><?php echo esc_html( strtoupper( (string) $row['format'] ) ); ?></span>
							</td>
							<td><?php echo esc_html( number_format( (int) $row['record_count'] ) ); ?></td>
							<td><?php echo esc_html( \AKE\Utils::bytes_to_human( (int) $row['file_size'] ) ); ?></td>
							<td>
								<code style="font-size:11px; color:#94a3b8;" title="<?php echo esc_attr( (string) $row['checksum'] ); ?>">
									<?php echo esc_html( substr( (string) $row['checksum'], 0, 16 ) . '...' ); ?>
								</code>
							</td>
							<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
							<td style="text-align:right;">
								<a href="<?php echo esc_url( $download_url ); ?>" class="button button-small button-secondary">
									<span class="dashicons dashicons-download" style="vertical-align:middle; font-size:16px;"></span>
									<?php esc_html_e( 'Download', 'antarman-knowledge-engine' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</div>
