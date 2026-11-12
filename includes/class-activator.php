<?php
/**
 * Fired during plugin activation.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Activator
 *
 * Coordinates table creation, storage provisioning, default options, and activation telemetry.
 */
class Activator {

	/**
	 * Main activation handler.
	 *
	 * @return void
	 */
	public static function activate(): void {
		// 1. Environment pre-flight check.
		$env_check = Utils::check_environment();
		if ( ! $env_check['passed'] ) {
			deactivate_plugins( AKE_PLUGIN_BASENAME );
			wp_die(
				esc_html( implode( "\n", $env_check['errors'] ) ),
				esc_html__( 'Plugin Activation Error', 'antarman-knowledge-engine' ),
				array( 'back_link' => true )
			);
		}

		// 2. Storage initialization.
		$storage = Storage::get_instance();
		$storage->ensure_directories();

		// 3. Logger initialization.
		$logger = Logger::get_instance( $storage );
		$logger->info( 'Antarman Knowledge Engine activation initiated.' );

		// 4. Database schema installation.
		$db = new DB();
		$db->install_or_upgrade();

		// 5. Version registration.
		$version = new Version( $db, $logger );
		$version->run_migration( 0, (int) AKE_DB_VERSION );

		// 6. Seed initial settings if absent.
		self::seed_default_settings();

		$logger->info( 'Antarman Knowledge Engine activation completed successfully.' );
	}

	/**
	 * Seed initial default engine settings.
	 *
	 * @return void
	 */
	private static function seed_default_settings(): void {
		$existing = get_option( 'ake_settings', null );

		if ( null === $existing ) {
			$defaults = array(
				'storage_path'     => AKE_PLUGIN_DIR . 'storage',
				'batch_size'       => 1000,
				'memory_limit'     => '512M',
				'execution_time'   => 300,
				'log_level'        => 'INFO',
				'log_retention'    => 30,
				'auto_vacuum'      => 'weekly',
				'enable_ai_hooks'  => 1,
			);

			update_option( 'ake_settings', $defaults );
		}
	}
}
