<?php
/**
 * Standalone PDO Database Adapter.
 *
 * Implements DatabaseInterface using pure PHP PDO (MySQL 8 / MariaDB).
 * Enables AKE to run outside WordPress in headless APIs, CLI daemons, or microservices.
 *
 * @package           AKE
 * @subpackage        AKE\Adapters
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Adapters;

use AKE\Contracts\DatabaseInterface;
use PDO;
use PDOException;

/**
 * Class PdoDatabaseAdapter
 */
class PdoDatabaseAdapter implements DatabaseInterface {

	/**
	 * Active PDO connection.
	 *
	 * @var PDO
	 */
	private PDO $pdo;

	/**
	 * Table prefix (e.g. 'wp_ake_' or 'ake_').
	 *
	 * @var string
	 */
	private string $prefix;

	/**
	 * Constructor.
	 *
	 * @param PDO    $pdo    Connected PDO instance.
	 * @param string $prefix Database table prefix. Default 'ake_'.
	 */
	public function __construct( PDO $pdo, string $prefix = 'ake_' ) {
		$this->pdo    = $pdo;
		$this->prefix = $prefix;

		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->pdo->setAttribute( PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC );
	}

	/**
	 * Factory to create PDO instance from DSN.
	 *
	 * @param string $dsn      PDO DSN (e.g., 'mysql:host=127.0.0.1;dbname=antarman;charset=utf8mb4').
	 * @param string $user     DB username.
	 * @param string $password DB password.
	 * @param string $prefix   Table prefix. Default 'ake_'.
	 * @return self
	 */
	public static function from_dsn( string $dsn, string $user, string $password, string $prefix = 'ake_' ): self {
		$pdo = new PDO( $dsn, $user, $password, array(
			PDO::ATTR_PERSISTENT => false,
			PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
		) );
		return new self( $pdo, $prefix );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_table( string $table_key ): string {
		return $this->prefix . $table_key;
	}

	/**
	 * {@inheritdoc}
	 */
	public function table_exists( string $full_table_name ): bool {
		$stmt = $this->pdo->prepare( 'SHOW TABLES LIKE ?' );
		$stmt->execute( array( $full_table_name ) );
		return false !== $stmt->fetchColumn();
	}

	/**
	 * {@inheritdoc}
	 */
	public function prepare( string $query, ...$args ): string {
		// When called via prepare in standalone, replace sprintf placeholders safely
		if ( empty( $args ) ) {
			return $query;
		}

		// Convert %s, %d, %f to quoted PDO equivalents if needed
		$escaped_args = array_map( function( $arg ) {
			if ( null === $arg ) {
				return 'NULL';
			}
			if ( is_int( $arg ) || is_float( $arg ) ) {
				return $arg;
			}
			return $this->pdo->quote( (string) $arg );
		}, $args );

		$query = str_replace( array( '%s', '%d', '%f' ), '%s', $query );
		return vsprintf( $query, $escaped_args );
	}

	/**
	 * {@inheritdoc}
	 */
	public function query( string $query ): int|bool {
		return $this->pdo->exec( $query );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_row( string $query ): array|object|null {
		$stmt = $this->pdo->query( $query );
		$row  = $stmt ? $stmt->fetch() : null;
		return false !== $row ? $row : null;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_results( string $query ): array {
		$stmt = $this->pdo->query( $query );
		return $stmt ? $stmt->fetchAll() : array();
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_var( string $query ): string|int|float|null {
		$stmt = $this->pdo->query( $query );
		$val  = $stmt ? $stmt->fetchColumn() : null;
		return false !== $val ? $val : null;
	}

	/**
	 * {@inheritdoc}
	 */
	public function insert( string $table, array $data ): int|false {
		$columns = array_keys( $data );
		$col_names = implode( ', ', array_map( static fn( $c ) => "`{$c}`", $columns ) );
		$placeholders = implode( ', ', array_fill( 0, count( $columns ), '?' ) );

		$sql  = "INSERT INTO `{$table}` ({$col_names}) VALUES ({$placeholders})";
		$stmt = $this->pdo->prepare( $sql );
		$stmt->execute( array_values( $data ) );

		return (int) $this->pdo->lastInsertId();
	}

	/**
	 * {@inheritdoc}
	 */
	public function update( string $table, array $data, array $where ): int|false {
		$sets = array();
		$vals = array();

		foreach ( $data as $col => $val ) {
			$sets[] = "`{$col}` = ?";
			$vals[] = $val;
		}

		$wheres = array();
		foreach ( $where as $col => $val ) {
			$wheres[] = "`{$col}` = ?";
			$vals[]   = $val;
		}

		$sql  = "UPDATE `{$table}` SET " . implode( ', ', $sets ) . ' WHERE ' . implode( ' AND ', $wheres );
		$stmt = $this->pdo->prepare( $sql );
		$stmt->execute( $vals );

		return $stmt->rowCount();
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

		$row_placeholder = '(' . implode( ', ', array_fill( 0, count( $columns ), '?' ) ) . ')';
		$all_placeholders = implode( ', ', array_fill( 0, count( $rows ), $row_placeholder ) );

		$sql = "INSERT INTO `{$table}` ({$col_names}) VALUES {$all_placeholders}";

		if ( ! empty( $update_cols ) ) {
			$updates = array();
			foreach ( $update_cols as $uc ) {
				$updates[] = "`{$uc}` = VALUES(`{$uc}`)";
			}
			$sql .= ' ON DUPLICATE KEY UPDATE ' . implode( ', ', $updates );
		}

		$bind_values = array();
		foreach ( $rows as $row ) {
			foreach ( $columns as $col ) {
				$bind_values[] = $row[ $col ] ?? null;
			}
		}

		$stmt = $this->pdo->prepare( $sql );
		$stmt->execute( $bind_values );

		return $stmt->rowCount();
	}

	/**
	 * {@inheritdoc}
	 */
	public function transaction( callable $callback ): mixed {
		$this->pdo->beginTransaction();
		try {
			$result = $callback( $this );
			$this->pdo->commit();
			return $result;
		} catch ( \Throwable $e ) {
			if ( $this->pdo->inTransaction() ) {
				$this->pdo->rollBack();
			}
			throw $e;
		}
	}
}
