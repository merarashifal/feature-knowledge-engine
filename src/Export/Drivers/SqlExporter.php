<?php
/**
 * Raw MySQL Data Dump Streaming Exporter.
 *
 * Generates ready-to-run MySQL INSERT statements optimized for high-speed bulk database restores.
 *
 * @package           AKE
 * @subpackage        AKE\Export\Drivers
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Export\Drivers;

use AKE\Export\ExporterInterface;

/**
 * Class SqlExporter
 */
class SqlExporter implements ExporterInterface {

	/**
	 * Target table name for INSERT.
	 *
	 * @var string
	 */
	private string $table_name = 'ake_export';

	/**
	 * {@inheritdoc}
	 */
	public function get_format(): string {
		return 'sql';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return 'Raw MySQL Data Dump (Bulk INSERT Statements)';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_mime_type(): string {
		return 'application/sql';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_extension(): string {
		return 'sql';
	}

	/**
	 * {@inheritdoc}
	 */
	public function start( $handle, array $options = array() ): void {
		$this->table_name = ! empty( $options['table_name'] ) ? sanitize_key( $options['table_name'] ) : 'ake_export';

		$header = "-- Antarman Knowledge Engine MySQL Data Dump\n"
			. "-- Version: " . AKE_VERSION . "\n"
			. "-- Generated: " . gmdate( 'Y-m-d H:i:s' ) . " UTC\n\n"
			. "SET NAMES utf8mb4;\n"
			. "SET FOREIGN_KEY_CHECKS = 0;\n"
			. "SET UNIQUE_CHECKS = 0;\n"
			. "START TRANSACTION;\n\n";

		fwrite( $handle, $header );
	}

	/**
	 * {@inheritdoc}
	 */
	public function write_chunk( $handle, array $records, bool $is_first, bool $is_last ): int {
		if ( empty( $records ) ) {
			return 0;
		}

		$bytes     = 0;
		$first_row = reset( $records );
		$columns   = array_keys( $first_row );
		$col_list  = implode( ', ', array_map( static fn( $c ) => "`{$c}`", $columns ) );

		$values_list = array();
		foreach ( $records as $row ) {
			$escaped_row = array();
			foreach ( $columns as $col ) {
				$val = $row[ $col ] ?? null;
				if ( null === $val ) {
					$escaped_row[] = 'NULL';
				} elseif ( is_int( $val ) || is_float( $val ) ) {
					$escaped_row[] = $val;
				} else {
					$escaped_row[] = "'" . addslashes( (string) $val ) . "'";
				}
			}
			$values_list[] = '(' . implode( ', ', $escaped_row ) . ')';
		}

		$sql = "INSERT INTO `{$this->table_name}` ({$col_list}) VALUES\n  "
			. implode( ",\n  ", $values_list ) . ";\n\n";

		$bytes += (int) fwrite( $handle, $sql );
		return $bytes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish( $handle ): void {
		$footer = "COMMIT;\n"
			. "SET UNIQUE_CHECKS = 1;\n"
			. "SET FOREIGN_KEY_CHECKS = 1;\n"
			. "-- End of Dump\n";

		fwrite( $handle, $footer );
	}
}
