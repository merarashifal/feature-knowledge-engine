<?php
/**
 * Administrative Hierarchy & Astrological Location Lookup Manager.
 *
 * Provides country -> state -> district -> place relational tree resolution
 * and specialized location lookups tailored for MeraRashifal, ZodiacBee,
 * Panchang, and Horoscope engines.
 *
 * @package           AKE
 * @subpackage        AKE\Graph
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Graph;

use AKE\Contracts\DatabaseInterface;

/**
 * Class HierarchyManager
 */
class HierarchyManager {

	/**
	 * Database adapter.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface $db Database layer.
	 */
	public function __construct( DatabaseInterface $db ) {
		$this->db = $db;
	}

	/**
	 * Retrieve all countries.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_countries(): array {
		$t_country = $this->db->get_table( 'country' );
		if ( ! $this->db->table_exists( $t_country ) ) {
			return array();
		}

		$sql = "SELECT id, uuid, iso2, iso3, name, capital, currency, phone_code, latitude, longitude FROM `{$t_country}` ORDER BY name ASC";
		return $this->db->get_results( $sql ) ?: array();
	}

	/**
	 * Retrieve states for a specific country.
	 *
	 * @param string|int $country_id_or_iso Country ID or ISO2 code.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_states( string|int $country_id_or_iso ): array {
		$t_country = $this->db->get_table( 'country' );
		$t_state   = $this->db->get_table( 'state' );

		if ( ! $this->db->table_exists( $t_state ) ) {
			return array();
		}

		$country_id = 0;
		if ( is_numeric( $country_id_or_iso ) ) {
			$country_id = (int) $country_id_or_iso;
		} else {
			$iso = strtoupper( trim( (string) $country_id_or_iso ) );
			$row = $this->db->get_results( "SELECT id FROM `{$t_country}` WHERE iso2 = '" . addslashes( $iso ) . "' LIMIT 1" );
			if ( ! empty( $row ) ) {
				$country_id = (int) $row[0]['id'];
			}
		}

		if ( $country_id <= 0 ) {
			return array();
		}

		$sql = "SELECT id, uuid, code, name, type, latitude, longitude FROM `{$t_state}` WHERE country_id = {$country_id} ORDER BY name ASC";
		return $this->db->get_results( $sql ) ?: array();
	}

	/**
	 * Retrieve districts for a specific state.
	 *
	 * @param int $state_id State ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_districts( int $state_id ): array {
		$t_district = $this->db->get_table( 'district' );
		if ( ! $this->db->table_exists( $t_district ) ) {
			return array();
		}

		$sql = "SELECT id, uuid, code, name, latitude, longitude FROM `{$t_district}` WHERE state_id = {$state_id} ORDER BY name ASC";
		return $this->db->get_results( $sql ) ?: array();
	}

	/**
	 * Retrieve places in a district.
	 *
	 * @param int $district_id District ID.
	 * @param int $limit       Max rows.
	 * @param int $offset      Offset.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_places_in_district( int $district_id, int $limit = 50, int $offset = 0 ): array {
		$t_place = $this->db->get_table( 'place' );
		if ( ! $this->db->table_exists( $t_place ) ) {
			return array();
		}

		$sql = "SELECT id, uuid, name, ascii_name, place_type, latitude, longitude, timezone, elevation, population FROM `{$t_place}` WHERE district_id = {$district_id} ORDER BY name ASC LIMIT {$limit} OFFSET {$offset}";
		return $this->db->get_results( $sql ) ?: array();
	}

	/**
	 * Specialized Astrological Location Lookup for Horoscope & Panchang Calculations.
	 *
	 * Returns full spatial parameters required by Vedic astrology algorithms:
	 * - Exact Coordinates (Latitude, Longitude with high precision)
	 * - IANA Timezone (e.g. 'Asia/Kolkata')
	 * - Elevation above sea level (meters)
	 * - Local Solar Noon baseline offset
	 * - Administrative lineage (District, State, Country)
	 * - Vernacular native script names (Devanagari, Tamil, etc.)
	 *
	 * @param string      $query       City, town, or village name.
	 * @param string|null $country_iso Optional country ISO2 filter (default 'IN').
	 * @return array<string, mixed>|null
	 */
	public function lookup_horoscope_location( string $query, ?string $country_iso = 'IN' ): ?array {
		$clean_query = trim( $query );
		if ( empty( $clean_query ) ) {
			return null;
		}

		$t_place    = $this->db->get_table( 'place' );
		$t_alias    = $this->db->get_table( 'place_alias' );
		$t_country  = $this->db->get_table( 'country' );
		$t_state    = $this->db->get_table( 'state' );
		$t_district = $this->db->get_table( 'district' );

		if ( ! $this->db->table_exists( $t_place ) ) {
			return null;
		}

		$escaped = addslashes( $clean_query );

		// 1. Direct name match in ake_place
		$country_filter = '';
		if ( ! empty( $country_iso ) && $this->db->table_exists( $t_country ) ) {
			$c_row = $this->db->get_results( "SELECT id FROM `{$t_country}` WHERE iso2 = '" . addslashes( strtoupper( $country_iso ) ) . "' LIMIT 1" );
			if ( ! empty( $c_row ) ) {
				$country_filter = ' AND p.country_id = ' . (int) $c_row[0]['id'];
			}
		}

		$sql = "SELECT p.*, c.name as country_name, c.iso2 as country_iso, s.name as state_name, d.name as district_name
				FROM `{$t_place}` p
				LEFT JOIN `{$t_country}` c ON p.country_id = c.id
				LEFT JOIN `{$t_state}` s ON p.state_id = s.id
				LEFT JOIN `{$t_district}` d ON p.district_id = d.id
				WHERE (p.name = '{$escaped}' OR p.asciiname = '{$escaped}')
				{$country_filter}
				ORDER BY p.population DESC, p.id ASC
				LIMIT 1";

		$rows = $this->db->get_results( $sql );

		// 2. Fallback to alias match (vernacular Devanagari, Tamil, etc.)
		if ( empty( $rows ) && $this->db->table_exists( $t_alias ) ) {
			$alias_sql = "SELECT p.*, c.name as country_name, c.iso2 as country_iso, s.name as state_name, d.name as district_name
						  FROM `{$t_alias}` a
						  INNER JOIN `{$t_place}` p ON a.place_id = p.id
						  LEFT JOIN `{$t_country}` c ON p.country_id = c.id
						  LEFT JOIN `{$t_state}` s ON p.state_id = s.id
						  LEFT JOIN `{$t_district}` d ON p.district_id = d.id
						  WHERE a.alias = '{$escaped}'
						  {$country_filter}
						  ORDER BY p.population DESC, p.id ASC
						  LIMIT 1";
			$rows = $this->db->get_results( $alias_sql );
		}

		// 3. Fallback to prefix LIKE match
		if ( empty( $rows ) ) {
			$like_sql = "SELECT p.*, c.name as country_name, c.iso2 as country_iso, s.name as state_name, d.name as district_name
						 FROM `{$t_place}` p
						 LEFT JOIN `{$t_country}` c ON p.country_id = c.id
						 LEFT JOIN `{$t_state}` s ON p.state_id = s.id
						 LEFT JOIN `{$t_district}` d ON p.district_id = d.id
						 WHERE (p.name LIKE '{$escaped}%' OR p.asciiname LIKE '{$escaped}%')
						 {$country_filter}
						 ORDER BY p.population DESC, p.id ASC
						 LIMIT 1";
			$rows = $this->db->get_results( $like_sql );
		}

		if ( empty( $rows ) ) {
			return null;
		}

		$place = $rows[0];

		// Fetch vernacular aliases
		$aliases = array();
		if ( $this->db->table_exists( $t_alias ) ) {
			$alias_rows = $this->db->get_results(
				"SELECT alias, language_code FROM `{$t_alias}` WHERE place_id = " . (int) $place['id'] . ' ORDER BY is_preferred DESC, id ASC LIMIT 20'
			);
			if ( ! empty( $alias_rows ) ) {
				foreach ( $alias_rows as $ar ) {
					$lang = ! empty( $ar['language_code'] ) ? (string) $ar['language_code'] : 'und';
					if ( ! isset( $aliases[ $lang ] ) ) {
						$aliases[ $lang ] = array();
					}
					$aliases[ $lang ][] = $ar['alias'];
				}
			}
		}

		$lat = (float) $place['latitude'];
		$lng = (float) $place['longitude'];

		// Calculate Local Mean Time (LMT) offset in minutes from UTC (4 minutes per degree of longitude)
		$lmt_offset_minutes = round( $lng * 4.0, 2 );

		// Compute precise timezone numeric offset and formatted GMT offset
		$tz_identifier = (string) ( $place['timezone'] ?: 'Asia/Kolkata' );
		$tz_offset_seconds = 19800; // default IST (+05:30)
		$tz_offset_string  = '+05:30';
		try {
			$tz = new \DateTimeZone( $tz_identifier );
			$now = new \DateTime( 'now', $tz );
			$tz_offset_seconds = $tz->getOffset( $now );
			$hours = intdiv( $tz_offset_seconds, 3600 );
			$mins  = abs( intdiv( $tz_offset_seconds % 3600, 60 ) );
			$tz_offset_string = sprintf( '%+03d:%02d', $hours, $mins );
		} catch ( \Throwable $e ) {
			// fallback to standard
		}

		// Retrieve all connected Knowledge Graph entities for this place (temples, deities, saints, ghats, rivers)
		// Mandatory rule: Fetch both directly attached entities AND nearby landmark touchpoints within 30 KM radius
		$entities = array();
		$t_entity = $this->db->get_table( 'entity' );
		$t_place_tbl = $this->db->get_table( 'place' );
		if ( $this->db->table_exists( $t_entity ) ) {
			// Radial bounding box for 30 KM (approx 1 deg lat = 111km)
			$radius_km = 30.0;
			$lat_delta = $radius_km / 111.0;
			$lng_delta = $radius_km / ( 111.0 * max( cos( deg2rad( $lat ) ), 0.01 ) );
			$min_lat   = $lat - $lat_delta;
			$max_lat   = $lat + $lat_delta;
			$min_lng   = $lng - $lng_delta;
			$max_lng   = $lng + $lng_delta;

			$sql_entities = "SELECT e.id, e.uuid, e.entity_type, e.name, e.slug, e.description, e.metadata, e.ai_attributes,
			                        p.name as place_name, p.latitude, p.longitude,
			                        CASE 
			                            WHEN p.latitude IS NOT NULL AND p.longitude IS NOT NULL 
			                            THEN ROUND( 6371 * acos( LEAST(1.0, cos( radians({$lat}) ) * cos( radians( p.latitude ) ) * cos( radians( p.longitude ) - radians({$lng}) ) + sin( radians({$lat}) ) * sin( radians( p.latitude ) ) ) ), 2 )
			                            ELSE 0.00
			                        END AS distance_km
			                 FROM `{$t_entity}` e
			                 LEFT JOIN `{$t_place_tbl}` p ON e.place_id = p.id
			                 WHERE e.status = 'published'
			                   AND (
			                        e.place_id = " . (int) $place['id'] . "
			                        OR (
			                            p.latitude BETWEEN {$min_lat} AND {$max_lat}
			                            AND p.longitude BETWEEN {$min_lng} AND {$max_lng}
			                            AND ( 6371 * acos( LEAST(1.0, cos( radians({$lat}) ) * cos( radians( p.latitude ) ) * cos( radians( p.longitude ) - radians({$lng}) ) + sin( radians({$lat}) ) * sin( radians( p.latitude ) ) ) ) ) <= {$radius_km}
			                        )
			                   )
			                 ORDER BY distance_km ASC, e.id ASC
			                 LIMIT 100";

			$entity_rows = $this->db->get_results( $sql_entities );

			if ( ! empty( $entity_rows ) ) {
				foreach ( $entity_rows as $er ) {
					$type = (string) $er['entity_type'];
					if ( ! isset( $entities[ $type ] ) ) {
						$entities[ $type ] = array();
					}
					$meta = ! empty( $er['metadata'] ) ? json_decode( (string) $er['metadata'], true ) : null;
					$ai   = ! empty( $er['ai_attributes'] ) ? json_decode( (string) $er['ai_attributes'], true ) : null;

					$entities[ $type ][] = array(
						'id'            => (int) $er['id'],
						'uuid'          => (string) $er['uuid'],
						'name'          => (string) $er['name'],
						'slug'          => (string) $er['slug'],
						'distance_km'   => (float) ( $er['distance_km'] ?? 0.0 ),
						'description'   => (string) ( $er['description'] ?? '' ),
						'metadata'      => $meta,
						'ai_attributes' => $ai,
					);
				}
			}
		}

		return array(
			'id'                 => (int) $place['id'],
			'uuid'               => (string) $place['uuid'],
			'name'               => (string) $place['name'],
			'ascii_name'         => (string) $place['asciiname'],
			'place_type'         => (string) $place['place_type'],
			'coordinates'        => array(
				'latitude'  => $lat,
				'longitude' => $lng,
			),
			'timezone'           => array(
				'identifier'     => $tz_identifier,
				'offset_seconds' => $tz_offset_seconds,
				'offset_hours'   => round( $tz_offset_seconds / 3600.0, 2 ),
				'gmt_offset'     => $tz_offset_string,
			),
			'elevation_meters'   => null !== $place['elevation'] ? (int) $place['elevation'] : 0,
			'population'         => (int) $place['population'],
			'astrological_basis' => array(
				'longitude_deg'      => $lng,
				'latitude_deg'       => $lat,
				'standard_meridian'  => 82.5, // Indian Standard Time central meridian
				'lmt_offset_minutes' => $lmt_offset_minutes,
				'lmt_offset_string'  => sprintf( '%+03d:%02d:%02d', intdiv( (int) round( $lmt_offset_minutes * 60 ), 3600 ), abs( intdiv( (int) round( $lmt_offset_minutes * 60 ) % 3600, 60 ) ), abs( (int) round( $lmt_offset_minutes * 60 ) % 60 ) ),
			),
			'hierarchy'          => array(
				'country'  => (string) ( $place['country_name'] ?? 'India' ),
				'iso2'     => (string) ( $place['country_iso'] ?? 'IN' ),
				'state'    => (string) ( $place['state_name'] ?? '' ),
				'district' => (string) ( $place['district_name'] ?? '' ),
			),
			'vernacular_aliases' => $aliases,
			'knowledge_graph'    => $entities,
		);
	}
}

