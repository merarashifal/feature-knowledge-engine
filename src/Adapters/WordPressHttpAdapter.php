<?php
/**
 * WordPress HTTP Adapter.
 *
 * Implements HttpClientInterface leveraging WordPress HTTP API and cURL fallbacks.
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
 * Class WordPressHttpAdapter
 */
class WordPressHttpAdapter implements HttpClientInterface {

	/**
	 * Internal fallback cURL client.
	 *
	 * @var CurlHttpAdapter
	 */
	private CurlHttpAdapter $curl;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->curl = new CurlHttpAdapter();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get( string $url, array $headers = array() ): string {
		if ( function_exists( 'wp_remote_get' ) ) {
			$response = wp_remote_get( $url, array(
				'timeout'    => 60,
				'headers'    => $headers,
				'user-agent' => 'AntarmanKnowledgeEngine/1.0 (+https://antarman.com)',
			) );

			if ( is_wp_error( $response ) ) {
				throw new RuntimeException( 'WordPress HTTP request failed: ' . $response->get_error_message() );
			}

			$code = wp_remote_retrieve_response_code( $response );
			if ( $code >= 400 ) {
				throw new RuntimeException( "HTTP GET failed with status {$code}: {$url}" );
			}

			return (string) wp_remote_retrieve_body( $response );
		}

		return $this->curl->get( $url, $headers );
	}

	/**
	 * {@inheritdoc}
	 */
	public function download_to_file( string $url, string $destination_path, ?callable $progress_callback = null ): array {
		// Prefer direct cURL stream for massive multi-megabyte archives to preserve memory and enable live progress
		if ( extension_loaded( 'curl' ) ) {
			return $this->curl->download_to_file( $url, $destination_path, $progress_callback );
		}

		// Fallback to wp_remote_get streaming
		$start_time = microtime( true );
		$dir        = dirname( $destination_path );

		if ( function_exists( 'wp_mkdir_p' ) ) {
			wp_mkdir_p( $dir );
		}

		$response = wp_remote_get( $url, array(
			'timeout'  => 1800,
			'stream'   => true,
			'filename' => $destination_path,
		) );

		$duration = round( microtime( true ) - $start_time, 2 );

		if ( is_wp_error( $response ) ) {
			throw new RuntimeException( 'wp_remote_get stream failed: ' . $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 400 ) {
			throw new RuntimeException( "Download failed with status {$code}: {$url}" );
		}

		$downloaded_size = file_exists( $destination_path ) ? (int) filesize( $destination_path ) : 0;

		return array(
			'bytes_downloaded' => $downloaded_size,
			'http_code'        => $code,
			'duration_seconds' => $duration,
		);
	}
}
