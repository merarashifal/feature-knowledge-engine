<?php
/**
 * Asynchronous job queue coordinator and task scheduler.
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
 * Class Queue
 *
 * Non-blocking batch queue engine interfacing with ake_queue.
 */
class Queue {

	public const STATUS_PENDING   = 'pending';
	public const STATUS_RUNNING   = 'running';
	public const STATUS_COMPLETED = 'completed';
	public const STATUS_FAILED    = 'failed';

	/**
	 * Enqueue a task into the queue.
	 *
	 * @param int                  $job_id       Parent job ID.
	 * @param string               $task_type    Specific worker task identifier.
	 * @param array<string, mixed> $payload      Arbitrary JSON-serializable parameters.
	 * @param int                  $priority     Priority level (1 highest, 10 lowest). Default 5.
	 * @param int                  $max_attempts Maximum retry attempts. Default 3.
	 * @return int|false Enqueued task ID or false on failure.
	 */
	public static function push( int $job_id, string $task_type, array $payload, int $priority = 5, int $max_attempts = 3 ): int|false {
		global $wpdb;

		$uuid  = Utils::generate_uuid4();
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'queue';

		$inserted = $wpdb->insert(
			$table,
			array(
				'uuid'         => $uuid,
				'job_id'       => $job_id,
				'task_type'    => sanitize_key( $task_type ),
				'payload'      => wp_json_encode( $payload ),
				'priority'     => max( 1, min( 10, $priority ) ),
				'status'       => self::STATUS_PENDING,
				'attempts'     => 0,
				'max_attempts' => max( 1, $max_attempts ),
				'scheduled_at' => gmdate( 'Y-m-d H:i:s' ),
				'created_at'   => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%d', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s' )
		);

		return false !== $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Fetch next pending tasks ordered by priority and schedule time.
	 *
	 * @param int $limit Maximum tasks to retrieve. Default 10.
	 * @return array<int, object>
	 */
	public static function pop( int $limit = 10 ): array {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'queue';

		$now   = gmdate( 'Y-m-d H:i:s' );
		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT * FROM {$table}
			 WHERE status = %s AND scheduled_at <= %s AND attempts < max_attempts
			 ORDER BY priority ASC, scheduled_at ASC, id ASC
			 LIMIT %d",
			self::STATUS_PENDING,
			$now,
			$limit
		);

		return $wpdb->get_results( $query ) ?? array();
	}

	/**
	 * Mark a task as running and increment attempts.
	 *
	 * @param int $task_id Queue task ID.
	 * @return bool
	 */
	public static function claim( int $task_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'queue';

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"UPDATE {$table}
			 SET status = %s, attempts = attempts + 1, started_at = %s
			 WHERE id = %d AND status = %s",
			self::STATUS_RUNNING,
			gmdate( 'Y-m-d H:i:s' ),
			$task_id,
			self::STATUS_PENDING
		);

		return false !== $wpdb->query( $query );
	}

	/**
	 * Mark a task as completed.
	 *
	 * @param int $task_id Queue task ID.
	 * @return bool
	 */
	public static function complete( int $task_id ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'queue';

		$updated = $wpdb->update(
			$table,
			array(
				'status'       => self::STATUS_COMPLETED,
				'completed_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $task_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Mark a task as failed with optional error message.
	 *
	 * @param int    $task_id Task ID.
	 * @param string $error   Error description.
	 * @return bool
	 */
	public static function fail( int $task_id, string $error = '' ): bool {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'queue';

		$updated = $wpdb->update(
			$table,
			array(
				'status'        => self::STATUS_FAILED,
				'error_message' => $error,
			),
			array( 'id' => $task_id ),
			array( '%s', '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Get queue metrics across all statuses.
	 *
	 * @return array<string, int>
	 */
	public static function get_metrics(): array {
		global $wpdb;
		$table = $wpdb->prefix . AKE_PLUGIN_PREFIX . 'queue';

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
}
