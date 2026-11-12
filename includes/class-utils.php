<?php
/**
 * Utility helpers and system environment diagnostics.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Utils
 *
 * Generic, reusable utility methods for UUID generation, sizing, and diagnostics.
 */
class Utils {

	/**
	 * Generate a cryptographically secure UUID v4 string (RFC 4122).
	 *
	 * Format: xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx
	 *
	 * @return string
	 */
	public static function generate_uuid4(): string {
		$data = random_bytes( 16 );

		// Set version to 0100 (UUID v4)
		$data[6] = chr( ( ord( $data[6] ) & 0x0f ) | 0x40 );
		// Set bits 6-7 to 10 (RFC 4122 variant)
		$data[8] = chr( ( ord( $data[8] ) & 0x3f ) | 0x80 );

		return vsprintf( '%s%s-%s-%s-%s-%s%s%s', str_split( bin2hex( $data ), 4 ) );
	}

	/**
	 * Validate if a given string is a valid UUID v4.
	 *
	 * @param string $uuid Candidate string.
	 * @return bool
	 */
	public static function is_valid_uuid( string $uuid ): bool {
		return 1 === preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid );
	}

	/**
	 * Format bytes into human-readable representation.
	 *
	 * @param int|float $bytes    Number of bytes.
	 * @param int       $decimals Precision decimals. Default 2.
	 * @return string
	 */
	public static function bytes_to_human( int|float $bytes, int $decimals = 2 ): string {
		$units = array( 'B', 'KB', 'MB', 'GB', 'TB', 'PB' );
		$bytes = max( (float) $bytes, 0 );
		$pow   = $bytes > 0 ? floor( log( $bytes ) / log( 1024 ) ) : 0;
		$pow   = min( (int) $pow, count( $units ) - 1 );
		$bytes /= ( 1 << ( 10 * $pow ) );

		return round( $bytes, $decimals ) . ' ' . $units[ $pow ];
	}

	/**
	 * Parse shorthand PHP byte sizes (e.g., '256M', '1G', '512K') into integer bytes.
	 *
	 * @param string|int $size Shorthand byte string or integer.
	 * @return int
	 */
	public static function parse_size( string|int $size ): int {
		$size = trim( (string) $size );
		if ( '' === $size || '-1' === $size ) {
			return -1;
		}

		$last = strtolower( substr( $size, -1 ) );
		$val  = (int) substr( $size, 0, -1 );

		switch ( $last ) {
			case 'g':
				return $val * 1024 * 1024 * 1024;
			case 'm':
				return $val * 1024 * 1024;
			case 'k':
				return $val * 1024;
			default:
				return (int) $size;
		}
	}

	/**
	 * Get comprehensive server and runtime memory stats.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_memory_stats(): array {
		$current_usage = memory_get_usage( true );
		$peak_usage    = memory_get_peak_usage( true );
		$memory_limit  = ini_get( 'memory_limit' );

		return array(
			'current'       => $current_usage,
			'current_human' => self::bytes_to_human( $current_usage ),
			'peak'          => $peak_usage,
			'peak_human'    => self::bytes_to_human( $peak_usage ),
			'limit'         => $memory_limit ? $memory_limit : 'N/A',
			'limit_bytes'   => self::parse_size( $memory_limit ? $memory_limit : '0' ),
		);
	}

	/**
	 * Check execution environment readiness.
	 *
	 * @return array{passed: bool, errors: array<string>}
	 */
	public static function check_environment(): array {
		$errors = array();

		if ( version_compare( PHP_VERSION, '8.1.0', '<' ) ) {
			$errors[] = sprintf(
				/* translators: 1: Current PHP version, 2: Required PHP version */
				__( 'Antarman Knowledge Engine requires PHP 8.1 or higher. Current version: %1$s', 'antarman-knowledge-engine' ),
				PHP_VERSION
			);
		}

		if ( ! extension_loaded( 'json' ) ) {
			$errors[] = __( 'PHP JSON extension is required but not loaded.', 'antarman-knowledge-engine' );
		}

		if ( ! extension_loaded( 'mbstring' ) ) {
			$errors[] = __( 'PHP mbstring extension is required for multibyte geospatial and vernacular indexing.', 'antarman-knowledge-engine' );
		}

		return array(
			'passed' => empty( $errors ),
			'errors' => $errors,
		);
	}
}
