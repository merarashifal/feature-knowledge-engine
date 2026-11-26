<?php
/**
 * Structured JSON Knowledge Graph Streaming Exporter.
 *
 * Streams complete knowledge graph nodes and relational structures as clean,
 * formatted JSON array streams.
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
 * Class JsonGraphExporter
 */
class JsonGraphExporter implements ExporterInterface {

	/**
	 * Items written.
	 *
	 * @var int
	 */
	private int $item_count = 0;

	/**
	 * {@inheritdoc}
	 */
	public function get_format(): string {
		return 'json';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return 'Structured JSON Knowledge Graph Dump';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_mime_type(): string {
		return 'application/json';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_extension(): string {
		return 'json';
	}

	/**
	 * {@inheritdoc}
	 */
	public function start( $handle, array $options = array() ): void {
		$this->item_count = 0;
		$header = "{\n  \"generator\": \"Antarman Knowledge Engine\",\n  \"version\": \"" . AKE_VERSION . "\",\n  \"timestamp\": \"" . gmdate( 'Y-m-d\TH:i:s\Z' ) . "\",\n  \"data\": [\n";
		fwrite( $handle, $header );
	}

	/**
	 * {@inheritdoc}
	 */
	public function write_chunk( $handle, array $records, bool $is_first, bool $is_last ): int {
		$bytes = 0;

		foreach ( $records as $row ) {
			$prefix = $this->item_count > 0 ? ",\n" : "";

			// Decode nested metadata strings if present for pretty JSON output
			if ( isset( $row['metadata'] ) && is_string( $row['metadata'] ) ) {
				$decoded = json_decode( $row['metadata'], true );
				if ( null !== $decoded ) {
					$row['metadata'] = $decoded;
				}
			}

			if ( isset( $row['ai_attributes'] ) && is_string( $row['ai_attributes'] ) ) {
				$decoded = json_decode( $row['ai_attributes'], true );
				if ( null !== $decoded ) {
					$row['ai_attributes'] = $decoded;
				}
			}

			$line  = $prefix . '    ' . wp_json_encode( $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			$bytes += (int) fwrite( $handle, $line );
			$this->item_count++;
		}

		return $bytes;
	}

	/**
	 * {@inheritdoc}
	 */
	public function finish( $handle ): void {
		$footer = "\n  ]\n}\n";
		fwrite( $handle, $footer );
	}
}
