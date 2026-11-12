<?php
/**
 * Job abstraction, tracking, and lifecycle management.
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
 * Class Job
 *
 * High-level batch job coordinator interfacing with ake_job.
 */
class Job {

	public const STATUS_PENDING   = 'pending';
	public const STATUS_RUNNING   = 'running';
	public const STATUS_COMPLETED = 'completed';
	public const STATUS_FAILED    = 'failed';
	public const STATUS_CANCELLED = 'cancelled';

	/**
	 * Create a new batch job.
	 *
	 * @param string               $job_type     Type identifier (e.g., 'geonames_import', 'geojson_export').
	 * @param string               $title        Human-readable title.
	 * @param int                  $total_items  Estimated total items. Default 0.
	 * @param array<string, mixed> $metadata     Arbitrary configuration metadata.
	 * @return array{id: int, uuid: string}|false
	 */
	public static function create( string $job_type, string $title, int $total_items = 0, array $metadata = array() ): array|false {
		global $wpdb;

		$uuid  = Utils::generate_uuid4();
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$inserted = $wpdb->insert(
			$table,
			array(
				'uuid'            => $uuid,
				'job_type'        => sanitize_key( $job_type ),
				'title'           => sanitize_text_field( $title ),
				'total_items'     => max( 0, $total_items ),
				'processed_items' => 0,
				'failed_items'    => 0,
				'status'          => self::STATUS_PENDING,
				'initiated_by'    => get_current_user_id(),
				'metadata'        => ! empty( $metadata ) ? wp_json_encode( $metadata ) : null,
				'created_at'      => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%d', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return array(
			'id'   => (int) $wpdb->insert_id,
			'uuid' => $uuid,
		);
	}

	/**
	 * Mark a job as running.
	 *
	 * @param int $job_id Job internal ID.
	 * @return bool
	 */
	public static function start( int $job_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$updated = $wpdb->update(
			$table,
			array(
				'status'     => self::STATUS_RUNNING,
				'started_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Update job progress counters.
	 *
	 * @param int $job_id          Job ID.
	 * @param int $processed_delta Increment to processed count.
	 * @param int $failed_delta    Increment to failed count.
	 * @return bool
	 */
	public static function update_progress( int $job_id, int $processed_delta = 0, int $failed_delta = 0 ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"UPDATE {$table} SET processed_items = processed_items + %d, failed_items = failed_items + %d WHERE id = %d",
			$processed_delta,
			$failed_delta,
			$job_id
		);

		return false !== $wpdb->query( $query );
	}

	/**
	 * Mark job completed.
	 *
	 * @param int $job_id Job ID.
	 * @return bool
	 */
	public static function complete( int $job_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$updated = $wpdb->update(
			$table,
			array(
				'status'      => self::STATUS_COMPLETED,
				'finished_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Mark job failed.
	 *
	 * @param int                  $job_id Job ID.
	 * @param string               $reason Failure description.
	 * @param array<string, mixed> $extra  Additional metadata.
	 * @return bool
	 */
	public static function fail( int $job_id, string $reason = '', array $extra = array() ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$updated = $wpdb->update(
			$table,
			array(
				'status'      => self::STATUS_FAILED,
				'finished_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $job_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Retrieve job telemetry counters (pending, running, completed, failed).
	 *
	 * @return array<string, int>
	 */
	public static function get_metrics(): array {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$metrics = array(
			'pending'   => 0,
			'running'   => 0,
			'completed' => 0,
			'failed'    => 0,
			'total'     => 0,
		);

		$db = new DB();
		if ( ! $db->table_exists( $table ) ) {
			return $metrics;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$results = $wpdb->get_results( "SELECT status, COUNT(*) as cnt FROM {$table} GROUP BY status" );

		if ( ! empty( $results ) ) {
			foreach ( $results as $row ) {
				$status = (string) $row->status;
				$count  = (int) $row->cnt;
				if ( isset( $metrics[ $status ] ) ) {
					$metrics[ $status ] = $count;
				}
				$metrics['total'] += $count;
			}
		}

		return $metrics;
	}

	/**
	 * Get recent jobs for admin dashboard view.
	 *
	 * @param int $limit Maximum rows. Default 10.
	 * @return array<int, object>
	 */
	public static function get_recent( int $limit = 10 ): array {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'job';

		$db = new DB();
		if ( ! $db->table_exists( $table ) ) {
			return array();
		}

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT * FROM {$table} ORDER BY id DESC LIMIT %d",
			$limit
		);

		return $wpdb->get_results( $query ) ?? array();
	}
}
