<?php
/**
 * Geospatial regions and administrative hierarchy management.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Region
 *
 * Provides geospatial and administrative queries across countries, states, districts, and places.
 */
class Region {

	/**
	 * Database controller instance.
	 *
	 * @var DB
	 */
	private DB $db;

	/**
	 * Constructor.
	 *
	 * @param DB|null $db Database controller.
	 */
	public function __construct( ?DB $db = null ) {
		$this->db = $db ?? new DB();
	}

	/**
	 * Find country by ISO 2 or ISO 3 code.
	 *
	 * @param string $code ISO 2 or ISO 3 code.
	 * @return object|null Country row or null.
	 */
	public function get_country_by_iso( string $code ): ?object {
		global $wpdb;
		$table = $this->db->get_table( 'country' );
		$code  = strtoupper( sanitize_text_field( $code ) );

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT * FROM {$table} WHERE iso2 = %s OR iso3 = %s LIMIT 1",
			$code,
			$code
		);

		return $wpdb->get_row( $query );
	}

	/**
	 * Retrieve all states belonging to a specific country.
	 *
	 * @param int $country_id Country internal ID.
	 * @return array<int, object>
	 */
	public function get_states_by_country( int $country_id ): array {
		global $wpdb;
		$table = $this->db->get_table( 'state' );

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT * FROM {$table} WHERE country_id = %d ORDER BY name ASC",
			$country_id
		);

		return $wpdb->get_results( $query ) ?? array();
	}

	/**
	 * Retrieve all districts belonging to a specific state.
	 *
	 * @param int $state_id State internal ID.
	 * @return array<int, object>
	 */
	public function get_districts_by_state( int $state_id ): array {
		global $wpdb;
		$table = $this->db->get_table( 'district' );

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT * FROM {$table} WHERE state_id = %d ORDER BY name ASC",
			$state_id
		);

		return $wpdb->get_results( $query ) ?? array();
	}

	/**
	 * Search places by prefix name query.
	 *
	 * @param string $search_term Search string.
	 * @param int    $limit       Maximum rows. Default 20.
	 * @return array<int, object>
	 */
	public function search_places( string $search_term, int $limit = 20 ): array {
		global $wpdb;
		$table = $this->db->get_table( 'place' );

		$like = $wpdb->esc_like( sanitize_text_field( $search_term ) ) . '%';

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT id, uuid, name, place_type, latitude, longitude, country_id, state_id, district_id
			 FROM {$table}
			 WHERE name LIKE %s OR asciiname LIKE %s
			 ORDER BY population DESC, name ASC
			 LIMIT %d",
			$like,
			$like,
			$limit
		);

		return $wpdb->get_results( $query ) ?? array();
	}

	/**
	 * Radial geospatial distance search using Haversine formula on indexed coordinates.
	 * Filters out commercial noise (shops, private offices, hotels) and limits structures
	 * to genuine landmark touchpoints.
	 *
	 * @param float $latitude  Center latitude.
	 * @param float $longitude Center longitude.
	 * @param float $radius_km Search radius in kilometers. Default 30.0.
	 * @param int   $limit     Maximum places. Default 20.
	 * @return array<int, object>
	 */
	public function find_places_near( float $latitude, float $longitude, float $radius_km = 30.0, int $limit = 20 ): array {
		global $wpdb;
		$table = $this->db->get_table( 'place' );

		// 1 deg latitude ~ 111km
		$lat_delta = $radius_km / 111.0;
		$lng_delta = $radius_km / ( 111.0 * max( cos( deg2rad( $latitude ) ), 0.01 ) );

		$min_lat = $latitude - $lat_delta;
		$max_lat = $latitude + $lat_delta;
		$min_lng = $longitude - $lng_delta;
		$max_lng = $longitude + $lng_delta;

		// Exclude raw private buildings and generic commercial structures unless they are temples, monuments, or landmarks
		$excluded_types = array( 'structure', 'hotel', 'shop', 'commercial', 'office' );
		$binds = array_merge(
			array(
				$latitude,
				$longitude,
				$latitude,
				$min_lat,
				$max_lat,
				$min_lng,
				$max_lng,
			),
			$excluded_types,
			array(
				$radius_km,
				$limit,
			)
		);

		$query = $wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			"SELECT id, uuid, name, place_type, latitude, longitude,
			 ( 6371 * acos( LEAST(1.0, cos( radians(%f) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians(%f) ) + sin( radians(%f) ) * sin( radians( latitude ) ) ) ) ) AS distance_km
			 FROM {$table}
			 WHERE latitude BETWEEN %f AND %f
			   AND longitude BETWEEN %f AND %f
			   AND place_type NOT IN ({$placeholders})
			 HAVING distance_km <= %f
			 ORDER BY distance_km ASC
			 LIMIT %d",
			...$binds
		);

		return $wpdb->get_results( $query ) ?? array();
	}
}
