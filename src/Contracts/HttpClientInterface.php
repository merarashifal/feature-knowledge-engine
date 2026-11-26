<?php
/**
 * HTTP Client Port Interface.
 *
 * Provides a framework-agnostic HTTP streaming download abstraction allowing AKE
 * to stream large remote files via cURL (standalone CLI) or wp_remote_get (WordPress).
 *
 * @package           AKE
 * @subpackage        AKE\Contracts
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Contracts;

/**
 * Interface HttpClientInterface
 */
interface HttpClientInterface {

	/**
	 * Perform a GET request returning string body.
	 *
	 * @param string               $url     Target URL.
	 * @param array<string, string> $headers Request headers.
	 * @return string Response body.
	 * @throws \RuntimeException On network or HTTP error.
	 */
	public function get( string $url, array $headers = array() ): string;

	/**
	 * Stream-download a large file directly to disk with chunked writes and progress reporting.
	 *
	 * @param string        $url               Source URL.
	 * @param string        $destination_path  Local destination path.
	 * @param callable|null $progress_callback Callback receiving (int $downloaded_bytes, int $total_bytes).
	 * @return array{bytes_downloaded: int, http_code: int, duration_seconds: float}
	 * @throws \RuntimeException On download failure or invalid destination.
	 */
	public function download_to_file( string $url, string $destination_path, ?callable $progress_callback = null ): array;
}
