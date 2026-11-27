<?php
/**
 * WordPress REST API Authentication & Rate Limiting Guard.
 *
 * Intercepts incoming requests under the ake/v1 namespace to authenticate
 * Bearer API keys and apply sliding-window rate limiting.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

use AKE\Adapters\WordPressDatabaseAdapter;
use AKE\Auth\ApiKeyManager;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Auth
 */
class Auth {

	/**
	 * Currently authenticated API key record for this request.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $current_key = null;

	/**
	 * Filter: rest_authentication_errors
	 *
	 * Authenticates incoming API keys for ake/v1 requests.
	 *
	 * @param WP_Error|null|true $result Current auth status.
	 * @return WP_Error|null|true
	 */
	public function authenticate_rest_request( $result ) {
		// Only intercept if no previous authentication error was returned
		if ( ! empty( $result ) && is_wp_error( $result ) ) {
			return $result;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( ! str_contains( $request_uri, '/ake/v1' ) ) {
			return $result;
		}

		$raw_key = $this->extract_key();
		if ( empty( $raw_key ) ) {
			// No API key provided; let WordPress standard auth (admin cookie/nonce) evaluate
			return $result;
		}

		$db_adapter = new WordPressDatabaseAdapter();
		$storage    = Storage::get_instance();
		$logger     = Logger::get_instance();
		$key_mgr    = new ApiKeyManager( $db_adapter, $storage, $logger );

		$record = $key_mgr->authenticate( $raw_key );
		if ( null === $record ) {
			return new WP_Error(
				'ake_invalid_key',
				__( 'Invalid or revoked AKE API Key.', 'antarman-knowledge-engine' ),
				array( 'status' => 401 )
			);
		}

		// Enforce Rate Limiting
		$allowed = $key_mgr->check_rate_limit( (int) $record['id'], (int) $record['rate_limit'] );
		if ( ! $allowed ) {
			return new WP_Error(
				'ake_rate_limit_exceeded',
				sprintf(
					/* translators: %d: allowed requests per minute */
					__( 'Rate limit exceeded for this API Key (%d requests/min).', 'antarman-knowledge-engine' ),
					(int) $record['rate_limit']
				),
				array( 'status' => 429 )
			);
		}

		self::$current_key = $record;

		// Return true to mark request as authenticated to WordPress REST Server
		return true;
	}

	/**
	 * Extract API key from request.
	 *
	 * @return string|null
	 */
	private function extract_key(): ?string {
		if ( ! empty( $_SERVER['HTTP_X_AKE_KEY'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_AKE_KEY'] ) );
		}

		if ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
			$auth = sanitize_text_field( wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ) );
			if ( preg_match( '/Bearer\s+(ake_[a-zA-Z0-9_]+)/i', $auth, $m ) ) {
				return $m[1];
			}
		}

		if ( isset( $_GET['api_key'] ) ) {
			return sanitize_text_field( wp_unslash( $_GET['api_key'] ) );
		}

		return null;
	}

	/**
	 * Get the currently authenticated API key record, if any.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_current_key(): ?array {
		return self::$current_key;
	}

	/**
	 * Check if current request has a specific permission.
	 *
	 * @param string $permission Permission string (e.g. 'read', 'write', 'admin').
	 * @return bool
	 */
	public static function has_permission( string $permission ): bool {
		// Logged in admin always has permission
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		if ( null === self::$current_key ) {
			return false;
		}

		$perms = array();
		if ( ! empty( self::$current_key['permissions'] ) ) {
			$decoded = json_decode( (string) self::$current_key['permissions'], true );
			if ( is_array( $decoded ) ) {
				$perms = $decoded;
			}
		}

		return in_array( $permission, $perms, true ) || in_array( 'admin', $perms, true );
	}
}
