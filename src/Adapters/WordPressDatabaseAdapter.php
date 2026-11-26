<?php
/**
 * WordPress Database Adapter.
 *
 * Implements DatabaseInterface using WordPress $wpdb.
 *
 * @package           AKE
 * @subpackage        AKE\Adapters
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Adapters;

use AKE\Contracts\DatabaseInterface;
use wpdb;

/**
 * Class WordPressDatabaseAdapter
 */
class WordPressDatabaseAdapter implements DatabaseInterface {

	/**
	 * WordPress DB instance.
	 *
	 * @var wpdb
	 */
	private wpdb $wpdb;

	/**
	 * Table prefix (defaults to 'ake_').
	 *
	 * @var string
	 */
	private string $ake_prefix;

	/**
	 * Constructor.
	 *
	 * @param wpdb|null $wpdb       WordPress db instance.
	 * @param string    $ake_prefix AKE table prefix. Default 'ake_'.
	 */
	public function __construct( ?wpdb $wpdb = null, string $ake_prefix = 'ake_' ) {
		if ( null === $wpdb ) {
			global $wpdb;
		}
		$this->wpdb       = $wpdb;
		$this->ake_prefix = $ake_prefix;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_table( string $table_key ): string {
		return $this->wpdb->prefix . $this->ake_prefix . $table_key;
	}

	/**
	 * {@inheritdoc}
	 */
	public function table_exists( string $full_table_name ): bool {
		$query = $this->wpdb->prepare( 'SHOW TABLES LIKE %s', $full_table_name );
		return $this->wpdb->get_var( $query ) === $full_table_name;
	}

	/**
	 * {@inheritdoc}
	 */
	public function prepare( string $query, ...$args ): string {
		return $this->wpdb->prepare( $query, ...$args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function query( string $query ): int|bool {
		return $this->wpdb->query( $query );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_row( string $query ): array|object|null {
		return $this->wpdb->get_row( $query, ARRAY_A );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_results( string $query ): array {
		return $this->wpdb->get_results( $query, ARRAY_A ) ?? array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_var( string $query ): string|int|float|null {
		return $this->wpdb->get_var( $query );
	}

	/**
	 * {@inheritdoc}
	 */
	public function insert( string $table, array $data ): int|false {
		$result = $this->wpdb->insert( $table, $data );
		return false !== $result ? (int) $this->wpdb->insert_id : false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function update( string $table, array $data, array $where ): int|false {
		$result = $this->wpdb->update( $table, $data, $where );
		return false !== $result ? (int) $result : false;
	}

	/**
	 * {@inheritdoc}
	 */
	public function batch_upsert( string $table, array $rows, array $update_cols = array() ): int {
		if ( empty( $rows ) ) {
			return 0;
		}

		$first_row = reset( $rows );
		$columns   = array_keys( $first_row );
		$col_names = implode( ', ', array_map( static fn( $c ) => "`{$c}`", $columns ) );

		$value_placeholders = array();
		$bind_values        = array();

		foreach ( $rows as $row ) {
			$placeholders = array();
			foreach ( $columns as $col ) {
				$val = $row[ $col ] ?? null;
				if ( null === $val ) {
					$placeholders[] = 'NULL';
				} elseif ( is_int( $val ) ) {
					$placeholders[] = '%d';
					$bind_values[]  = $val;
				} elseif ( is_float( $val ) ) {
					$placeholders[] = '%f';
					$bind_values[]  = $val;
				} else {
					$placeholders[] = '%s';
					$bind_values[]  = (string) $val;
				}
			}
			$value_placeholders[] = '(' . implode( ', ', $placeholders ) . ')';
		}

		$sql = "INSERT INTO `{$table}` ({$col_names}) VALUES " . implode( ', ', $value_placeholders );

		if ( ! empty( $update_cols ) ) {
			$updates = array();
			foreach ( $update_cols as $uc ) {
				$updates[] = "`{$uc}` = VALUES(`{$uc}`)";
			}
			$sql .= ' ON DUPLICATE KEY UPDATE ' . implode( ', ', $updates );
		}

		if ( ! empty( $bind_values ) ) {
			$prepared = $this->wpdb->prepare( $sql, $bind_values );
		} else {
			$prepared = $sql;
		}

		$result = $this->wpdb->query( $prepared );
		return false !== $result ? (int) $result : 0;
	}

	/**
	 * {@inheritdoc}
	 */
	public function transaction( callable $callback ): mixed {
		$this->wpdb->query( 'START TRANSACTION' );
		try {
			$result = $callback( $this );
			$this->wpdb->query( 'COMMIT' );
			return $result;
		} catch ( \Throwable $e ) {
			$this->wpdb->query( 'ROLLBACK' );
			throw $e;
		}
	}
}
