<?php
/**
 * Export Driver Interface.
 *
 * Defines the contract for streaming format exporters (GeoJSON, JSON, CSV, SQL).
 *
 * @package           AKE
 * @subpackage        AKE\Export
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Export;

/**
 * Interface ExporterInterface
 */
interface ExporterInterface {

	/**
	 * Unique format driver key (e.g. 'geojson', 'json', 'csv', 'sql').
	 *
	 * @return string
	 */
	public function get_format(): string;

	/**
	 * Human-readable format label.
	 *
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * MIME content type.
	 *
	 * @return string
	 */
	public function get_mime_type(): string;

	/**
	 * Standard file extension (without dot).
	 *
	 * @return string
	 */
	public function get_extension(): string;

	/**
	 * Write file header or opening container tokens.
	 *
	 * @param resource             $handle  Open write handle.
	 * @param array<string, mixed> $options Driver options.
	 * @return void
	 */
	public function start( $handle, array $options = array() ): void;

	/**
	 * Write a chunk of records to the stream.
	 *
	 * @param resource          $handle   Open write handle.
	 * @param array<int, array> $records  Batch records.
	 * @param bool              $is_first Whether this is the first batch.
	 * @param bool              $is_last  Whether this is the final batch.
	 * @return int Bytes written.
	 */
	public function write_chunk( $handle, array $records, bool $is_first, bool $is_last ): int;

	/**
	 * Write file footer or closing container tokens.
	 *
	 * @param resource $handle Open write handle.
	 * @return void
	 */
	public function finish( $handle ): void;
}
