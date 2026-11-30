<?php
/**
 * Knowledge Graph Spatial & Semantic Query Search.
 *
 * Provides radial geospatial entity search, circuit traversal, and lore matching.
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
 * Class GraphSearch
 */
class GraphSearch {

	/**
	 * Database controller.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface $db Database adapter.
	 */
	public function __construct( DatabaseInterface $db ) {
		$this->db = $db;
	}

	/**
	 * Find entities located within a radial distance from target latitude/longitude coordinates.
	 *
	 * Useful for "Find temples or sacred rivers near current user location or horoscope coordinates".
	 *
	 * @param float       $latitude    Center latitude.
	 * @param float       $longitude   Center longitude.
	 * @param float       $radius_km   Search radius in kilometers. Default 30.0.
	 * @param string|null $entity_type Optional filter (e.g. 'temple', 'river', 'ghat').
	 * @param int         $limit       Max records. Default 30.
	 * @return array<int, array<string, mixed>>
	 */
	public function find_near( float $latitude, float $longitude, float $radius_km = 30.0, ?string $entity_type = null, int $limit = 30 ): array {
		$t_ent   = $this->db->get_table( 'entity' );
		$t_place = $this->db->get_table( 'place' );

		// Quick bounding box filter for index optimization
		$lat_delta = $radius_km / 111.0;
		$lng_delta = $radius_km / ( 111.0 * max( cos( deg2rad( $latitude ) ), 0.01 ) );

		$min_lat = $latitude - $lat_delta;
		$max_lat = $latitude + $lat_delta;
		$min_lng = $longitude - $lng_delta;
		$max_lng = $longitude + $lng_delta;

		$type_filter = '';
		$binds = array(
			$latitude,
			$longitude,
			$latitude,
			$min_lat,
			$max_lat,
			$min_lng,
			$max_lng,
			$radius_km,
		);

		if ( null !== $entity_type ) {
			$type_filter = 'AND e.entity_type = %s';
			// Insert type before limit
			$binds[] = sanitize_key( $entity_type );
		}

		$binds[] = $limit;

		$sql = "SELECT e.id, e.uuid, e.entity_type, e.name, e.slug, e.description,
		               p.name as place_name, p.latitude, p.longitude,
		               ( 6371 * acos( cos( radians(%f) ) * cos( radians( p.latitude ) ) * cos( radians( p.longitude ) - radians(%f) ) + sin( radians(%f) ) * sin( radians( p.latitude ) ) ) ) AS distance_km
		        FROM `{$t_ent}` e
		        JOIN `{$t_place}` p ON e.place_id = p.id
		        WHERE p.latitude BETWEEN %f AND %f
		          AND p.longitude BETWEEN %f AND %f
		          {$type_filter}
		        HAVING distance_km <= %f
		        ORDER BY distance_km ASC
		        LIMIT %d";

		$query = $this->db->prepare( $sql, ...$binds );
		return $this->db->get_results( $query );
	}

	/**
	 * Find pilgrimage circuits or entity clusters by relationship query.
	 *
	 * Example: find all nodes associated with 'Jyotirlinga' or 'Char Dham'.
	 *
	 * @param string $query_name Search keyword.
	 * @param int    $limit      Max nodes. Default 50.
	 * @return array<int, array<string, mixed>>
	 */
	public function find_circuit_nodes( string $query_name, int $limit = 50 ): array {
		$t_ent = $this->db->get_table( 'entity' );
		$t_rel = $this->db->get_table( 'entity_relation' );

		$like = '%' . sanitize_text_field( $query_name ) . '%';

		$sql = "SELECT DISTINCT e.id, e.uuid, e.entity_type, e.name, e.slug, r.relation_type, r.weight
		        FROM `{$t_ent}` e
		        JOIN `{$t_rel}` r ON (e.id = r.source_entity_id OR e.id = r.target_entity_id)
		        JOIN `{$t_ent}` circuit_node ON ( (circuit_node.id = r.source_entity_id OR circuit_node.id = r.target_entity_id) AND circuit_node.id != e.id )
		        WHERE circuit_node.name LIKE %s OR circuit_node.slug LIKE %s
		        LIMIT %d";

		$query = $this->db->prepare( $sql, $like, $like, $limit );
		return $this->db->get_results( $query );
	}
}
