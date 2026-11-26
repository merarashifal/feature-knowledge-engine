<?php
/**
 * Standalone cURL HTTP Adapter.
 *
 * Implements HttpClientInterface using native cURL with chunked streaming and progress reporting.
 *
 * @package           AKE
 * @subpackage        AKE\Adapters
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Adapters;

use AKE\Contracts\HttpClientInterface;
use RuntimeException;

/**
 * Class CurlHttpAdapter
 */
class CurlHttpAdapter implements HttpClientInterface {

	/**
	 * {@inheritdoc}
	 */
	public function get( string $url, array $headers = array() ): string {
		$ch = curl_init( $url );
		if ( false === $ch ) {
			throw new RuntimeException( "Failed to initialize cURL for URL: {$url}" );
		}

		$formatted_headers = array();
		foreach ( $headers as $key => $val ) {
			$formatted_headers[] = "{$key}: {$val}";
		}

		curl_setopt_array( $ch, array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_TIMEOUT        => 60,
			CURLOPT_HTTPHEADER     => $formatted_headers,
			CURLOPT_USERAGENT      => 'AntarmanKnowledgeEngine/1.0 (+https://antarman.com)',
		) );

		$body = curl_exec( $ch );
		$code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$err  = curl_error( $ch );
		curl_close( $ch );

		if ( false === $body || $code >= 400 ) {
			throw new RuntimeException( "HTTP GET failed [{$code}]: {$err} - {$url}" );
		}

		return (string) $body;
	}

	/**
	 * {@inheritdoc}
	 */
	public function download_to_file( string $url, string $destination_path, ?callable $progress_callback = null ): array {
		$start_time = microtime( true );

		$dir = dirname( $destination_path );
		if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) && ! mkdir( $dir, 0755, true ) && ! is_dir( $dir ) ) {
			throw new RuntimeException( "Cannot create directory for download: {$dir}" );
		}

		$fp = fopen( $destination_path, 'w+b' );
		if ( false === $fp ) {
			throw new RuntimeException( "Unable to open destination file for write: {$destination_path}" );
		}

		$ch = curl_init( $url );
		if ( false === $ch ) {
			fclose( $fp );
			throw new RuntimeException( "Failed to initialize cURL download: {$url}" );
		}

		curl_setopt_array( $ch, array(
			CURLOPT_FILE           => $fp,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_TIMEOUT        => 1800, // 30 minutes max for massive datasets
			CURLOPT_USERAGENT      => 'AntarmanKnowledgeEngine/1.0 (+https://antarman.com)',
			CURLOPT_NOPROGRESS     => false,
			CURLOPT_PROGRESSFUNCTION => function( $resource, int $total_bytes, int $downloaded_bytes ) use ( $progress_callback ) {
				if ( null !== $progress_callback && $total_bytes > 0 ) {
					$progress_callback( $downloaded_bytes, $total_bytes );
				}
				return 0; // return 0 to continue download
			},
		) );

		$success = curl_exec( $ch );
		$code    = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		$err     = curl_error( $ch );
		curl_close( $ch );
		fclose( $fp );

		$duration = round( microtime( true ) - $start_time, 2 );

		if ( ! $success || $code >= 400 ) {
			if ( file_exists( $destination_path ) ) {
				@unlink( $destination_path );
			}
			throw new RuntimeException( "cURL stream download failed [{$code}]: {$err} - {$url}" );
		}

		$downloaded_size = file_exists( $destination_path ) ? (int) filesize( $destination_path ) : 0;

		return array(
			'bytes_downloaded' => $downloaded_size,
			'http_code'        => $code,
			'duration_seconds' => $duration,
		);
	}
}
