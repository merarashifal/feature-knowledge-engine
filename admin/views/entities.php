<?php
/**
 * View: Knowledge Graph Entities & Relationship Explorer
 *
 * @package           AKE
 * @subpackage        AKE/Admin/Views
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

use AKE\Category;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$types       = Category::get_entity_types();
$rel_types   = Category::get_relation_types();
$curr_type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
$curr_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
?>
<div class="wrap ake-admin-wrap">
	<div class="ake-dashboard-header">
		<div>
			<h1 class="wp-heading-inline">
				<span class="dashicons dashicons-networking" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
				<?php esc_html_e( 'Antarman Knowledge Graph — Entity Explorer', 'antarman-knowledge-engine' ); ?>
			</h1>
			<p class="description">
				<?php esc_html_e( 'Universal semantic graph connecting Sacred Temples, Deities, Festivals, Saints, Rivers, Mountains, and Observatories.', 'antarman-knowledge-engine' ); ?>
			</p>
		</div>
		<div class="ake-header-actions">
			<button type="button" id="ake-toggle-add-entity-btn" class="button button-primary">
				<span class="dashicons dashicons-plus-alt2" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Add New Entity', 'antarman-knowledge-engine' ); ?>
			</button>
			<button type="button" id="ake-toggle-link-edge-btn" class="button button-secondary">
				<span class="dashicons dashicons-randomize" style="vertical-align:text-top;"></span>
				<?php esc_html_e( 'Link Graph Edge', 'antarman-knowledge-engine' ); ?>
			</button>
		</div>
	</div>

	<!-- Add Entity Panel (collapsible) -->
	<div id="ake-add-entity-panel" class="ake-card" style="display:none; margin-bottom:24px; border-left:4px solid #2271b1;">
		<h3 style="margin-top:0;"><?php esc_html_e( 'Create New Knowledge Graph Entity', 'antarman-knowledge-engine' ); ?></h3>
		<form id="ake-create-entity-form" style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
			<div>
				<label for="ake-new-name" style="display:block; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Entity Name:', 'antarman-knowledge-engine' ); ?></label>
				<input type="text" id="ake-new-name" class="regular-text" style="width:100%;" placeholder="e.g. Mahakaleshwar Jyotirlinga, Adi Shankaracharya, Shipra River" required />
			</div>

			<div>
				<label for="ake-new-type" style="display:block; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Entity Type:', 'antarman-knowledge-engine' ); ?></label>
				<select id="ake-new-type" style="width:100%;" required>
					<?php foreach ( $types as $t_key => $t_label ) : ?>
						<option value="<?php echo esc_attr( $t_key ); ?>"><?php echo esc_html( $t_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div style="grid-column: span 2;">
				<label for="ake-new-desc" style="display:block; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Description / Lore:', 'antarman-knowledge-engine' ); ?></label>
				<textarea id="ake-new-desc" rows="3" style="width:100%;" placeholder="<?php esc_attr_e( 'Contextual spiritual lore, historical background, Vedic references...', 'antarman-knowledge-engine' ); ?>"></textarea>
			</div>

			<div style="grid-column: span 2; display:flex; justify-content:flex-end; gap:8px;">
				<button type="button" id="ake-cancel-add-entity-btn" class="button"><?php esc_html_e( 'Cancel', 'antarman-knowledge-engine' ); ?></button>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Entity to Graph', 'antarman-knowledge-engine' ); ?></button>
			</div>
		</form>
	</div>

	<!-- Link Edge Panel (collapsible) -->
	<div id="ake-link-edge-panel" class="ake-card" style="display:none; margin-bottom:24px; border-left:4px solid #10b981;">
		<h3 style="margin-top:0;"><?php esc_html_e( 'Connect Two Entities with a Directed Graph Edge', 'antarman-knowledge-engine' ); ?></h3>
		<form id="ake-link-edge-form" style="display:grid; grid-template-columns:1fr 1fr 1fr 120px; gap:16px; align-items:flex-end;">
			<div>
				<label for="ake-edge-source" style="display:block; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Source Entity ID:', 'antarman-knowledge-engine' ); ?></label>
				<input type="number" id="ake-edge-source" class="regular-text" style="width:100%;" placeholder="e.g. 1" required />
			</div>

			<div>
				<label for="ake-edge-type" style="display:block; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Relationship Type:', 'antarman-knowledge-engine' ); ?></label>
				<select id="ake-edge-type" style="width:100%;" required>
					<?php foreach ( $rel_types as $r_key => $r_label ) : ?>
						<option value="<?php echo esc_attr( $r_key ); ?>"><?php echo esc_html( $r_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div>
				<label for="ake-edge-target" style="display:block; font-weight:600; margin-bottom:4px;"><?php esc_html_e( 'Target Entity ID:', 'antarman-knowledge-engine' ); ?></label>
				<input type="number" id="ake-edge-target" class="regular-text" style="width:100%;" placeholder="e.g. 2" required />
			</div>

			<div>
				<button type="submit" class="button button-primary" style="width:100%;"><?php esc_html_e( 'Link Edge', 'antarman-knowledge-engine' ); ?></button>
			</div>
		</form>
	</div>

	<!-- Subgraph Visual Inspector Modal / Container -->
	<div id="ake-subgraph-inspector" class="ake-card" style="display:none; margin-bottom:24px; background:#0f172a; color:#f1f5f9;">
		<div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #334155; padding-bottom:12px; margin-bottom:12px;">
			<h3 style="margin:0; color:#38bdf8;" id="ake-inspector-title">Graph Cluster Inspector</h3>
			<button type="button" id="ake-close-inspector-btn" class="button button-small" style="background:#334155; color:#fff; border:none;">✕ Close</button>
		</div>
		<div id="ake-inspector-content" style="font-family:monospace; font-size:13px; line-height:1.7;"></div>
	</div>

	<!-- Filter & Search Toolbar -->
	<div class="ake-card" style="margin-bottom:16px; padding:16px;">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
			<input type="hidden" name="page" value="ake-entities" />

			<div style="flex-grow:1;">
				<input type="search" name="s" value="<?php echo esc_attr( $curr_search ); ?>" placeholder="<?php esc_attr_e( 'Search entity name or slug...', 'antarman-knowledge-engine' ); ?>" style="width:100%; max-width:400px;" />
			</div>

			<div>
				<select name="type" onchange="this.form.submit()">
					<option value=""><?php esc_html_e( 'All Entity Types', 'antarman-knowledge-engine' ); ?></option>
					<?php foreach ( $types as $t_k => $t_l ) : ?>
						<option value="<?php echo esc_attr( $t_k ); ?>" <?php selected( $curr_type, $t_k ); ?>><?php echo esc_html( $t_l ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'antarman-knowledge-engine' ); ?></button>
			<?php if ( ! empty( $curr_type ) || ! empty( $curr_search ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=ake-entities' ) ); ?>" class="button"><?php esc_html_e( 'Reset', 'antarman-knowledge-engine' ); ?></a>
			<?php endif; ?>
		</form>
	</div>

	<!-- Entities Data Table -->
	<div class="ake-card">
		<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
			<h2 style="margin:0;">
				<span class="dashicons dashicons-list-view"></span>
				<?php
				printf(
					/* translators: %d: count */
					esc_html__( 'Knowledge Graph Nodes (%s total)', 'antarman-knowledge-engine' ),
					number_format_i18n( $results['total'] )
				);
				?>
			</h2>
			<span class="ake-muted" style="font-size:13px;">
				<?php
				printf(
					/* translators: 1: page, 2: total pages */
					esc_html__( 'Page %1$d of %2$d', 'antarman-knowledge-engine' ),
					$page,
					max( 1, $results['pages'] )
				);
				?>
			</span>
		</div>

		<?php if ( empty( $results['data'] ) ) : ?>
			<p class="ake-muted"><?php esc_html_e( 'No entities found matching criteria. Ingest places or add new entities above.', 'antarman-knowledge-engine' ); ?></p>
		<?php else : ?>
			<table class="ake-table-compact">
				<thead>
					<tr>
						<th><?php esc_html_e( 'ID', 'antarman-knowledge-engine' ); ?></th>
						<th><?php esc_html_e( 'Type', 'antarman-knowledge-engine' ); ?></th>
						<th><?php esc_html_e( 'Name', 'antarman-knowledge-engine' ); ?></th>
						<th><?php esc_html_e( 'Spatial Place Anchor', 'antarman-knowledge-engine' ); ?></th>
						<th><?php esc_html_e( 'UUID', 'antarman-knowledge-engine' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'antarman-knowledge-engine' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $results['data'] as $node ) : ?>
						<tr>
							<td><strong>#<?php echo esc_html( (string) $node['id'] ); ?></strong></td>
							<td>
								<span class="ake-badge ake-badge-primary" style="margin:0; font-size:10px;">
									<?php echo esc_html( strtoupper( $node['entity_type'] ) ); ?>
								</span>
							</td>
							<td>
								<strong><?php echo esc_html( $node['name'] ); ?></strong>
								<?php if ( ! empty( $node['description'] ) ) : ?>
									<div class="ake-muted" style="font-size:11px; max-width:300px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
										<?php echo esc_html( $node['description'] ); ?>
									</div>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty( $node['place_name'] ) ) : ?>
									<code><?php echo esc_html( $node['place_name'] ); ?></code>
									<?php if ( ! empty( $node['latitude'] ) ) : ?>
										<div class="ake-muted" style="font-size:11px;">(<?php echo esc_html( (string) $node['latitude'] ); ?>, <?php echo esc_html( (string) $node['longitude'] ); ?>)</div>
									<?php endif; ?>
								<?php else : ?>
									<span class="ake-muted">—</span>
								<?php endif; ?>
							</td>
							<td><code><?php echo esc_html( substr( (string) $node['uuid'], 0, 13 ) ); ?>...</code></td>
							<td>
								<button type="button" class="button button-small ake-inspect-graph-btn" data-id="<?php echo esc_attr( (string) $node['id'] ); ?>" data-name="<?php echo esc_attr( $node['name'] ); ?>">
									<span class="dashicons dashicons-visibility" style="vertical-align:text-top; font-size:14px; width:14px; height:14px;"></span>
									<?php esc_html_e( 'Inspect Cluster', 'antarman-knowledge-engine' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<!-- Pagination Links -->
			<?php if ( $results['pages'] > 1 ) : ?>
				<div class="tablenav" style="margin-top:16px;">
					<div class="tablenav-pages">
						<?php
						echo paginate_links( array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'prev_text' => '&laquo;',
							'next_text' => '&raquo;',
							'total'   => $results['pages'],
							'current' => $page,
						) );
						?>
					</div>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</div>
