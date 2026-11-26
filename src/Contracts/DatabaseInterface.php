<?php
/**
 * Database Port Interface.
 *
 * Provides a framework-agnostic database abstraction allowing AKE to run on
 * WordPress ($wpdb), standalone PDO (MySQL 8), or framework adapters.
 *
 * @package           AKE
 * @subpackage        AKE\Contracts
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Contracts;

/**
 * Interface DatabaseInterface
 */
interface DatabaseInterface {

	/**
	 * Get the fully qualified prefixed table name.
	 *
	 * @param string $table_key Short table name (e.g., 'place', 'country').
	 * @return string
	 */
	public function get_table( string $table_key ): string;

	/**
	 * Check if a table exists in the database.
	 *
	 * @param string $full_table_name Prefixed table name.
	 * @return bool
	 */
	public function table_exists( string $full_table_name ): bool;

	/**
	 * Prepare a SQL query with parameter binding.
	 *
	 * @param string $query Query string with placeholders (%s, %d, %f).
	 * @param mixed  ...$args Values to bind.
	 * @return string Prepared SQL string.
	 */
	public function prepare( string $query, ...$args ): string;

	/**
	 * Execute an arbitrary raw or prepared SQL query.
	 *
	 * @param string $query Prepared SQL string.
	 * @return int|bool Number of affected rows or false on failure.
	 */
	public function query( string $query ): int|bool;

	/**
	 * Fetch a single row as an associative array or object.
	 *
	 * @param string $query Prepared SQL query.
	 * @return array<string, mixed>|object|null
	 */
	public function get_row( string $query ): array|object|null;

	/**
	 * Fetch all result rows.
	 *
	 * @param string $query Prepared SQL query.
	 * @return array<int, mixed>
	 */
	public function get_results( string $query ): array;

	/**
	 * Fetch a single scalar variable from the first row and column.
	 *
	 * @param string $query Prepared SQL query.
	 * @return string|int|float|null
	 */
	public function get_var( string $query ): string|int|float|null;

	/**
	 * Insert a single row.
	 *
	 * @param string               $table Prefixed table name.
	 * @param array<string, mixed> $data  Column to value map.
	 * @return int|false Inserted ID or false on failure.
	 */
	public function insert( string $table, array $data ): int|false;

	/**
	 * Update rows matching where criteria.
	 *
	 * @param string               $table Prefixed table name.
	 * @param array<string, mixed> $data  Columns to update.
	 * @param array<string, mixed> $where Criteria matching columns.
	 * @return int|false Affected rows or false.
	 */
	public function update( string $table, array $data, array $where ): int|false;

	/**
	 * Batch insert or upsert multiple rows in a single atomic SQL statement.
	 *
	 * @param string                      $table        Prefixed table name.
	 * @param array<int, array<string, mixed>> $rows    Array of associative row arrays (must have uniform keys).
	 * @param array<int, string>          $update_cols  Columns to update on duplicate key conflict (empty for plain INSERT).
	 * @return int Number of affected/inserted rows.
	 */
	public function batch_upsert( string $table, array $rows, array $update_cols = array() ): int;

	/**
	 * Execute a callable within a database transaction.
	 *
	 * @param callable $callback Transaction callback taking (DatabaseInterface $db).
	 * @return mixed
	 * @throws \Throwable If callback throws, transaction rolls back.
	 */
	public function transaction( callable $callback ): mixed;
}
