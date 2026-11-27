<?php
/**
 * Standalone API Key HTTP Middleware.
 *
 * For headless microservices, standalone PHP endpoints, and Docker containers
 * operating outside WordPress.
 *
 * @package           AKE
 * @subpackage        AKE\Auth
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Auth;

/**
 * Class ApiKeyMiddleware
 */
class ApiKeyMiddleware {

	/**
	 * API Key Manager.
	 *
	 * @var ApiKeyManager
	 */
	private ApiKeyManager $manager;

	/**
	 * Constructor.
	 *
	 * @param ApiKeyManager $manager API Key manager.
	 */
	public function __construct( ApiKeyManager $manager ) {
		$this->manager = $manager;
	}

	/**
	 * Inspect request environment and authenticate API key.
	 *
	 * @param bool $require_auth Whether unauthenticated requests should be terminated immediately.
	 * @return array<string, mixed>|null Authenticated key record if valid, null if unauthenticated.
	 */
	public function handle( bool $require_auth = true ): ?array {
		$raw_key = $this->extract_key();

		if ( empty( $raw_key ) ) {
			if ( $require_auth ) {
				$this->send_json_error( 401, 'Unauthorized: Missing API Key in X-AKE-Key or Authorization header.' );
			}
			return null;
		}

		$key_record = $this->manager->authenticate( $raw_key );
		if ( null === $key_record ) {
			if ( $require_auth ) {
				$this->send_json_error( 403, 'Forbidden: Invalid or revoked AKE API Key.' );
			}
			return null;
		}

		// Enforce rate limiting
		$allowed = $this->manager->check_rate_limit( (int) $key_record['id'], (int) $key_record['rate_limit'] );
		if ( ! $allowed ) {
			$this->send_json_error( 429, 'Too Many Requests: Rate limit exceeded for this API Key (' . $key_record['rate_limit'] . ' req/min).' );
		}

		return $key_record;
	}

	/**
	 * Extract API key from HTTP request headers or query parameters.
	 *
	 * @return string|null
	 */
	public function extract_key(): ?string {
		// 1. Check X-AKE-Key header
		if ( ! empty( $_SERVER['HTTP_X_AKE_KEY'] ) ) {
			return trim( (string) $_SERVER['HTTP_X_AKE_KEY'] );
		}

		// 2. Check Authorization: Bearer ake_...
		if ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
			$auth = trim( (string) $_SERVER['HTTP_AUTHORIZATION'] );
			if ( preg_match( '/Bearer\s+(ake_[a-zA-Z0-9_]+)/i', $auth, $matches ) ) {
				return $matches[1];
			}
		}

		// 3. Fallback to query parameter ?api_key=ake_...
		if ( ! empty( $_GET['api_key'] ) ) {
			return trim( (string) $_GET['api_key'] );
		}

		return null;
	}

	/**
	 * Send standardized JSON error response and terminate script.
	 *
	 * @param int    $status_code HTTP response code.
	 * @param string $message     Error description.
	 * @return never
	 */
	private function send_json_error( int $status_code, string $message ): void {
		http_response_code( $status_code );
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'X-AKE-Error: ' . $message );
		echo json_encode(
			array(
				'status'  => 'error',
				'code'    => $status_code,
				'message' => $message,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		exit;
	}
}
