<?php
/**
 * View: Settings Screen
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
 * @var array<string, mixed> $settings
 * @var string               $download_path
 * @var string               $export_path
 */
?>
<div class="wrap ake-admin-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-admin-generic" style="font-size:28px; width:28px; height:28px; margin-right:8px;"></span>
		<?php esc_html_e( 'Antarman Knowledge Engine — Settings', 'antarman-knowledge-engine' ); ?>
	</h1>
	<hr class="wp-header-end">

	<?php settings_errors(); ?>

	<div class="ake-settings-container">
		<!-- Read-Only Engine Identity Card -->
		<div class="ake-card ake-identity-card" style="margin-bottom: 20px; background: #fff; padding: 20px; border-left: 4px solid #2271b1; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
			<h2 style="margin-top:0;"><?php esc_html_e( 'Core Engine Identity', 'antarman-knowledge-engine' ); ?></h2>
			<table class="form-table" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Plugin Version', 'antarman-knowledge-engine' ); ?></th>
						<td><code><?php echo esc_html( AKE_VERSION ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Database Schema Version', 'antarman-knowledge-engine' ); ?></th>
						<td><code>v<?php echo esc_html( (string) get_option( 'ake_db_version', AKE_DB_VERSION ) ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Download Storage Path', 'antarman-knowledge-engine' ); ?></th>
						<td><code><?php echo esc_html( $download_path ); ?></code></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Export Storage Path', 'antarman-knowledge-engine' ); ?></th>
						<td><code><?php echo esc_html( $export_path ); ?></code></td>
					</tr>
				</tbody>
			</table>
		</div>

		<!-- Form Fields -->
		<form method="post" action="options.php" class="ake-card" style="background: #fff; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
			<?php
			settings_fields( 'ake_settings_group' );
			do_settings_sections( 'ake_settings' );
			submit_button( __( 'Save Knowledge Engine Settings', 'antarman-knowledge-engine' ) );
			?>
		</form>
	</div>
</div>
