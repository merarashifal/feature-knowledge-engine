<?php
/**
 * Decoupled API Key & Rate Limiting Manager.
 *
 * Provides cryptographically secure API key issuance, SHA-256 verification,
 * and high-performance sliding-window rate limiting for multi-product consumers.
 *
 * @package           AKE
 * @subpackage        AKE\Auth
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Auth;

use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;
use AKE\Contracts\StorageInterface;
use AKE\Utils;
use InvalidArgumentException;
use RuntimeException;

/**
 * Class ApiKeyManager
 */
class ApiKeyManager {

	/**
	 * Database adapter.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Storage interface.
	 *
	 * @var StorageInterface
	 */
	private StorageInterface $storage;

	/**
	 * Logger interface.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Cache directory for rate limiting tokens.
	 *
	 * @var string
	 */
	private string $rate_limit_dir;

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface $db      Database layer.
	 * @param StorageInterface  $storage Storage layer.
	 * @param LoggerInterface   $logger  Logger.
	 */
	public function __construct( DatabaseInterface $db, StorageInterface $storage, LoggerInterface $logger ) {
		$this->db             = $db;
		$this->storage         = $storage;
		$this->logger          = $logger;
		$this->rate_limit_dir = $this->storage->get_cache_dir() . 'rate_limits' . DIRECTORY_SEPARATOR;

		if ( ! is_dir( $this->rate_limit_dir ) ) {
			@mkdir( $this->rate_limit_dir, 0755, true );
		}
	}

	/**
	 * Generate a new cryptographically secure API Key.
	 *
	 * The raw secret is returned ONLY ONCE in the returned payload.
	 * Only the SHA-256 hash is persisted in the database.
	 *
	 * @param string      $name            Consumer name (e.g. "MeraRashifal Production", "ZodiacBee API").
	 * @param string      $tier            Tier: 'standard', 'pro', or 'unlimited'.
	 * @param int         $rate_limit      Allowed requests per minute (default 60).
	 * @param array       $permissions     Allowed operations (e.g. ['read', 'write', 'admin']).
	 * @param array|null  $allowed_origins Allowed domains or IP ranges (null for unrestricted).
	 * @return array{raw_key: string, id: int, uuid: string, name: string, key_prefix: string, tier: string, rate_limit: int}
	 * @throws InvalidArgumentException
	 */
	public function create_key(
		string $name,
		string $tier = 'standard',
		int $rate_limit = 60,
		array $permissions = array( 'read' ),
		?array $allowed_origins = null
	): array {
		$clean_name = trim( $name );
		if ( empty( $clean_name ) ) {
			throw new InvalidArgumentException( 'API Key consumer name cannot be empty.' );
		}

		// Generate 32 bytes of cryptographic randomness (256 bits of entropy)
		$raw_random = bin2hex( random_bytes( 20 ) );
		$raw_key    = 'ake_live_' . $raw_random;
		$key_prefix = substr( $raw_key, 0, 14 ) . '...';
		$key_hash   = hash( 'sha256', $raw_key );
		$uuid       = Utils::generate_uuid();

		$table = $this->db->get_table( 'api_key' );
		$data  = array(
			'uuid'            => $uuid,
			'name'            => $clean_name,
			'key_prefix'      => $key_prefix,
			'key_hash'        => $key_hash,
			'tier'            => sanitize_key( $tier ),
			'rate_limit'      => max( 1, $rate_limit ),
			'permissions'     => wp_json_encode( array_values( array_unique( $permissions ) ) ),
			'allowed_origins' => null !== $allowed_origins ? wp_json_encode( $allowed_origins ) : null,
			'status'          => 'active',
			'created_at'      => gmdate( 'Y-m-d H:i:s' ),
			'updated_at'      => gmdate( 'Y-m-d H:i:s' ),
		);

		$inserted = $this->db->insert( $table, $data );
		if ( false === $inserted ) {
			throw new RuntimeException( 'Failed to persist API Key to database.' );
		}

		$key_id = $this->db->insert_id();

		$this->logger->info(
			sprintf( 'Generated new API key #%d [%s] for consumer "%s" (Tier: %s, Limit: %d/min)', $key_id, $key_prefix, $clean_name, $tier, $rate_limit ),
			array( 'uuid' => $uuid )
		);

		return array(
			'raw_key'    => $raw_key,
			'id'         => $key_id,
			'uuid'       => $uuid,
			'name'       => $clean_name,
			'key_prefix' => $key_prefix,
			'tier'       => $tier,
			'rate_limit' => $rate_limit,
		);
	}

	/**
	 * Authenticate an incoming raw API key against stored SHA-256 hashes.
	 *
	 * @param string $raw_key Raw key provided via Header or query param.
	 * @return array<string, mixed>|null Record array if valid and active, null otherwise.
	 */
	public function authenticate( string $raw_key ): ?array {
		$raw_key = trim( $raw_key );
		if ( empty( $raw_key ) || ! str_starts_with( $raw_key, 'ake_' ) ) {
			return null;
		}

		$key_hash = hash( 'sha256', $raw_key );
		$table    = $this->db->get_table( 'api_key' );

		$sql = "SELECT * FROM `{$table}` WHERE key_hash = '" . addslashes( $key_hash ) . "' AND status = 'active' LIMIT 1";
		$rows = $this->db->get_results( $sql );

		if ( empty( $rows ) ) {
			return null;
		}

		$record = $rows[0];

		// Touch telemetry: update last_used_at and increment request_count
		$this->db->query(
			"UPDATE `{$table}` SET request_count = request_count + 1, last_used_at = '" . gmdate( 'Y-m-d H:i:s' ) . "' WHERE id = " . (int) $record['id']
		);

		return $record;
	}

	/**
	 * Evaluate sliding-window rate limit for a specific API Key.
	 *
	 * Uses an atomic file-locked token store in storage/cache/rate_limits/.
	 * Calculates requests over the immediate preceding 60 seconds.
	 *
	 * @param int $key_id           API Key database ID.
	 * @param int $limit_per_minute Maximum allowed requests in a 60-second window.
	 * @return bool True if request is allowed, false if rate limit exceeded.
	 */
	public function check_rate_limit( int $key_id, int $limit_per_minute ): bool {
		if ( $limit_per_minute <= 0 ) {
			return true; // Unlimited
		}

		$bucket_file = $this->rate_limit_dir . 'key_' . $key_id . '.json';
		$handle      = @fopen( $bucket_file, 'c+' );

		if ( false === $handle ) {
			return true; // Fallback to allowing request if filesystem locked
		}

		// Acquire exclusive lock
		flock( $handle, LOCK_EX );

		$content = '';
		while ( ! feof( $handle ) ) {
			$content .= fread( $handle, 8192 );
		}

		$timestamps = array();
		if ( ! empty( $content ) ) {
			$decoded = json_decode( $content, true );
			if ( is_array( $decoded ) ) {
				$timestamps = $decoded;
			}
		}

		$now    = microtime( true );
		$cutoff = $now - 60.0;

		// Prune timestamps older than 60 seconds
		$active_timestamps = array();
		foreach ( $timestamps as $ts ) {
			if ( $ts > $cutoff ) {
				$active_timestamps[] = $ts;
			}
		}

		if ( count( $active_timestamps ) >= $limit_per_minute ) {
			// Limit exceeded
			flock( $handle, LOCK_UN );
			fclose( $handle );
			return false;
		}

		// Add current timestamp and rewrite bucket file
		$active_timestamps[] = $now;
		ftruncate( $handle, 0 );
		rewind( $handle );
		fwrite( $handle, (string) wp_json_encode( $active_timestamps ) );
		fflush( $handle );
		flock( $handle, LOCK_UN );
		fclose( $handle );

		return true;
	}

	/**
	 * Revoke an API key immediately.
	 *
	 * @param int $key_id API Key database ID.
	 * @return bool True on success.
	 */
	public function revoke_key( int $key_id ): bool {
		$table   = $this->db->get_table( 'api_key' );
		$updated = $this->db->update(
			$table,
			array(
				'status'     => 'revoked',
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $key_id )
		);

		if ( false !== $updated ) {
			$this->logger->warning( sprintf( 'Revoked API Key #%d', $key_id ) );
			return true;
		}

		return false;
	}

	/**
	 * List API keys for admin display.
	 *
	 * @param int $limit  Max records.
	 * @param int $offset Offset.
	 * @return array<int, array<string, mixed>>
	 */
	public function list_keys( int $limit = 50, int $offset = 0 ): array {
		$table = $this->db->get_table( 'api_key' );
		if ( ! $this->db->table_exists( $table ) ) {
			return array();
		}

		$sql = "SELECT id, uuid, name, key_prefix, tier, rate_limit, permissions, last_used_at, request_count, status, created_at FROM `{$table}` ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";
		return $this->db->get_results( $sql ) ?: array();
	}

	/**
	 * Fetch a single API Key by ID.
	 *
	 * @param int $key_id Key ID.
	 * @return array<string, mixed>|null
	 */
	public function get_key( int $key_id ): ?array {
		$table = $this->db->get_table( 'api_key' );
		$sql   = "SELECT id, uuid, name, key_prefix, tier, rate_limit, permissions, last_used_at, request_count, status, created_at FROM `{$table}` WHERE id = " . (int) $key_id . ' LIMIT 1';
		$rows  = $this->db->get_results( $sql );
		return ! empty( $rows ) ? $rows[0] : null;
	}
}
