<?php
/**
 * Version tracking and automated incremental database migrations.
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
 * Class Version
 *
 * Inspects database schema versions and dispatches automated migrations sequentially.
 */
class Version {

	/**
	 * Database controller instance.
	 *
	 * @var DB
	 */
	private DB $db;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Constructor.
	 *
	 * @param DB     $db     Database layer.
	 * @param Logger $logger Logger instance.
	 */
	public function __construct( DB $db, Logger $logger ) {
		$this->db     = $db;
		$this->logger = $logger;
	}

	/**
	 * Check installed version against current code version and migrate if needed.
	 *
	 * @return void
	 */
	public function check_and_migrate(): void {
		$installed_db_ver = (int) get_option( 'ake_db_version', 0 );
		$target_db_ver    = (int) AKE_DB_VERSION;

		if ( $installed_db_ver < $target_db_ver ) {
			$this->run_migration( $installed_db_ver, $target_db_ver );
		}
	}

	/**
	 * Run migration sequence from installed version to target version.
	 *
	 * @param int $from_version Starting DB version.
	 * @param int $to_version   Target DB version.
	 * @return void
	 */
	public function run_migration( int $from_version, int $to_version ): void {
		$start_time = microtime( true );

		$this->logger->info(
			sprintf( 'Commencing database migration from v%d to v%d', $from_version, $to_version ),
			array(
				'from'   => $from_version,
				'target' => $to_version,
			)
		);

		// Step 1: Run dbDelta to install/upgrade all 14 table definitions.
		$results = $this->db->install_or_upgrade();

		$elapsed_ms = round( ( microtime( true ) - $start_time ) * 1000, 2 );

		// Step 2: Record in version history table.
		global $wpdb;
		$history_table = $this->db->get_table( 'version_history' );

		if ( $this->db->table_exists( $history_table ) ) {
			$wpdb->insert(
				$history_table,
				array(
					'version'           => AKE_VERSION,
					'db_version'        => $to_version,
					'migration_script'  => sprintf( 'migration_%d_to_%d', $from_version, $to_version ),
					'execution_time_ms' => $elapsed_ms,
					'status'            => 'success',
					'executed_at'       => gmdate( 'Y-m-d H:i:s' ),
				),
				array( '%s', '%d', '%s', '%f', '%s', '%s' )
			);
		}

		// Step 3: Update options in WordPress.
		update_option( 'ake_db_version', $to_version );
		update_option( 'ake_version', AKE_VERSION );

		$this->logger->info(
			sprintf( 'Database migration to v%d completed successfully in %sms', $to_version, $elapsed_ms ),
			array(
				'dbDelta_results' => $results,
				'elapsed_ms'      => $elapsed_ms,
			)
		);
	}
}
