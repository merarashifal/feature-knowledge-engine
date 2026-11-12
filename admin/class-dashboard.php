<?php
/**
 * Admin Dashboard Telemetry Controller.
 *
 * @package           AKE
 * @subpackage        AKE/Admin
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Dashboard
 *
 * Aggregates hardware limits, storage integrity, table metrics, and queue telemetry.
 */
class Dashboard {

	/**
	 * Storage guardian instance.
	 *
	 * @var Storage
	 */
	private Storage $storage;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Database controller instance.
	 *
	 * @var DB
	 */
	private DB $db;

	/**
	 * Constructor.
	 *
	 * @param Storage $storage Storage manager instance.
	 * @param Logger  $logger  Logger instance.
	 * @param DB      $db      DB layer.
	 */
	public function __construct( Storage $storage, Logger $logger, DB $db ) {
		$this->storage = $storage;
		$this->logger  = $logger;
		$this->db      = $db;
	}

	/**
	 * Render the main dashboard screen view.
	 *
	 * @return void
	 */
	public function render(): void {
		$data = $this->get_telemetry_data();
		include AKE_PLUGIN_DIR . 'admin/views/dashboard.php';
	}

	/**
	 * Collect comprehensive system telemetry data.
	 *
	 * @return array<string, mixed>
	 */
	public function get_telemetry_data(): array {
		global $wp_version, $wpdb;

		// System Hardware & Software specs.
		$upload_max = wp_max_upload_size();

		$system = array(
			'plugin_version'    => AKE_VERSION,
			'db_version'        => (int) get_option( 'ake_db_version', AKE_DB_VERSION ),
			'php_version'       => PHP_VERSION,
			'mysql_version'     => $wpdb->db_version(),
			'wp_version'        => $wp_version,
			'memory_stats'      => Utils::get_memory_stats(),
			'upload_limit'      => $upload_max,
			'upload_limit_text' => Utils::bytes_to_human( $upload_max ),
			'max_execution_sec' => ini_get( 'max_execution_time' ),
		);

		// Storage health status.
		$storage_health = $this->storage->check_health();

		// Database table metrics.
		$table_metrics = $this->db->get_table_metrics();

		// Job and Queue stats.
		$job_metrics   = Job::get_metrics();
		$queue_metrics = Queue::get_metrics();
		$recent_jobs   = Job::get_recent( 5 );

		// Latest log entries.
		$latest_logs = $this->logger->get_latest_entries( 15 );

		return array(
			'system'         => $system,
			'storage_health' => $storage_health,
			'table_metrics'  => $table_metrics,
			'job_metrics'    => $job_metrics,
			'queue_metrics'  => $queue_metrics,
			'recent_jobs'    => $recent_jobs,
			'latest_logs'    => $latest_logs,
		);
	}
}
