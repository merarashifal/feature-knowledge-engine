<?php
/**
 * Export Framework Architecture and Formatter Coordinator.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Interface Exporter_Interface
 *
 * Contract for all dataset exporters (JSON, CSV, SQL, GeoJSON).
 */
interface Exporter_Interface {

	/**
	 * Unique format driver identifier (e.g. 'json', 'csv', 'geojson', 'sql').
	 *
	 * @return string
	 */
	public function get_format(): string;

	/**
	 * Human-readable format name.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * MIME content type.
	 *
	 * @return string
	 */
	public function get_mime_type(): string;

	/**
	 * File extension (e.g. 'json', 'csv', 'geojson', 'sql').
	 *
	 * @return string
	 */
	public function get_file_extension(): string;

	/**
	 * Stream or append a chunk of records into the export file.
	 *
	 * @param resource             $file_handle Open write handle.
	 * @param array<int, array>    $records     Batch records.
	 * @param bool                 $is_first    Whether this is the first chunk (headers).
	 * @param bool                 $is_last     Whether this is the final chunk (footers).
	 * @return int Bytes written.
	 */
	public function write_chunk( $file_handle, array $records, bool $is_first, bool $is_last ): int;
}

/**
 * Class Export
 *
 * High-level coordinator managing dataset exporter registry and dispatching.
 */
class Export {

	/**
	 * Registered export format drivers.
	 *
	 * @var array<string, string>
	 */
	private array $drivers = array(
		'json'    => 'Structured JSON Graph Export',
		'csv'     => 'Standard Flat CSV / Spreadsheet',
		'geojson' => 'GeoJSON FeatureCollection (for Map Layers & GIS)',
		'sql'     => 'Raw MySQL Data Dump (INSERT statements)',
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
	 * Get list of all available export formats.
	 *
	 * @return array<string, string>
	 */
	public function get_supported_drivers(): array {
		return $this->drivers;
	}

	/**
	 * Initiate an export job session.
	 *
	 * @param string               $format  Target format driver key.
	 * @param string               $scope   Entity scope (e.g. 'places', 'temples', 'all').
	 * @param array<string, mixed> $filters Country/state or category filters.
	 * @return array{id: int, uuid: string}|false
	 */
	public function initiate_export( string $format, string $scope = 'all', array $filters = array() ): array|false {
		if ( ! isset( $this->drivers[ $format ] ) ) {
			$this->logger->error( "Attempted to initiate unknown export format: {$format}" );
			return false;
		}

		$title = sprintf( 'Export [%s] — %s', strtoupper( $format ), ucfirst( $scope ) );
		$job   = Job::create(
			'export_' . $format,
			$title,
			0,
			array(
				'format'  => $format,
				'scope'   => $scope,
				'filters' => $filters,
			)
		);

		if ( $job ) {
			$this->logger->info(
				"Export job #{$job['id']} created for format {$format}",
				array( 'job' => $job, 'scope' => $scope )
			);
		}

		return $job;
	}
}
