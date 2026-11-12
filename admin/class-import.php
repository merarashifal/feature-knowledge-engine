<?php
/**
 * Import Framework Architecture and Driver Coordinator.
 *
 * @package           AKE
 * @subpackage        AKE/Admin
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Admin;

use AKE\Storage;
use AKE\Logger;
use AKE\Job;
use AKE\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface Importer_Interface
 *
 * Contract for all dataset importers (GeoNames, CSV, JSON, OpenStreetMap, Government).
 */
interface Importer_Interface {

	/**
	 * Unique driver identifier (e.g. 'geonames', 'csv', 'osm').
	 *
	 * @return string
	 */
	public function get_driver_id(): string;

	/**
	 * Human-readable name.
	 *
	 * @return string
	 */
	public function get_driver_name(): string;

	/**
	 * Supported file extensions (e.g. ['zip', 'txt', 'csv']).
	 *
	 * @return array<int, string>
	 */
	public function get_supported_extensions(): array;

	/**
	 * Validate source file format and readiness.
	 *
	 * @param string $file_path Absolute path to source dataset.
	 * @return array{valid: bool, errors: array<string>}
	 */
	public function validate( string $file_path ): array;

	/**
	 * Plan and partition import into queued chunks without loading full dataset in memory.
	 *
	 * @param int                  $job_id    Registered Job ID.
	 * @param string               $file_path Source file path.
	 * @param array<string, mixed> $options   Driver options (e.g. country filter, category filter).
	 * @return int Total tasks queued.
	 */
	public function plan( int $job_id, string $file_path, array $options = array() ): int;

	/**
	 * Execute a single batch task from the queue.
	 *
	 * @param array<string, mixed> $task_payload Chunk parameters.
	 * @return array{processed: int, failed: int, errors: array<string>}
	 */
	public function process_task( array $task_payload ): array;
}

/**
 * Class Import
 *
 * High-level coordinator managing dataset importer registry and job dispatching.
 */
class Import {

	/**
	 * Registered importer drivers.
	 *
	 * @var array<string, string>
	 */
	private array $drivers = array(
		'geonames'   => 'GeoNames Importer (World & India Places)',
		'csv'        => 'Universal Tabular CSV Importer',
		'json'       => 'Antarman Knowledge Graph JSON Importer',
		'osm'        => 'OpenStreetMap Geospatial Features Importer',
		'government' => 'Government & Official Gazette Datasets',
	);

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
	 * Constructor.
	 *
	 * @param Storage $storage Storage manager instance.
	 * @param Logger  $logger  Logger instance.
	 */
	public function __construct( Storage $storage, Logger $logger ) {
		$this->storage = $storage;
		$this->logger  = $logger;
	}

	/**
	 * Get list of all available importer drivers.
	 *
	 * @return array<string, string>
	 */
	public function get_supported_drivers(): array {
		return $this->drivers;
	}

	/**
	 * Initiate an import job session.
	 *
	 * @param string               $driver_id Target driver key.
	 * @param string               $source    Source dataset file or remote URL.
	 * @param array<string, mixed> $options   Configuration options.
	 * @return array{id: int, uuid: string}|false
	 */
	public function initiate_import( string $driver_id, string $source, array $options = array() ): array|false {
		if ( ! isset( $this->drivers[ $driver_id ] ) ) {
			$this->logger->error( "Attempted to initiate unknown import driver: {$driver_id}" );
			return false;
		}

		$title = sprintf( 'Import [%s] — %s', strtoupper( $driver_id ), basename( $source ) );
		$job   = Job::create( 'import_' . $driver_id, $title, 0, array_merge( $options, array( 'source' => $source ) ) );

		if ( $job ) {
			$this->logger->info(
				"Import job #{$job['id']} created for driver {$driver_id}",
				array( 'job' => $job, 'source' => $source )
			);
		}

		return $job;
	}
}
