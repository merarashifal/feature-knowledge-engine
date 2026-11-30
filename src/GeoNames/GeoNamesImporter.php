<?php
/**
 * GeoNames High-Performance Ingestion Engine.
 *
 * Implements memory-efficient, chunked batch upserts for:
 * 1. Countries (countryInfo.txt -> ake_country)
 * 2. States / Admin1 (admin1CodesASCII.txt -> ake_state)
 * 3. Districts / Admin2 (admin2Codes.txt -> ake_district)
 * 4. Places (IN.zip / {ISO}.zip -> ake_place)
 * 5. Universal Knowledge Graph Projections (auto-populates ake_entity)
 * 6. Multilingual Vernacular Aliases (alternateNames.zip -> ake_place_alias)
 *
 * @package           AKE
 * @subpackage        AKE\GeoNames
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\GeoNames;

use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;
use AKE\Utils;
use RuntimeException;

/**
 * Class GeoNamesImporter
 */
class GeoNamesImporter {

	/**
	 * Database controller.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Logger instance.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * In-memory ID cache for fast relational linking during ingestion.
	 *
	 * @var array<string, int>
	 */
	private array $country_cache = array();

	/**
	 * In-memory cache for state IDs: "ISO2.ADMIN1_CODE" => state_id.
	 *
	 * @var array<string, int>
	 */
	private array $state_cache = array();

	/**
	 * In-memory cache for district IDs: "ISO2.ADMIN1_CODE.ADMIN2_CODE" => district_id.
	 *
	 * @var array<string, int>
	 */
	private array $district_cache = array();

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface $db     Database adapter.
	 * @param LoggerInterface   $logger Logger instance.
	 */
	public function __construct( DatabaseInterface $db, LoggerInterface $logger ) {
		$this->db     = $db;
		$this->logger = $logger;
	}

	/**
	 * Pre-warm the cache from existing database records.
	 *
	 * @return void
	 */
	public function warm_cache(): void {
		$t_country = $this->db->get_table( 'country' );
		if ( $this->db->table_exists( $t_country ) ) {
			$countries = $this->db->get_results( "SELECT id, iso2 FROM {$t_country}" );
			foreach ( $countries as $c ) {
				$this->country_cache[ strtoupper( $c['iso2'] ) ] = (int) $c['id'];
			}
		}

		$t_state = $this->db->get_table( 'state' );
		if ( $this->db->table_exists( $t_state ) ) {
			$states = $this->db->get_results( "SELECT s.id, s.code, c.iso2 FROM {$t_state} s JOIN {$t_country} c ON s.country_id = c.id" );
			foreach ( $states as $s ) {
				$key = strtoupper( $s['iso2'] ) . '.' . $s['code'];
				$this->state_cache[ $key ] = (int) $s['id'];
			}
		}
	}

	/**
	 * 1. Import Countries from countryInfo.txt.
	 *
	 * @param string        $file_path         Local path to countryInfo.txt.
	 * @param callable|null $progress_callback Callback (int $processed, int $total).
	 * @return array{processed: int, errors: int}
	 */
	public function import_countries( string $file_path, ?callable $progress_callback = null ): array {
		$this->logger->info( "Starting Countries import from: {$file_path}" );

		$t_country = $this->db->get_table( 'country' );
		$processed = 0;
		$errors    = 0;
		$rows      = array();

		foreach ( TsvStreamParser::stream_rows( $file_path ) as $row ) {
			if ( count( $row ) < 15 ) {
				continue;
			}

			$iso2 = strtoupper( trim( $row[0] ) );
			$iso3 = strtoupper( trim( $row[1] ) );
			$name = trim( $row[4] );

			if ( empty( $iso2 ) || empty( $name ) ) {
				continue;
			}

			$metadata = array(
				'continent'   => $row[8] ?? '',
				'area_sq_km'  => $row[6] ?? '',
				'population'  => $row[7] ?? '',
				'languages'   => $row[15] ?? '',
				'geoname_id'  => $row[16] ?? '',
			);

			$rows[] = array(
				'uuid'          => Utils::generate_uuid4(),
				'iso2'          => $iso2,
				'iso3'          => $iso3,
				'name'          => $name,
				'official_name' => $name,
				'capital'       => $row[5] ?? null,
				'currency'      => $row[10] ?? null,
				'phone_code'    => $row[12] ?? null,
				'metadata'      => wp_json_encode( $metadata ),
			);

			$processed++;
		}

		if ( ! empty( $rows ) ) {
			$this->db->batch_upsert( $t_country, $rows, array( 'iso3', 'name', 'capital', 'currency', 'phone_code', 'metadata' ) );
		}

		// Re-warm country cache
		$this->warm_cache();

		$this->logger->info( "Completed Countries import: {$processed} processed." );

		return array( 'processed' => $processed, 'errors' => $errors );
	}

	/**
	 * 2. Import States/Provinces from admin1CodesASCII.txt.
	 *
	 * Format: "IN.16	Maharashtra	Maharashtra	1264418"
	 *
	 * @param string        $file_path         Local path to admin1CodesASCII.txt.
	 * @param string|null   $country_filter    Optional ISO2 filter (e.g. 'IN').
	 * @param callable|null $progress_callback Callback.
	 * @return array{processed: int, errors: int}
	 */
	public function import_states( string $file_path, ?string $country_filter = null, ?callable $progress_callback = null ): array {
		$this->warm_cache();
		$t_state = $this->db->get_table( 'state' );

		$processed = 0;
		$rows      = array();

		foreach ( TsvStreamParser::stream_rows( $file_path ) as $row ) {
			if ( count( $row ) < 2 ) {
				continue;
			}

			$code_parts = explode( '.', trim( $row[0] ) );
			if ( count( $code_parts ) < 2 ) {
				continue;
			}

			$country_iso = strtoupper( $code_parts[0] );
			$state_code  = $code_parts[1];

			if ( null !== $country_filter && $country_iso !== strtoupper( $country_filter ) ) {
				continue;
			}

			$country_id = $this->country_cache[ $country_iso ] ?? null;
			if ( ! $country_id ) {
				continue;
			}

			$state_name = trim( $row[1] );
			$geoname_id = isset( $row[3] ) ? (int) $row[3] : null;

			$metadata = array(
				'geoname_id' => $geoname_id,
				'asciiname'  => $row[2] ?? $state_name,
			);

			$rows[] = array(
				'uuid'       => Utils::generate_uuid4(),
				'country_id' => $country_id,
				'name'       => $state_name,
				'code'       => $state_code,
				'type'       => 'state',
				'metadata'   => wp_json_encode( $metadata ),
			);

			$processed++;

			if ( count( $rows ) >= 500 ) {
				$this->db->batch_upsert( $t_state, $rows, array( 'name', 'type', 'metadata' ) );
				$rows = array();
			}
		}

		if ( ! empty( $rows ) ) {
			$this->db->batch_upsert( $t_state, $rows, array( 'name', 'type', 'metadata' ) );
		}

		$this->warm_cache();
		$this->logger->info( "Completed States/Admin1 import: {$processed} processed." );

		return array( 'processed' => $processed, 'errors' => 0 );
	}

	/**
	 * 3. Import Districts from admin2Codes.txt.
	 *
	 * Format: "IN.16.519	Pune	Pune	1259229"
	 *
	 * @param string        $file_path         Local path to admin2Codes.txt.
	 * @param string|null   $country_filter    Optional ISO2 filter (e.g. 'IN').
	 * @param callable|null $progress_callback Callback.
	 * @return array{processed: int, errors: int}
	 */
	public function import_districts( string $file_path, ?string $country_filter = null, ?callable $progress_callback = null ): array {
		$this->warm_cache();
		$t_district = $this->db->get_table( 'district' );

		$processed = 0;
		$rows      = array();

		foreach ( TsvStreamParser::stream_rows( $file_path ) as $row ) {
			if ( count( $row ) < 2 ) {
				continue;
			}

			$code_parts = explode( '.', trim( $row[0] ) );
			if ( count( $code_parts ) < 3 ) {
				continue;
			}

			$country_iso = strtoupper( $code_parts[0] );
			$state_code  = $code_parts[1];
			$dist_code   = $code_parts[2];

			if ( null !== $country_filter && $country_iso !== strtoupper( $country_filter ) ) {
				continue;
			}

			$country_id = $this->country_cache[ $country_iso ] ?? null;
			$state_key  = "{$country_iso}.{$state_code}";
			$state_id   = $this->state_cache[ $state_key ] ?? null;

			if ( ! $country_id || ! $state_id ) {
				continue;
			}

			$district_name = trim( $row[1] );
			$geoname_id    = isset( $row[3] ) ? (int) $row[3] : null;

			$metadata = array(
				'district_code' => $dist_code,
				'geoname_id'    => $geoname_id,
				'asciiname'     => $row[2] ?? $district_name,
			);

			$rows[] = array(
				'uuid'         => Utils::generate_uuid4(),
				'state_id'     => $state_id,
				'country_id'   => $country_id,
				'name'         => $district_name,
				'headquarters' => $district_name,
				'metadata'     => wp_json_encode( $metadata ),
			);

			$processed++;

			if ( count( $rows ) >= 500 ) {
				$this->db->batch_upsert( $t_district, $rows, array( 'name', 'headquarters', 'metadata' ) );
				$rows = array();
			}
		}

		if ( ! empty( $rows ) ) {
			$this->db->batch_upsert( $t_district, $rows, array( 'name', 'headquarters', 'metadata' ) );
		}

		$this->logger->info( "Completed Districts/Admin2 import: {$processed} processed." );

		return array( 'processed' => $processed, 'errors' => 0 );
	}

	/**
	 * 4. Stream and Import Master Places ({ISO}.zip or {ISO}.txt).
	 *
	 * Performs:
	 * - Geospatial hierarchy mapping (Country -> State -> District)
	 * - Memory-safe chunked batch insertion into ake_place
	 * - Automatic projection of spiritual, cultural, and astronomical features into ake_entity
	 *
	 * @param string        $file_path         Local path to zip or txt file.
	 * @param callable|null $progress_callback Callback (int $chunk_num, int $processed_total).
	 * @param int           $chunk_size        Batch chunk size. Default 1000.
	 * @return array{processed_places: int, projected_entities: int}
	 */
	public function import_places( string $file_path, ?callable $progress_callback = null, int $chunk_size = 1000 ): array {
		$this->warm_cache();

		$t_place  = $this->db->get_table( 'place' );
		$t_entity = $this->db->get_table( 'entity' );

		$total_places   = 0;
		$total_entities = 0;
		$chunk_count    = 0;

		foreach ( TsvStreamParser::stream_chunks( $file_path, $chunk_size ) as $chunk ) {
			$chunk_count++;
			$place_rows  = array();
			$entity_rows = array();

			foreach ( $chunk as $row ) {
				if ( count( $row ) < 18 ) {
					continue;
				}

				$geoname_id    = (int) $row[0];
				$name          = trim( $row[1] );
				$asciiname     = trim( $row[2] );
				$lat           = (float) $row[4];
				$lng           = (float) $row[5];
				$feature_class = trim( $row[6] );
				$feature_code  = trim( $row[7] );
				$country_iso   = strtoupper( trim( $row[8] ) );
				$admin1_code   = trim( $row[10] );
				$population    = ! empty( $row[14] ) ? (int) $row[14] : null;
				$elevation     = ! empty( $row[15] ) ? (int) $row[15] : null;
				$timezone      = ! empty( $row[17] ) ? trim( $row[17] ) : 'Asia/Kolkata';

				$country_id = $this->country_cache[ $country_iso ] ?? null;
				$state_key  = "{$country_iso}.{$admin1_code}";
				$state_id   = $this->state_cache[ $state_key ] ?? null;

				if ( ! $country_id ) {
					continue;
				}

				// Mandatory Global Filter: Discard commercial noise (shops, private offices, hotels)
				if ( FeatureCodeMapper::is_blacklisted( $feature_class, $feature_code ) ) {
					continue;
				}

				$place_type = FeatureCodeMapper::resolve_place_type( $feature_class, $feature_code );
				$place_uuid = Utils::generate_uuid4();

				$metadata = array(
					'feature_class' => $feature_class,
					'feature_code'  => $feature_code,
					'dem'           => $row[16] ?? '',
				);

				$place_rows[] = array(
					'uuid'         => $place_uuid,
					'country_id'   => $country_id,
					'state_id'     => $state_id,
					'district_id'  => null,
					'name'         => $name,
					'asciiname'    => $asciiname,
					'place_type'   => $place_type,
					'latitude'     => $lat,
					'longitude'    => $lng,
					'elevation'    => $elevation,
					'timezone'     => $timezone,
					'population'   => $population,
					'geoname_id'   => $geoname_id,
					'metadata'     => wp_json_encode( $metadata ),
				);

				// Check for Knowledge Graph auto-projection (Temples, Rivers, Ghats, Sacred Peaks, Observatories)
				$entity_type = FeatureCodeMapper::resolve_entity_type( $feature_class, $feature_code );
				if ( null !== $entity_type ) {
					$slug = sanitize_title( $name . '-' . $geoname_id );
					$entity_rows[] = array(
						'uuid'          => Utils::generate_uuid4(),
						'entity_type'   => $entity_type,
						'name'          => $name,
						'slug'          => $slug,
						'place_id'      => null, // Can be cross-referenced post-insert via geoname_id
						'description'   => "Auto-projected {$entity_type} from GeoNames #{$geoname_id} ({$name})",
						'metadata'      => wp_json_encode( array(
							'source'        => 'geonames',
							'geoname_id'    => $geoname_id,
							'feature_code'  => $feature_code,
							'coordinates'   => array( 'lat' => $lat, 'lng' => $lng ),
						) ),
						'ai_attributes' => null,
						'status'        => 'published',
					);
				}
			}

			// Batch insert places
			if ( ! empty( $place_rows ) ) {
				$this->db->batch_upsert(
					$t_place,
					$place_rows,
					array( 'name', 'asciiname', 'place_type', 'latitude', 'longitude', 'elevation', 'timezone', 'population', 'metadata' )
				);
				$total_places += count( $place_rows );
			}

			// Batch insert projected entities
			if ( ! empty( $entity_rows ) ) {
				$this->db->batch_upsert(
					$t_entity,
					$entity_rows,
					array( 'name', 'description', 'metadata', 'status' )
				);
				$total_entities += count( $entity_rows );
			}

			if ( null !== $progress_callback ) {
				$progress_callback( $chunk_count, $total_places, $total_entities );
			}
		}

		$this->logger->info(
			"Completed Places Ingestion: {$total_places} places imported, {$total_entities} entities projected into Knowledge Graph."
		);

		return array(
			'processed_places'   => $total_places,
			'projected_entities' => $total_entities,
		);
	}

	/**
	 * 5. Import Vernacular Multilingual Alternate Names (alternateNames.zip).
	 *
	 * Filters for Indic/target languages (e.g., 'hi', 'sa', 'ta', 'te', 'bn', 'mr', 'gu', 'kn', 'ml', 'en').
	 *
	 * @param string               $file_path         Local path to alternateNames.zip or .txt.
	 * @param array<int, string>   $lang_filter       Allowed ISO language codes.
	 * @param callable|null        $progress_callback Progress callback.
	 * @param int                  $chunk_size        Batch chunk size. Default 1000.
	 * @return int Total aliases inserted.
	 */
	public function import_alternate_names(
		string $file_path,
		array $lang_filter = array( 'hi', 'sa', 'ta', 'te', 'bn', 'mr', 'gu', 'kn', 'ml', 'pa', 'or', 'ur', 'en' ),
		?callable $progress_callback = null,
		int $chunk_size = 1000
	): int {
		$t_alias = $this->db->get_table( 'place_alias' );
		$t_place = $this->db->get_table( 'place' );

		$total_aliases = 0;
		$chunk_count   = 0;
		$lang_lookup   = array_flip( array_map( 'strtolower', $lang_filter ) );

		// Load geoname_id => place_id map for places in DB
		$place_map = array();
		$places    = $this->db->get_results( "SELECT id, geoname_id FROM {$t_place} WHERE geoname_id IS NOT NULL" );
		foreach ( $places as $p ) {
			$place_map[ (int) $p['geoname_id'] ] = (int) $p['id'];
		}

		if ( empty( $place_map ) ) {
			$this->logger->warning( 'No existing places found to link alternate names. Run import_places first.' );
			return 0;
		}

		foreach ( TsvStreamParser::stream_chunks( $file_path, $chunk_size ) as $chunk ) {
			$chunk_count++;
			$rows = array();

			foreach ( $chunk as $line ) {
				if ( count( $line ) < 4 ) {
					continue;
				}

				$geoname_id = (int) $line[1];
				$lang_code  = strtolower( trim( $line[2] ) );
				$alias      = trim( $line[3] );

				// Only process if place exists in our DB and language matches filter
				if ( ! isset( $place_map[ $geoname_id ] ) || ! isset( $lang_lookup[ $lang_code ] ) || empty( $alias ) ) {
					continue;
				}

				$place_id     = $place_map[ $geoname_id ];
				$is_preferred = isset( $line[4] ) && '1' === trim( $line[4] ) ? 1 : 0;
				$is_historic  = isset( $line[7] ) && '1' === trim( $line[7] ) ? 1 : 0;

				$rows[] = array(
					'place_id'      => $place_id,
					'language_code' => $lang_code,
					'alias'         => $alias,
					'is_preferred'  => $is_preferred,
					'is_historic'   => $is_historic,
					'created_at'    => gmdate( 'Y-m-d H:i:s' ),
				);
			}

			if ( ! empty( $rows ) ) {
				$this->db->batch_upsert( $t_alias, $rows, array( 'is_preferred', 'is_historic' ) );
				$total_aliases += count( $rows );
			}

			if ( null !== $progress_callback ) {
				$progress_callback( $chunk_count, $total_aliases );
			}
		}

		$this->logger->info( "Completed Alternate Names Ingestion: {$total_aliases} vernacular aliases imported." );

		return $total_aliases;
	}
}
