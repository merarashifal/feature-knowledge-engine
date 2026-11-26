<?php
/**
 * GeoNames Remote Downloader and Asset Staging Manager.
 *
 * Coordinates downloading of official GeoNames datasets into protected storage
 * with resumable chunked streams and audit logging.
 *
 * @package           AKE
 * @subpackage        AKE\GeoNames
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\GeoNames;

use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\HttpClientInterface;
use AKE\Contracts\LoggerInterface;
use AKE\Contracts\StorageInterface;
use RuntimeException;

/**
 * Class GeoNamesDownloader
 */
class GeoNamesDownloader {

	public const BASE_URL = 'https://download.geonames.org/export/dump/';

	/**
	 * Standard dataset catalog map.
	 *
	 * @var array<string, string>
	 */
	public const DATASETS = array(
		'country_info'    => 'countryInfo.txt',
		'admin1_codes'    => 'admin1CodesASCII.txt',
		'admin2_codes'    => 'admin2Codes.txt',
		'places_in'       => 'IN.zip',
		'alternate_names' => 'alternateNames.zip',
	);

	/**
	 * HTTP Client adapter.
	 *
	 * @var HttpClientInterface
	 */
	private HttpClientInterface $http;

	/**
	 * Storage directory manager.
	 *
	 * @var StorageInterface
	 */
	private StorageInterface $storage;

	/**
	 * Database controller.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Logger instance.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Constructor.
	 *
	 * @param HttpClientInterface $http    HTTP client adapter.
	 * @param StorageInterface    $storage Storage directory provider.
	 * @param DatabaseInterface   $db      Database interface.
	 * @param LoggerInterface     $logger  Logger instance.
	 */
	public function __construct(
		HttpClientInterface $http,
		StorageInterface $storage,
		DatabaseInterface $db,
		LoggerInterface $logger
	) {
		$this->http    = $http;
		$this->storage = $storage;
		$this->db      = $db;
		$this->logger  = $logger;
	}

	/**
	 * Download a registered standard dataset by key.
	 *
	 * @param string        $dataset_key       Key in DATASETS (e.g. 'country_info', 'places_in').
	 * @param callable|null $progress_callback Callback taking (int $downloaded_bytes, int $total_bytes).
	 * @param bool          $force_refresh     Re-download even if file exists. Default false.
	 * @return string Local destination path.
	 * @throws RuntimeException
	 */
	public function download_dataset( string $dataset_key, ?callable $progress_callback = null, bool $force_refresh = false ): string {
		if ( ! isset( self::DATASETS[ $dataset_key ] ) ) {
			throw new RuntimeException( "Unknown dataset key: {$dataset_key}" );
		}

		$filename = self::DATASETS[ $dataset_key ];
		$url      = self::BASE_URL . $filename;

		return $this->download_file( $url, $filename, $progress_callback, $force_refresh );
	}

	/**
	 * Download places archive for any ISO2 country code.
	 *
	 * @param string        $country_iso       ISO 2-letter country code (e.g. 'IN', 'US', 'GB').
	 * @param callable|null $progress_callback Callback.
	 * @param bool          $force_refresh     Re-download.
	 * @return string Local destination path.
	 */
	public function download_country_places( string $country_iso, ?callable $progress_callback = null, bool $force_refresh = false ): string {
		$iso      = strtoupper( trim( $country_iso ) );
		$filename = "{$iso}.zip";
		$url      = self::BASE_URL . $filename;

		return $this->download_file( $url, $filename, $progress_callback, $force_refresh );
	}

	/**
	 * Download a remote file to storage/downloads/.
	 *
	 * @param string        $url               Source URL.
	 * @param string        $filename          Local destination filename.
	 * @param callable|null $progress_callback Optional progress callback.
	 * @param bool          $force_refresh     Force re-download.
	 * @return string Absolute local path.
	 * @throws RuntimeException
	 */
	public function download_file( string $url, string $filename, ?callable $progress_callback = null, bool $force_refresh = false ): string {
		$dest_path = $this->storage->get_downloads_dir() . $filename;

		// If already exists and not forcing refresh, return immediately
		if ( file_exists( $dest_path ) && filesize( $dest_path ) > 0 && ! $force_refresh ) {
			$this->logger->info( "Using existing cached dataset: {$filename}", array( 'path' => $dest_path ) );
			return $dest_path;
		}

		$this->logger->info( "Initiating remote dataset download: {$url}", array( 'destination' => $dest_path ) );

		try {
			$stats = $this->http->download_to_file( $url, $dest_path, $progress_callback );

			// Record in ake_download_log
			$table = $this->db->get_table( 'download_log' );
			if ( $this->db->table_exists( $table ) ) {
				$this->db->insert( $table, array(
					'source_url'       => $url,
					'local_path'       => $dest_path,
					'file_size'        => $stats['bytes_downloaded'],
					'http_status'      => $stats['http_code'],
					'duration_seconds' => $stats['duration_seconds'],
					'status'           => 'completed',
					'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				) );
			}

			$this->logger->info(
				"Successfully downloaded {$filename} ({$stats['bytes_downloaded']} bytes in {$stats['duration_seconds']}s)",
				$stats
			);

			return $dest_path;
		} catch ( \Throwable $e ) {
			// Record failure
			$table = $this->db->get_table( 'download_log' );
			if ( $this->db->table_exists( $table ) ) {
				$this->db->insert( $table, array(
					'source_url'       => $url,
					'local_path'       => $dest_path,
					'file_size'        => 0,
					'http_status'      => 0,
					'duration_seconds' => 0,
					'status'           => 'failed',
					'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				) );
			}

			$this->logger->error( "Download failed for {$url}: " . $e->getMessage() );
			throw $e;
		}
	}
}
