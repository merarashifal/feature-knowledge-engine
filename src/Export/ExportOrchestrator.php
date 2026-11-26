<?php
/**
 * Export Pipeline Orchestrator.
 *
 * Coordinates zero-memory cursor-based database extractions, format formatting,
 * optional zip compression, checksum generation, and audit logging.
 *
 * @package           AKE
 * @subpackage        AKE\Export
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Export;

use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;
use AKE\Contracts\StorageInterface;
use AKE\Export\Drivers\CsvExporter;
use AKE\Export\Drivers\GeoJsonExporter;
use AKE\Export\Drivers\JsonGraphExporter;
use AKE\Export\Drivers\SqlExporter;
use AKE\Utils;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Class ExportOrchestrator
 */
class ExportOrchestrator {

	/**
	 * Database controller.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Storage directory manager.
	 *
	 * @var StorageInterface
	 */
	private StorageInterface $storage;

	/**
	 * Logger instance.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Format driver instances.
	 *
	 * @var array<string, ExporterInterface>
	 */
	private array $drivers = array();

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface $db      Database adapter.
	 * @param StorageInterface  $storage Storage directory provider.
	 * @param LoggerInterface   $logger  Logger instance.
	 */
	public function __construct( DatabaseInterface $db, StorageInterface $storage, LoggerInterface $logger ) {
		$this->db      = $db;
		$this->storage = $storage;
		$this->logger  = $logger;

		$this->register_driver( new GeoJsonExporter() );
		$this->register_driver( new JsonGraphExporter() );
		$this->register_driver( new CsvExporter() );
		$this->register_driver( new SqlExporter() );
	}

	/**
	 * Register an exporter format driver.
	 *
	 * @param ExporterInterface $driver Exporter instance.
	 * @return void
	 */
	public function register_driver( ExporterInterface $driver ): void {
		$this->drivers[ $driver->get_format() ] = $driver;
	}

	/**
	 * Retrieve all registered format drivers.
	 *
	 * @return array<string, ExporterInterface>
	 */
	public function get_drivers(): array {
		return $this->drivers;
	}

	/**
	 * Execute an export job.
	 *
	 * @param string               $format      Target format: 'geojson', 'json', 'csv', 'sql'.
	 * @param string               $scope       Target entity scope: 'places', 'entities', 'relations'.
	 * @param array<string, mixed> $filters     Filters (e.g. ['country_id' => 1, 'entity_type' => 'temple']).
	 * @param bool                 $compress    Zip compress artifact. Default true.
	 * @param int                  $chunk_size  Records per query chunk. Default 1000.
	 * @param callable|null        $progress_cb Progress callback: fn(int $records_exported).
	 * @return array{file_path: string, file_name: string, file_size: int, file_size_human: string, record_count: int, checksum: string, duration_seconds: float}
	 * @throws InvalidArgumentException
	 * @throws RuntimeException
	 */
	public function export(
		string $format,
		string $scope = 'places',
		array $filters = array(),
		bool $compress = true,
		int $chunk_size = 1000,
		?callable $progress_cb = null
	): array {
		$format = strtolower( trim( $format ) );
		if ( ! isset( $this->drivers[ $format ] ) ) {
			throw new InvalidArgumentException( "Unsupported export format: '{$format}'" );
		}

		$driver    = $this->drivers[ $format ];
		$start_time = microtime( true );

		$scope_key = sanitize_key( $scope );
		$date_slug = gmdate( 'Ymd_His' );
		$base_name = "ake_{$scope_key}_{$date_slug}";
		$file_ext  = $driver->get_extension();
		$raw_file  = $this->storage->get_exports_dir() . "{$base_name}.{$file_ext}";

		$handle = fopen( $raw_file, 'w+b' );
		if ( false === $handle ) {
			throw new RuntimeException( "Unable to open export destination: {$raw_file}" );
		}

		$this->logger->info( "Starting {$format} export for scope '{$scope}'", array( 'file' => $raw_file ) );

		// 1. Initialize format stream
		$driver->start( $handle, array( 'table_name' => $this->db->get_table( $scope_key ) ) );

		// 2. Cursor-based streaming query
		$table_name = $this->db->get_table( $scope_key );
		$last_id    = 0;
		$total_rows = 0;
		$is_first   = true;

		$where_clauses = array();
		if ( 'places' === $scope_key && ! empty( $filters['country_id'] ) ) {
			$where_clauses[] = 'country_id = ' . (int) $filters['country_id'];
		}
		if ( 'entities' === $scope_key && ! empty( $filters['entity_type'] ) ) {
			$where_clauses[] = "entity_type = '" . addslashes( (string) $filters['entity_type'] ) . "'";
		}

		$extra_where = ! empty( $where_clauses ) ? ' AND ' . implode( ' AND ', $where_clauses ) : '';

		while ( true ) {
			$sql = "SELECT * FROM `{$table_name}` WHERE id > {$last_id} {$extra_where} ORDER BY id ASC LIMIT {$chunk_size}";
			$chunk = $this->db->get_results( $sql );

			if ( empty( $chunk ) ) {
				break;
			}

			$count = count( $chunk );
			$total_rows += $count;
			$last_row = end( $chunk );
			$last_id  = (int) $last_row['id'];

			// Determine if this is the final chunk
			$is_last = $count < $chunk_size;

			$driver->write_chunk( $handle, $chunk, $is_first, $is_last );
			$is_first = false;

			if ( null !== $progress_cb ) {
				$progress_cb( $total_rows );
			}

			if ( $is_last ) {
				break;
			}
		}

		// 3. Finalize format stream
		$driver->finish( $handle );
		fclose( $handle );

		$final_file = $raw_file;
		$final_name = basename( $raw_file );

		// 4. Optional Zip Compression
		if ( $compress && class_exists( 'ZipArchive' ) ) {
			$zip_file = $this->storage->get_exports_dir() . "{$base_name}.zip";
			$zip      = new ZipArchive();

			if ( true === $zip->open( $zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
				$zip->addFile( $raw_file, basename( $raw_file ) );
				$zip->close();

				@unlink( $raw_file ); // Remove raw file to save disk space
				$final_file = $zip_file;
				$final_name = basename( $zip_file );
			}
		}

		$file_size = file_exists( $final_file ) ? (int) filesize( $final_file ) : 0;
		$checksum  = file_exists( $final_file ) ? (string) hash_file( 'sha256', $final_file ) : '';
		$duration  = round( microtime( true ) - $start_time, 2 );

		// 5. Record in ake_export_log
		$t_export_log = $this->db->get_table( 'export_log' );
		if ( $this->db->table_exists( $t_export_log ) ) {
			$this->db->insert(
				$t_export_log,
				array(
					'job_id'       => null,
					'format'       => $format,
					'file_name'    => $final_name,
					'file_size'    => $file_size,
					'record_count' => $total_rows,
					'checksum'     => $checksum,
					'created_at'   => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		}

		$this->logger->info(
			"Export completed: {$final_name} ({$total_rows} records, " . Utils::bytes_to_human( $file_size ) . " in {$duration}s)",
			array( 'checksum' => $checksum )
		);

		return array(
			'file_path'        => $final_file,
			'file_name'        => $final_name,
			'file_size'        => $file_size,
			'file_size_human'  => Utils::bytes_to_human( $file_size ),
			'record_count'     => $total_rows,
			'checksum'         => $checksum,
			'duration_seconds' => $duration,
		);
	}
}
