<?php
/**
 * Tabular CSV Streaming Exporter.
 *
 * Streams flat tabular data with UTF-8 BOM support for regional vernacular scripts (Devanagari, Tamil, etc.).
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
 * Class CsvExporter
 */
class CsvExporter implements ExporterInterface {

	/**
	 * Header columns cached.
	 *
	 * @var array<int, string>
	 */
	private array $columns = array();

	/**
	 * {@inheritdoc}
	 */
	public function get_format(): string {
		return 'csv';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return 'Standard Tabular CSV / Spreadsheet';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_mime_type(): string {
		return 'text/csv; charset=UTF-8';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_extension(): string {
		return 'csv';
	}

	/**
	 * {@inheritdoc}
	 */
	public function start( $handle, array $options = array() ): void {
		$this->columns = array();
		// UTF-8 Byte Order Mark (BOM) to force Excel to render Hindi, Tamil, and Devanagari correctly
		fwrite( $handle, "\xEF\xBB\xBF" );
	}

	/**
	 * {@inheritdoc}
	 */
	public function write_chunk( $handle, array $records, bool $is_first, bool $is_last ): int {
		if ( empty( $records ) ) {
			return 0;
		}

		$bytes = 0;

		// Write CSV header if first chunk
		if ( $is_first || empty( $this->columns ) ) {
			$first_row     = reset( $records );
			$this->columns = array_keys( $first_row );
			fputcsv( $handle, $this->columns );
		}

		foreach ( $records as $row ) {
			$line_values = array();
			foreach ( $this->columns as $col ) {
				$val = $row[ $col ] ?? '';
				if ( is_array( $val ) || is_object( $val ) ) {
					$line_values[] = wp_json_encode( $val, JSON_UNESCAPED_UNICODE );
				} else {
					$line_values[] = (string) $val;
				}
			}

			fputcsv( $handle, $line_values );
		}

		return $bytes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish( $handle ): void {
		// No footer needed for CSV
	}
}
