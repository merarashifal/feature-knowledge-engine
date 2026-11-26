<?php
/**
 * GeoJSON FeatureCollection Streaming Exporter.
 *
 * Streams spatial places and entities as RFC 7946 compliant GeoJSON FeatureCollection
 * for Leaflet, Mapbox, Google Maps, GIS tools, and mobile apps.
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
 * Class GeoJsonExporter
 */
class GeoJsonExporter implements ExporterInterface {

	/**
	 * Total features written.
	 *
	 * @var int
	 */
	private int $feature_count = 0;

	/**
	 * {@inheritdoc}
	 */
	public function get_format(): string {
		return 'geojson';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_label(): string {
		return 'GeoJSON FeatureCollection (for Web Maps & GIS)';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_mime_type(): string {
		return 'application/geo+json';
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_extension(): string {
		return 'geojson';
	}

	/**
	 * {@inheritdoc}
	 */
	public function start( $handle, array $options = array() ): void {
		$this->feature_count = 0;
		$header = "{\n  \"type\": \"FeatureCollection\",\n  \"generator\": \"Antarman Knowledge Engine\",\n  \"timestamp\": \"" . gmdate( 'Y-m-d\TH:i:s\Z' ) . "\",\n  \"features\": [\n";
		fwrite( $handle, $header );
	}

	/**
	 * {@inheritdoc}
	 */
	public function write_chunk( $handle, array $records, bool $is_first, bool $is_last ): int {
		$bytes = 0;

		foreach ( $records as $row ) {
			$lat = isset( $row['latitude'] ) ? (float) $row['latitude'] : null;
			$lng = isset( $row['longitude'] ) ? (float) $row['longitude'] : null;

			// Skip if no valid coordinates
			if ( null === $lat || null === $lng ) {
				continue;
			}

			$prefix = $this->feature_count > 0 ? ",\n" : "";

			// Build properties (exclude lat/lng to prevent duplication)
			$properties = $row;
			unset( $properties['latitude'], $properties['longitude'] );

			$feature = array(
				'type'       => 'Feature',
				'geometry'   => array(
					'type'        => 'Point',
					'coordinates' => array( $lng, $lat ), // GeoJSON order is [longitude, latitude]
				),
				'properties' => $properties,
			);

			$line  = $prefix . '    ' . wp_json_encode( $feature, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			$bytes += (int) fwrite( $handle, $line );
			$this->feature_count++;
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
