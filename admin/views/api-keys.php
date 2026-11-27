<?php
/**
 * View: API Keys & Developer SDKs Screen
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
 * @var array<int, array<string, mixed>> $keys
 */
?>
<div class="wrap ake-admin-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-rest-api" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — API Keys & Ecosystem Integration', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<div class="ake-card" style="margin-top:20px; margin-bottom:20px;">
		<h2><?php esc_html_e( 'Headless Multi-Product Gateway', 'antarman-knowledge-engine' ); ?></h2>
		<p>
			<?php esc_html_e( 'Issue cryptographically secure API keys for external applications (MeraRashifal.com, ZodiacBee.com, Palm Reading AI, Panchang, Horoscope APIs, and AI Report Generators). Authenticate via Bearer token with built-in sliding-window rate limiting.', 'antarman-knowledge-engine' ); ?>
		</p>
	</div>

	<!-- One-Time Secret Key Alert (Hidden by default) -->
	<div id="ake-new-key-alert" class="ake-card" style="display:none; background:rgba(34, 197, 94, 0.1); border:1px solid rgba(34, 197, 94, 0.4); margin-bottom:20px;">
		<h3 style="margin-top:0; color:#4ade80;">
			<span class="dashicons dashicons-yes-alt"></span>
			<?php esc_html_e( 'API Key Generated Successfully!', 'antarman-knowledge-engine' ); ?>
		</h3>
		<p style="color:#e2e8f0;">
			<strong><?php esc_html_e( 'IMPORTANT: Copy your secret key now. For security, it will never be displayed again!', 'antarman-knowledge-engine' ); ?></strong>
		</p>
		<div style="display:flex; align-items:center; gap:10px; margin-top:10px;">
			<input type="text" id="ake-new-raw-key" readonly style="font-family:monospace; font-size:14px; padding:8px 12px; width:100%; max-width:480px; background:#0f172a; color:#38bdf8; border:1px solid #334155;">
			<button type="button" id="ake-copy-key-btn" class="button button-primary">
				<span class="dashicons dashicons-clipboard"></span> <?php esc_html_e( 'Copy Key', 'antarman-knowledge-engine' ); ?>
			</button>
			<span id="ake-copy-status" style="color:#4ade80; display:none;"><?php esc_html_e( 'Copied!', 'antarman-knowledge-engine' ); ?></span>
		</div>
	</div>

	<!-- API Keys Management Panel -->
	<div class="ake-card" style="margin-bottom:25px;">
		<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; flex-wrap:wrap; gap:10px;">
			<h2 style="margin:0;">
				<span class="dashicons dashicons-admin-network" style="margin-right:6px;"></span>
				<?php esc_html_e( 'Active Consumer API Keys', 'antarman-knowledge-engine' ); ?>
			</h2>
			<button type="button" id="ake-open-create-key-btn" class="button button-primary button-large" style="display:flex; align-items:center; gap:6px;">
				<span class="dashicons dashicons-plus-alt2"></span>
				<?php esc_html_e( 'Issue New API Key', 'antarman-knowledge-engine' ); ?>
			</button>
		</div>

		<table class="wp-list-table widefat fixed striped" style="border:none; margin-top:10px;">
			<thead>
				<tr>
					<th style="width:22%;"><?php esc_html_e( 'Consumer / Product', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:18%;"><?php esc_html_e( 'Key Prefix', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:12%;"><?php esc_html_e( 'Tier', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:12%;"><?php esc_html_e( 'Rate Limit', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:10%;"><?php esc_html_e( 'Requests', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:14%;"><?php esc_html_e( 'Last Used', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:10%;"><?php esc_html_e( 'Status', 'antarman-knowledge-engine' ); ?></th>
					<th style="width:80px; text-align:right;"><?php esc_html_e( 'Action', 'antarman-knowledge-engine' ); ?></th>
				</tr>
			</thead>
			<tbody id="ake-keys-tbody">
				<?php if ( empty( $keys ) ) : ?>
					<tr id="ake-no-keys-row">
						<td colspan="8" style="text-align:center; padding:20px; color:#94a3b8;">
							<?php esc_html_e( 'No API keys issued yet. Click "Issue New API Key" above to grant access to an external consumer.', 'antarman-knowledge-engine' ); ?>
						</td>
					</tr>
				<?php else : ?>
					<?php foreach ( $keys as $k ) : ?>
						<tr id="ake-key-row-<?php echo esc_attr( (string) $k['id'] ); ?>">
							<td><strong><?php echo esc_html( (string) $k['name'] ); ?></strong></td>
							<td><code><?php echo esc_html( (string) $k['key_prefix'] ); ?></code></td>
							<td>
								<span class="ake-pill ake-pill-info"><?php echo esc_html( strtoupper( (string) $k['tier'] ) ); ?></span>
							</td>
							<td><?php echo esc_html( number_format( (int) $k['rate_limit'] ) ); ?> /min</td>
							<td><?php echo esc_html( number_format( (int) $k['request_count'] ) ); ?></td>
							<td><?php echo esc_html( ! empty( $k['last_used_at'] ) ? (string) $k['last_used_at'] : 'Never' ); ?></td>
							<td>
								<?php if ( 'active' === $k['status'] ) : ?>
									<span class="ake-pill ake-pill-success"><?php esc_html_e( 'ACTIVE', 'antarman-knowledge-engine' ); ?></span>
								<?php else : ?>
									<span class="ake-pill" style="background:#475569; color:#cbd5e1;"><?php esc_html_e( 'REVOKED', 'antarman-knowledge-engine' ); ?></span>
								<?php endif; ?>
							</td>
							<td style="text-align:right;">
								<?php if ( 'active' === $k['status'] ) : ?>
									<button type="button" class="button button-small button-link-delete ake-revoke-key-btn" data-id="<?php echo esc_attr( (string) $k['id'] ); ?>" data-name="<?php echo esc_attr( (string) $k['name'] ); ?>">
										<?php esc_html_e( 'Revoke', 'antarman-knowledge-engine' ); ?>
									</button>
								<?php else : ?>
									<span style="color:#64748b; font-size:12px;">—</span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>

	<!-- Developer SDKs & Integration Guide -->
	<h2>
		<span class="dashicons dashicons-book" style="margin-right:6px;"></span>
		<?php esc_html_e( 'Developer SDKs & Ecosystem Integration', 'antarman-knowledge-engine' ); ?>
	</h2>

	<div class="ake-card" style="margin-top:10px;">
		<div style="display:flex; gap:10px; margin-bottom:15px; border-bottom:1px solid #334155; padding-bottom:10px;">
			<button type="button" class="button ake-tab-btn ake-tab-active" data-tab="tab-php">PHP SDK (8.1+)</button>
			<button type="button" class="button ake-tab-btn" data-tab="tab-python">Python SDK (3.8+)</button>
			<button type="button" class="button ake-tab-btn" data-tab="tab-ts">TypeScript / Next.js</button>
			<button type="button" class="button ake-tab-btn" data-tab="tab-curl">cURL / HTTP REST</button>
		</div>

		<!-- PHP Tab -->
		<div id="tab-php" class="ake-tab-pane">
			<p><strong><?php esc_html_e( 'PHP Client Library (sdk/php/src/AkeClient.php):', 'antarman-knowledge-engine' ); ?></strong></p>
			<pre style="background:#0f172a; color:#38bdf8; padding:15px; border-radius:6px; overflow-x:auto;"><code>use AKE\SDK\AkeClient;

$ake = AkeClient::connect('<?php echo esc_url( home_url() ); ?>', 'ake_live_your_key_here');

// 1. Specialized Horoscope & Panchang Location Lookup (MeraRashifal / ZodiacBee)
$loc = $ake->lookupHoroscopeLocation('Varanasi', 'IN');
// Output: lat: 25.3176, lng: 82.9739, timezone: 'Asia/Kolkata', LMT offset: 331.9 min

// 2. Extract Knowledge Graph Subgraph Cluster for AI Report Generation
$cluster = $ake->getEntitySubgraph($loc['id'], depth: 2);

// 3. Proximity Radial Search for Sacred Sites & Ghats
$temples = $ake->findNear(25.3176, 82.9739, radius_km: 10.0, type: 'temple');</code></pre>
		</div>

		<!-- Python Tab -->
		<div id="tab-python" class="ake-tab-pane" style="display:none;">
			<p><strong><?php esc_html_e( 'Python Client Library (sdk/python/ake_client.py):', 'antarman-knowledge-engine' ); ?></strong></p>
			<pre style="background:#0f172a; color:#38bdf8; padding:15px; border-radius:6px; overflow-x:auto;"><code>from ake_client import AkeClient

client = AkeClient("<?php echo esc_url( home_url() ); ?>", api_key="ake_live_your_key_here")

# 1. Exact Coordinates & Astrological Time Offset Lookup
loc = client.lookup_horoscope_location("Haridwar", country_iso="IN")
print(loc["coordinates"], loc["timezone"], loc["astrological_basis"])

# 2. Extract Connected Subgraph for LLM Context Enrichment
cluster = client.get_entity_subgraph(loc["id"], depth=2)</code></pre>
		</div>

		<!-- TypeScript Tab -->
		<div id="tab-ts" class="ake-tab-pane" style="display:none;">
			<p><strong><?php esc_html_e( 'TypeScript / Node.js Client (sdk/typescript/ake-client.ts):', 'antarman-knowledge-engine' ); ?></strong></p>
			<pre style="background:#0f172a; color:#38bdf8; padding:15px; border-radius:6px; overflow-x:auto;"><code>import { AkeClient } from './ake-client';

const ake = AkeClient.connect('<?php echo esc_url( home_url() ); ?>', 'ake_live_your_key_here');

// 1. Fetch Horoscope Coordinates
const loc = await ake.lookupHoroscopeLocation('Ujjain', 'IN');
console.log(loc?.coordinates, loc?.timezone);

// 2. Extract Subgraph Cluster
const cluster = await ake.getEntitySubgraph(14, 2);</code></pre>
		</div>

		<!-- cURL Tab -->
		<div id="tab-curl" class="ake-tab-pane" style="display:none;">
			<p><strong><?php esc_html_e( 'Direct cURL / HTTP Request:', 'antarman-knowledge-engine' ); ?></strong></p>
			<pre style="background:#0f172a; color:#38bdf8; padding:15px; border-radius:6px; overflow-x:auto;"><code>curl -X GET "<?php echo esc_url( home_url( '/wp-json/ake/v1/places/lookup?query=Ayodhya&country=IN' ) ); ?>" \
  -H "Authorization: Bearer ake_live_your_key_here" \
  -H "Accept: application/json"</code></pre>
		</div>
	</div>

	<!-- Modal: Generate API Key -->
	<div id="ake-create-key-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:99999; justify-content:center; align-items:center;">
		<div class="ake-card" style="width:100%; max-width:520px; background:#1e293b; color:#f8fafc; border:1px solid #334155; border-radius:8px; padding:25px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.5);">
			<h2 style="margin-top:0; color:#f8fafc;">
				<span class="dashicons dashicons-key" style="color:#38bdf8;"></span>
				<?php esc_html_e( 'Issue New Consumer API Key', 'antarman-knowledge-engine' ); ?>
			</h2>

			<form id="ake-create-key-form">
				<p>
					<label style="font-weight:600; display:block; margin-bottom:5px;">
						<?php esc_html_e( 'Consumer / Application Name', 'antarman-knowledge-engine' ); ?> *
					</label>
					<input type="text" id="key_name" name="key_name" required placeholder="e.g. MeraRashifal Production, ZodiacBee API" style="width:100%; padding:8px 10px;">
				</p>

				<p>
					<label style="font-weight:600; display:block; margin-bottom:5px;">
						<?php esc_html_e( 'Access Tier', 'antarman-knowledge-engine' ); ?>
					</label>
					<select id="key_tier" name="key_tier" style="width:100%; padding:8px 10px;">
						<option value="standard"><?php esc_html_e( 'Standard (60 requests/minute)', 'antarman-knowledge-engine' ); ?></option>
						<option value="pro"><?php esc_html_e( 'Pro (300 requests/minute)', 'antarman-knowledge-engine' ); ?></option>
						<option value="unlimited"><?php esc_html_e( 'Internal / High Throughput (5,000 requests/minute)', 'antarman-knowledge-engine' ); ?></option>
					</select>
				</p>

				<p>
					<label style="font-weight:600; display:block; margin-bottom:5px;">
						<?php esc_html_e( 'Custom Rate Limit (req/min)', 'antarman-knowledge-engine' ); ?>
					</label>
					<input type="number" id="key_rate_limit" name="key_rate_limit" value="60" min="1" max="10000" style="width:100%; padding:8px 10px;">
				</p>

				<p>
					<label style="font-weight:600; display:block; margin-bottom:5px;">
						<?php esc_html_e( 'Allowed Permissions', 'antarman-knowledge-engine' ); ?>
					</label>
					<label style="margin-right:15px; cursor:pointer;">
						<input type="checkbox" name="key_permissions[]" value="read" checked> <?php esc_html_e( 'Read (Search, Graph, Lookup)', 'antarman-knowledge-engine' ); ?>
					</label>
					<label style="margin-right:15px; cursor:pointer;">
						<input type="checkbox" name="key_permissions[]" value="write"> <?php esc_html_e( 'Write (Create Entities & Edges)', 'antarman-knowledge-engine' ); ?>
					</label>
					<label style="cursor:pointer;">
						<input type="checkbox" name="key_permissions[]" value="admin"> <?php esc_html_e( 'Admin (Exports & Ingestion)', 'antarman-knowledge-engine' ); ?>
					</label>
				</p>

				<div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
					<button type="button" id="ake-close-create-key-btn" class="button button-secondary">
						<?php esc_html_e( 'Cancel', 'antarman-knowledge-engine' ); ?>
					</button>
					<button type="submit" id="ake-submit-create-key-btn" class="button button-primary">
						<?php esc_html_e( 'Generate Key', 'antarman-knowledge-engine' ); ?>
					</button>
				</div>
			</form>
		</div>
	</div>
</div>
