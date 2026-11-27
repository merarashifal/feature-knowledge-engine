<?php
/**
 * View: AI & Semantic Search Hub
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
 * @var array{total_entities: int, indexed_entities: int, coverage_pct: float} $stats
 */
?>
<div class="wrap ake-admin-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-superhero-alt" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — AI & Semantic Search Hub', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<!-- Zero-Cost Architecture Guarantee -->
	<div class="ake-card" style="margin-top:20px; margin-bottom:20px; border-left:4px solid #38bdf8;">
		<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
			<div>
				<h2 style="margin:0 0 6px 0; color:#38bdf8;">
					<span class="dashicons dashicons-shield"></span>
					<?php esc_html_e( '100% Free / Zero Operating Cost Architecture', 'antarman-knowledge-engine' ); ?>
				</h2>
				<p style="margin:0; color:#cbd5e1; max-width:850px;">
					<?php esc_html_e( 'All vector embeddings, cosine similarity searches, and astrological report generation run entirely on your server with zero external API calls, zero token bills, and zero vendor subscriptions. Powered by pure mathematical TF-IDF subword hashing and Knowledge Graph cluster reasoning.', 'antarman-knowledge-engine' ); ?>
				</p>
			</div>
			<div>
				<span class="ake-pill ake-pill-success" style="font-size:13px; padding:6px 12px;">$0.00 / MONTH</span>
			</div>
		</div>
	</div>

	<!-- Vector Indexing Coverage Card -->
	<div class="ake-card" style="margin-bottom:25px;">
		<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
			<h2 style="margin:0;">
				<span class="dashicons dashicons-database-view" style="margin-right:6px;"></span>
				<?php esc_html_e( 'Local Vector Indexing Status', 'antarman-knowledge-engine' ); ?>
			</h2>
			<div style="display:flex; align-items:center; gap:12px;">
				<label style="cursor:pointer; display:flex; align-items:center; gap:6px;">
					<input type="checkbox" id="ake-ai-reindex-all" value="1">
					<span style="color:#94a3b8; font-size:13px;"><?php esc_html_e( 'Force re-index all', 'antarman-knowledge-engine' ); ?></span>
				</label>
				<button type="button" id="ake-run-ai-index-btn" class="button button-primary" style="display:flex; align-items:center; gap:6px;">
					<span class="dashicons dashicons-update"></span>
					<?php esc_html_e( 'Index Entities (Zero Cost)', 'antarman-knowledge-engine' ); ?>
				</button>
			</div>
		</div>

		<div class="ake-grid-3col" style="margin-bottom:15px;">
			<div class="ake-telemetry-tile">
				<div class="ake-telemetry-label"><?php esc_html_e( 'Total Entities', 'antarman-knowledge-engine' ); ?></div>
				<div id="stat-total-entities" class="ake-telemetry-val"><?php echo esc_html( number_format( $stats['total_entities'] ) ); ?></div>
			</div>
			<div class="ake-telemetry-tile">
				<div class="ake-telemetry-label"><?php esc_html_e( 'Vectorized Entities', 'antarman-knowledge-engine' ); ?></div>
				<div id="stat-indexed-entities" class="ake-telemetry-val" style="color:#4ade80;">
					<?php echo esc_html( number_format( $stats['indexed_entities'] ) ); ?>
				</div>
			</div>
			<div class="ake-telemetry-tile">
				<div class="ake-telemetry-label"><?php esc_html_e( 'Vector Coverage', 'antarman-knowledge-engine' ); ?></div>
				<div id="stat-coverage-pct" class="ake-telemetry-val" style="color:#38bdf8;">
					<?php echo esc_html( number_format( $stats['coverage_pct'], 1 ) ); ?>%
				</div>
			</div>
		</div>

		<!-- Progress Bar (hidden by default) -->
		<div id="ake-ai-index-progress-wrap" style="display:none; margin-top:15px;">
			<div class="ake-progress-bar-bg" style="height:14px; background:#1e293b; border-radius:7px; overflow:hidden;">
				<div id="ake-ai-index-bar" class="ake-progress-bar-fill" style="width:0%; height:100%; background:#38bdf8; transition:width 0.2s;"></div>
			</div>
			<div id="ake-ai-index-status" style="margin-top:8px; font-size:13px; color:#94a3b8;"></div>
		</div>
	</div>

	<!-- Two-Column Interactive AI Tools -->
	<div class="ake-grid-2col" style="gap:25px;">
		<!-- 1. Semantic Search Playground -->
		<div class="ake-card">
			<h2 style="margin-top:0;">
				<span class="dashicons dashicons-search" style="margin-right:6px;"></span>
				<?php esc_html_e( 'Semantic Vector Search Tester', 'antarman-knowledge-engine' ); ?>
			</h2>
			<p style="color:#94a3b8; font-size:13px;">
				<?php esc_html_e( 'Search by spiritual, astrological, or cultural meaning rather than exact keywords. Mathematical cosine distance ranked in milliseconds.', 'antarman-knowledge-engine' ); ?>
			</p>

			<form id="ake-semantic-search-form" style="margin-top:15px;">
				<p>
					<label style="font-weight:600; display:block; margin-bottom:5px;">
						<?php esc_html_e( 'Natural Language Query', 'antarman-knowledge-engine' ); ?>:
					</label>
					<input type="text" id="ai_search_query" required placeholder="e.g. Sacred river where Lord Shiva performed penance" style="width:100%; padding:8px 10px;">
				</p>

				<div style="display:flex; gap:10px; margin-bottom:15px;">
					<div style="flex:1;">
						<label style="font-weight:600; display:block; margin-bottom:5px;">
							<?php esc_html_e( 'Filter Entity Type', 'antarman-knowledge-engine' ); ?>:
						</label>
						<select id="ai_search_type" style="width:100%; padding:6px 10px;">
							<option value=""><?php esc_html_e( 'All Entity Types', 'antarman-knowledge-engine' ); ?></option>
							<option value="temple"><?php esc_html_e( 'Temple', 'antarman-knowledge-engine' ); ?></option>
							<option value="deity"><?php esc_html_e( 'Deity', 'antarman-knowledge-engine' ); ?></option>
							<option value="river"><?php esc_html_e( 'River', 'antarman-knowledge-engine' ); ?></option>
							<option value="ghat"><?php esc_html_e( 'Ghat', 'antarman-knowledge-engine' ); ?></option>
							<option value="mountain"><?php esc_html_e( 'Mountain', 'antarman-knowledge-engine' ); ?></option>
							<option value="festival"><?php esc_html_e( 'Festival', 'antarman-knowledge-engine' ); ?></option>
							<option value="saint"><?php esc_html_e( 'Saint', 'antarman-knowledge-engine' ); ?></option>
							<option value="observatory"><?php esc_html_e( 'Observatory', 'antarman-knowledge-engine' ); ?></option>
						</select>
					</div>
					<div style="width:110px;">
						<label style="font-weight:600; display:block; margin-bottom:5px;">
							<?php esc_html_e( 'Max Limit', 'antarman-knowledge-engine' ); ?>:
						</label>
						<select id="ai_search_limit" style="width:100%; padding:6px 10px;">
							<option value="5">5</option>
							<option value="10" selected>10</option>
							<option value="20">20</option>
						</select>
					</div>
				</div>

				<button type="submit" id="ake-run-semantic-search-btn" class="button button-primary" style="display:flex; align-items:center; gap:6px;">
					<span class="dashicons dashicons-search"></span>
					<?php esc_html_e( 'Run Semantic Search', 'antarman-knowledge-engine' ); ?>
				</button>
			</form>

			<!-- Search Results List -->
			<div id="ake-search-results-box" style="display:none; margin-top:20px; border-top:1px solid #334155; padding-top:15px;">
				<h3 style="margin-top:0; color:#38bdf8;" id="ake-search-results-heading"></h3>
				<div id="ake-search-results-list" style="display:flex; flex-direction:column; gap:12px;"></div>
			</div>
		</div>

		<!-- 2. AI Narrative & Astrological Storyteller -->
		<div class="ake-card">
			<h2 style="margin-top:0;">
				<span class="dashicons dashicons-format-aside" style="margin-right:6px;"></span>
				<?php esc_html_e( 'Knowledge Graph Narrative Generator', 'antarman-knowledge-engine' ); ?>
			</h2>
			<p style="color:#94a3b8; font-size:13px;">
				<?php esc_html_e( 'Synthesizes coherent astrological, pilgrimage, and cultural narratives by traversing connected graph relationships. Zero LLM cost.', 'antarman-knowledge-engine' ); ?>
			</p>

			<form id="ake-narrative-form" style="margin-top:15px;">
				<p>
					<label style="font-weight:600; display:block; margin-bottom:5px;">
						<?php esc_html_e( 'Target Entity ID or Slug', 'antarman-knowledge-engine' ); ?>:
					</label>
					<input type="text" id="narrative_entity_id" required placeholder="e.g. 1 or kashi-vishwanath" style="width:100%; padding:8px 10px;">
				</p>

				<p>
					<label style="font-weight:600; display:block; margin-bottom:8px;">
						<?php esc_html_e( 'Narrative Synthesis Style', 'antarman-knowledge-engine' ); ?>:
					</label>
					<div style="display:flex; flex-direction:column; gap:6px;">
						<label style="cursor:pointer; display:flex; align-items:center; gap:8px;">
							<input type="radio" name="narrative_style" value="astrological" checked>
							<span><strong><?php esc_html_e( 'Astrological & Cosmic Energy', 'antarman-knowledge-engine' ); ?></strong> (MeraRashifal / ZodiacBee)</span>
						</label>
						<label style="cursor:pointer; display:flex; align-items:center; gap:8px;">
							<input type="radio" name="narrative_style" value="pilgrimage">
							<span><strong><?php esc_html_e( 'Pilgrimage & Sacred Circuits', 'antarman-knowledge-engine' ); ?></strong> (Panchang / Tourism)</span>
						</label>
						<label style="cursor:pointer; display:flex; align-items:center; gap:8px;">
							<input type="radio" name="narrative_style" value="cultural">
							<span><strong><?php esc_html_e( 'Cultural Lore & Historical Lineage', 'antarman-knowledge-engine' ); ?></strong> (AI Reports)</span>
						</label>
					</div>
				</p>

				<button type="submit" id="ake-generate-narrative-btn" class="button button-primary" style="display:flex; align-items:center; gap:6px; margin-top:15px;">
					<span class="dashicons dashicons-media-text"></span>
					<?php esc_html_e( 'Synthesize Narrative Report', 'antarman-knowledge-engine' ); ?>
				</button>
			</form>

			<!-- Narrative Output Container -->
			<div id="ake-narrative-output-box" style="display:none; margin-top:20px; border-top:1px solid #334155; padding-top:15px;">
				<h3 id="ake-narrative-title" style="margin-top:0; color:#fde047;"></h3>
				<div id="ake-narrative-text" style="line-height:1.6; color:#e2e8f0; background:#0f172a; padding:15px; border-radius:6px; white-space:pre-line;"></div>
				<div id="ake-narrative-stats" style="margin-top:10px; font-size:12px; color:#94a3b8;"></div>
			</div>
		</div>
	</div>
</div>
