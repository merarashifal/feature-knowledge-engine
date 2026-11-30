<?php
/**
 * REST API v1 Namespace and Endpoint Gateway.
 *
 * Provides API-first access to geospatial places, administrative hierarchy,
 * knowledge graph entities, and headless ingestion triggers.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

use AKE\Adapters\WordPressDatabaseAdapter;
use AKE\Adapters\WordPressHttpAdapter;
use AKE\GeoNames\GeoNamesDownloader;
use AKE\GeoNames\GeoNamesImporter;
use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class REST
 */
class REST {

	/**
	 * Canonical REST API namespace.
	 *
	 * @var string
	 */
	public const NAMESPACE = 'ake/v1';

	/**
	 * Register REST API routes on rest_api_init.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		// Root discovery index
		register_rest_route(
			self::NAMESPACE,
			'/',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_namespace_index' ),
				'permission_callback' => '__return_true',
			)
		);

		// Geospatial Places Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/places',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_places' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'search'    => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'country'   => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'lat'       => array( 'type' => 'number' ),
					'lng'       => array( 'type' => 'number' ),
					'radius_km' => array( 'type' => 'number', 'default' => 25.0 ),
					'page'      => array( 'type' => 'integer', 'default' => 1 ),
					'per_page'  => array( 'type' => 'integer', 'default' => 20 ),
				),
			)
		);

		// Specialized Astrological & Horoscope Location Lookup Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/places/lookup',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'lookup_place' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'query'   => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'country' => array( 'type' => 'string', 'default' => 'IN', 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);

		// Semantic Alias: /astrology/location
		register_rest_route(
			self::NAMESPACE,
			'/astrology/location',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'lookup_place' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'query'   => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'country' => array( 'type' => 'string', 'default' => 'IN', 'sanitize_callback' => 'sanitize_text_field' ),
				),
			)
		);

		// Administrative Hierarchy Endpoint (Country -> State -> District -> Place)
		register_rest_route(
			self::NAMESPACE,
			'/hierarchy',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_hierarchy' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'country'  => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'state'    => array( 'type' => 'integer' ),
					'district' => array( 'type' => 'integer' ),
					'limit'    => array( 'type' => 'integer', 'default' => 50 ),
				),
			)
		);

		// Single Place Detail Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/places/(?P<id>[a-zA-Z0-9\-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_single_place' ),
				'permission_callback' => '__return_true',
			)
		);

		// Knowledge Graph Entities Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/entities',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_entities' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'type'     => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'search'   => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
					'page'     => array( 'type' => 'integer', 'default' => 1 ),
					'per_page' => array( 'type' => 'integer', 'default' => 20 ),
				),
			)
		);

		// Single Entity Detail & Relations Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/entities/(?P<id>[a-zA-Z0-9\-]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_single_entity' ),
				'permission_callback' => '__return_true',
			)
		);

		// Subgraph Traversal Extraction (BFS cluster for AI Narrative & Reports)
		register_rest_route(
			self::NAMESPACE,
			'/entities/(?P<id>[a-zA-Z0-9\-]+)/graph',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_entity_subgraph' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'depth' => array( 'type' => 'integer', 'default' => 1 ),
				),
			)
		);

		// Create Entity Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/entities',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_entity' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'write' );
				},
			)
		);

		// Link Graph Relationship Edge Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/relations',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_relation' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'write' );
				},
			)
		);

		// Delete Graph Relationship Edge Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/relations/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_relation' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'admin' );
				},
			)
		);

		// Spatial Proximity Entity Search (Default 30 KM radius)
		register_rest_route(
			self::NAMESPACE,
			'/graph/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'search_graph' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'lat'       => array( 'type' => 'number', 'required' => true ),
					'lng'       => array( 'type' => 'number', 'required' => true ),
					'radius_km' => array( 'type' => 'number', 'default' => 30.0 ),
					'type'      => array( 'type' => 'string' ),
					'limit'     => array( 'type' => 'integer', 'default' => 50 ),
				),
			)
		);

		// Headless Ingestion Trigger Endpoint (Admin / Secret token protected)
		register_rest_route(
			self::NAMESPACE,
			'/import/geonames',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'trigger_geonames_ingestion' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'admin' );
				},
			)
		);

		// Headless Export Generation Trigger Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/export/(?P<format>[a-zA-Z]+)',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'trigger_export' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'admin' );
				},
				'args'                => array(
					'format'     => array( 'type' => 'string', 'required' => true ),
					'scope'      => array( 'type' => 'string', 'default' => 'places' ),
					'compress'   => array( 'type' => 'boolean', 'default' => true ),
					'batch_size' => array( 'type' => 'integer', 'default' => 1000 ),
				),
			)
		);

		// List Generated Export Artifacts Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/export/list',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_export_list' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'read' );
				},
			)
		);

		// AI Semantic Vector Search Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/ai/semantic-search',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'semantic_search' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'query'     => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ),
					'type'      => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key' ),
					'limit'     => array( 'type' => 'integer', 'default' => 10 ),
					'min_score' => array( 'type' => 'number', 'default' => 0.05 ),
				),
			)
		);

		// AI Knowledge Graph Narrative & Report Generator Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/ai/narrative/(?P<id>[a-zA-Z0-9\-_]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_ai_narrative' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'style' => array( 'type' => 'string', 'default' => 'astrological', 'sanitize_callback' => 'sanitize_key' ),
					'depth' => array( 'type' => 'integer', 'default' => 1 ),
				),
			)
		);

		// AI Batch Semantic Vector Indexer Endpoint
		register_rest_route(
			self::NAMESPACE,
			'/ai/index',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'trigger_ai_index' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' ) || Auth::has_permission( 'admin' );
				},
				'args'                => array(
					'chunk_size'  => array( 'type' => 'integer', 'default' => 200 ),
					'reindex_all' => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
	}

	/**
	 * Root discovery index.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_namespace_index( WP_REST_Request $request ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'namespace' => self::NAMESPACE,
				'engine'    => 'Antarman Knowledge Engine',
				'version'   => AKE_VERSION,
				'status'    => 'active',
				'routes'    => array(
					'/places'              => 'Geospatial place search, coordinates, bounding radius, and hierarchy.',
					'/places/lookup'       => 'Specialized horoscope and panchang coordinates, timezone, and LMT calculation.',
					'/astrology/location'  => 'Astrology & Horoscope location lookup alias.',
					'/hierarchy'           => 'Administrative tree navigation (Country -> State -> District -> Places).',
					'/places/{id}'         => 'Detailed place metadata with vernacular aliases.',
					'/entities'            => 'Knowledge graph catalog (temples, deities, festivals, rivers, mountains).',
					'/entities/{id}'       => 'Entity profile with graph relations and attributes.',
					'/entities/{id}/graph' => 'Extract BFS subgraph cluster (relations, deities, lore).',
					'/graph/search'        => 'Spatial proximity radial search across knowledge graph entities.',
					'/import/geonames'     => 'Headless batch ingestion controller.',
					'/export/{format}'     => 'Stream & generate dataset export archive (geojson, json, csv, sql).',
					'/export/list'         => 'List recent generated export artifacts.',
					'/ai/semantic-search'  => 'Natural language vector similarity search across lore and entities.',
					'/ai/narrative/{id}'   => 'Zero-cost Knowledge Graph AI narrative and report generator.',
					'/ai/index'            => 'Batch vector embedding indexer.',
				),
			),
			200
		);
	}

	/**
	 * Query places catalog.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_places( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$db = new DB();

		$search    = $request->get_param( 'search' );
		$lat       = $request->get_param( 'lat' );
		$lng       = $request->get_param( 'lng' );
		$radius_km = (float) ( $request->get_param( 'radius_km' ) ?: 25.0 );
		$page      = max( 1, (int) $request->get_param( 'page' ) );
		$per_page  = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );
		$offset    = ( $page - 1 ) * $per_page;

		$region = new Region( $db );

		// Radial search
		if ( null !== $lat && null !== $lng ) {
			$results = $region->find_places_near( (float) $lat, (float) $lng, $radius_km, $per_page );
			return new WP_REST_Response( array( 'data' => $results, 'page' => $page, 'per_page' => $per_page ), 200 );
		}

		// Text search
		if ( ! empty( $search ) ) {
			$results = $region->search_places( (string) $search, $per_page );
			return new WP_REST_Response( array( 'data' => $results, 'page' => $page, 'per_page' => $per_page ), 200 );
		}

		// Generic paginated query
		$t_place = $db->get_table( 'place' );
		$query   = $wpdb->prepare(
			"SELECT id, uuid, name, asciiname, place_type, latitude, longitude, timezone, population
			 FROM {$t_place} ORDER BY population DESC, id ASC LIMIT %d OFFSET %d",
			$per_page,
			$offset
		);

		$results = $wpdb->get_results( $query );

		return new WP_REST_Response( array( 'data' => $results, 'page' => $page, 'per_page' => $per_page ), 200 );
	}

	/**
	 * Retrieve a single place by ID or UUID.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_single_place( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		global $wpdb;
		$db = new DB();

		$id      = $request->get_param( 'id' );
		$t_place = $db->get_table( 'place' );
		$t_alias = $db->get_table( 'place_alias' );

		if ( Utils::is_valid_uuid( $id ) ) {
			$query = $wpdb->prepare( "SELECT * FROM {$t_place} WHERE uuid = %s LIMIT 1", $id );
		} else {
			$query = $wpdb->prepare( "SELECT * FROM {$t_place} WHERE id = %d LIMIT 1", (int) $id );
		}

		$place = $wpdb->get_row( $query, ARRAY_A );
		if ( ! $place ) {
			return new WP_Error( 'not_found', __( 'Place not found.', 'antarman-knowledge-engine' ), array( 'status' => 404 ) );
		}

		// Parse metadata
		if ( ! empty( $place['metadata'] ) ) {
			$place['metadata'] = json_decode( $place['metadata'], true );
		}

		// Fetch aliases
		$aliases = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT language_code, alias, is_preferred, is_historic FROM {$t_alias} WHERE place_id = %d",
				(int) $place['id']
			),
			ARRAY_A
		);
		$place['aliases'] = $aliases ?: array();

		return new WP_REST_Response( $place, 200 );
	}

	/**
	 * Query Knowledge Graph entities.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_entities( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$db = new DB();

		$type     = $request->get_param( 'type' );
		$search   = $request->get_param( 'search' );
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$per_page = min( 100, max( 1, (int) $request->get_param( 'per_page' ) ) );
		$offset   = ( $page - 1 ) * $per_page;

		$t_entity = $db->get_table( 'entity' );

		$where = array( 'status = %s' );
		$binds = array( 'published' );

		if ( ! empty( $type ) ) {
			$where[] = 'entity_type = %s';
			$binds[] = $type;
		}

		if ( ! empty( $search ) ) {
			$where[] = 'name LIKE %s';
			$binds[] = '%' . $wpdb->esc_like( $search ) . '%';
		}

		$where_sql = implode( ' AND ', $where );
		$binds[]   = $per_page;
		$binds[]   = $offset;

		$query = $wpdb->prepare(
			"SELECT id, uuid, entity_type, name, slug, place_id, description, metadata, ai_attributes
			 FROM {$t_entity}
			 WHERE {$where_sql}
			 ORDER BY id DESC LIMIT %d OFFSET %d",
			...$binds
		);

		$results = $wpdb->get_results( $query, ARRAY_A );

		// Decode JSON fields
		foreach ( $results as &$r ) {
			if ( ! empty( $r['metadata'] ) ) {
				$r['metadata'] = json_decode( $r['metadata'], true );
			}
			if ( ! empty( $r['ai_attributes'] ) ) {
				$r['ai_attributes'] = json_decode( $r['ai_attributes'], true );
			}
		}

		return new WP_REST_Response( array( 'data' => $results, 'page' => $page, 'per_page' => $per_page ), 200 );
	}

	/**
	 * Retrieve a single entity profile with graph relations.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_single_entity( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		global $wpdb;
		$db = new DB();

		$id       = $request->get_param( 'id' );
		$t_entity = $db->get_table( 'entity' );

		if ( Utils::is_valid_uuid( $id ) ) {
			$query = $wpdb->prepare( "SELECT * FROM {$t_entity} WHERE uuid = %s LIMIT 1", $id );
		} else {
			$query = $wpdb->prepare( "SELECT * FROM {$t_entity} WHERE id = %d LIMIT 1", (int) $id );
		}

		$entity = $wpdb->get_row( $query, ARRAY_A );
		if ( ! $entity ) {
			return new WP_Error( 'not_found', __( 'Entity not found.', 'antarman-knowledge-engine' ), array( 'status' => 404 ) );
		}

		if ( ! empty( $entity['metadata'] ) ) {
			$entity['metadata'] = json_decode( $entity['metadata'], true );
		}
		if ( ! empty( $entity['ai_attributes'] ) ) {
			$entity['ai_attributes'] = json_decode( $entity['ai_attributes'], true );
		}

		// Retrieve related graph nodes
		$category = new Category( $db );
		$entity['relations'] = $category->get_related_entities( (int) $entity['id'] );

		return new WP_REST_Response( $entity, 200 );
	}

	/**
	 * Trigger GeoNames Ingestion via REST API.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function trigger_geonames_ingestion( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$country_iso = strtoupper( trim( (string) ( $request->get_param( 'country' ) ?: 'IN' ) ) );
		$step        = $request->get_param( 'step' ) ?: 'all';

		$storage    = Storage::get_instance();
		$logger     = Logger::get_instance( $storage );
		$db_adapter = new WordPressDatabaseAdapter();
		$http       = new WordPressHttpAdapter();

		$downloader = new GeoNamesDownloader( $http, $storage, $db_adapter, $logger );
		$importer   = new GeoNamesImporter( $db_adapter, $logger );

		try {
			if ( 'countries' === $step || 'all' === $step ) {
				$c_file = $downloader->download_dataset( 'country_info' );
				$importer->import_countries( $c_file );
			}

			if ( 'states' === $step || 'all' === $step ) {
				$s_file = $downloader->download_dataset( 'admin1_codes' );
				$importer->import_states( $s_file, $country_iso );
			}

			if ( 'districts' === $step || 'all' === $step ) {
				$d_file = $downloader->download_dataset( 'admin2_codes' );
				$importer->import_districts( $d_file, $country_iso );
			}

			if ( 'places' === $step || 'all' === $step ) {
				$p_file = $downloader->download_country_places( $country_iso );
				$res    = $importer->import_places( $p_file, null, 1000 );
				return new WP_REST_Response( array( 'status' => 'success', 'result' => $res ), 200 );
			}

			return new WP_REST_Response( array( 'status' => 'success', 'message' => "Completed step: {$step}" ), 200 );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'ingestion_failed', $e->getMessage(), array( 'status' => 500 ) );
		}
	}

	/**
	 * Extract connected subgraph BFS cluster for AI narrative reports.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_entity_subgraph( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id    = $request->get_param( 'id' );
		$depth = min( 3, max( 1, (int) $request->get_param( 'depth' ) ) );

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$entity_mgr = new \AKE\Graph\EntityManager( $db_adapter, $logger );
		$rel_mgr    = new \AKE\Graph\RelationManager( $db_adapter, $logger );

		if ( Utils::is_valid_uuid( $id ) ) {
			$entity = $entity_mgr->get_by_uuid( $id );
			$num_id = $entity ? (int) $entity['id'] : null;
		} else {
			$num_id = (int) $id;
		}

		if ( ! $num_id ) {
			return new WP_Error( 'not_found', __( 'Entity not found.', 'antarman-knowledge-engine' ), array( 'status' => 404 ) );
		}

		$subgraph = $rel_mgr->get_subgraph( $num_id, $depth );
		return new WP_REST_Response( $subgraph, 200 );
	}

	/**
	 * Create an entity via REST API.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_entity( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$params = $request->get_json_params() ?: $request->get_params();

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$entity_mgr = new \AKE\Graph\EntityManager( $db_adapter, $logger );

		try {
			$created = $entity_mgr->create( $params );
			return new WP_REST_Response( array( 'status' => 'created', 'data' => $created ), 201 );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'create_failed', $e->getMessage(), array( 'status' => 400 ) );
		}
	}

	/**
	 * Link two entities with a directed edge via REST API.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_relation( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$source_id = (int) $request->get_param( 'source_id' );
		$target_id = (int) $request->get_param( 'target_id' );
		$type      = (string) $request->get_param( 'relation_type' );
		$weight    = (float) ( $request->get_param( 'weight' ) ?: 1.0 );
		$metadata  = $request->get_param( 'metadata' ) ?: array();

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$rel_mgr    = new \AKE\Graph\RelationManager( $db_adapter, $logger );

		try {
			$edge_id = $rel_mgr->link( $source_id, $target_id, $type, $weight, (array) $metadata );
			return new WP_REST_Response( array( 'status' => 'linked', 'edge_id' => $edge_id ), 201 );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'link_failed', $e->getMessage(), array( 'status' => 400 ) );
		}
	}

	/**
	 * Delete a relationship edge via REST API.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_relation( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$edge_id = (int) $request->get_param( 'id' );

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$rel_mgr    = new \AKE\Graph\RelationManager( $db_adapter, $logger );

		$success = $rel_mgr->delete_edge( $edge_id );
		if ( ! $success ) {
			return new WP_Error( 'delete_failed', __( 'Could not delete edge.', 'antarman-knowledge-engine' ), array( 'status' => 400 ) );
		}

		return new WP_REST_Response( array( 'status' => 'deleted', 'edge_id' => $edge_id ), 200 );
	}

	/**
	 * Spatial Proximity Search Endpoint across Knowledge Graph.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function search_graph( WP_REST_Request $request ): WP_REST_Response {
		$lat       = (float) $request->get_param( 'lat' );
		$lng       = (float) $request->get_param( 'lng' );
		$radius_km = (float) ( $request->get_param( 'radius_km' ) ?: 50.0 );
		$type      = $request->get_param( 'type' ) ? sanitize_key( $request->get_param( 'type' ) ) : null;
		$limit     = min( 100, max( 1, (int) $request->get_param( 'limit' ) ) );

		$db_adapter = new WordPressDatabaseAdapter();
		$search_mgr = new \AKE\Graph\GraphSearch( $db_adapter );

		$results = $search_mgr->find_near( $lat, $lng, $radius_km, $type, $limit );
		return new WP_REST_Response( array( 'data' => $results, 'count' => count( $results ) ), 200 );
	}

	/**
	 * Headless Trigger Dataset Export Endpoint via REST API.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function trigger_export( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$format     = sanitize_key( (string) $request->get_param( 'format' ) );
		$scope      = sanitize_key( (string) ( $request->get_param( 'scope' ) ?: 'places' ) );
		$compress   = (bool) ( $request->get_param( 'compress' ) ?? true );
		$batch_size = max( 100, min( 10000, (int) ( $request->get_param( 'batch_size' ) ?: 1000 ) ) );

		$db_adapter   = new WordPressDatabaseAdapter();
		$storage      = Storage::get_instance();
		$logger       = Logger::get_instance();
		$orchestrator = new \AKE\Export\ExportOrchestrator( $db_adapter, $storage, $logger );

		try {
			$result = $orchestrator->export( $format, $scope, array(), $compress, $batch_size );
			$result['download_url'] = admin_url( 'admin-post.php?action=ake_download_export&file=' . urlencode( $result['file_name'] ) . '&nonce=' . wp_create_nonce( 'ake_download_export' ) );

			return new WP_REST_Response(
				array(
					'status'  => 'success',
					'message' => 'Export artifact generated successfully.',
					'data'    => $result,
				),
				201
			);
		} catch ( \Throwable $e ) {
			return new WP_Error(
				'export_error',
				$e->getMessage(),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * List Generated Export Artifacts via REST API.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_export_list( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$db           = new DB();
		$t_export_log = $db->get_table( 'export_log' );

		$results = array();
		if ( $db->table_exists( $t_export_log ) ) {
			$rows = $wpdb->get_results( "SELECT * FROM `{$t_export_log}` ORDER BY id DESC LIMIT 50", ARRAY_A ) ?: array();
			foreach ( $rows as $row ) {
				$download_url = admin_url( 'admin-post.php?action=ake_download_export&file=' . urlencode( (string) $row['file_name'] ) . '&nonce=' . wp_create_nonce( 'ake_download_export' ) );
				$results[]    = array(
					'id'              => (int) $row['id'],
					'format'          => (string) $row['format'],
					'file_name'       => (string) $row['file_name'],
					'file_size'       => (int) $row['file_size'],
					'file_size_human' => Utils::bytes_to_human( (int) $row['file_size'] ),
					'record_count'    => (int) $row['record_count'],
					'checksum'        => (string) $row['checksum'],
					'download_url'    => $download_url,
					'created_at'      => (string) $row['created_at'],
				);
			}
		}

		return new WP_REST_Response(
			array(
				'count' => count( $results ),
				'data'  => $results,
			),
			200
		);
	}

	/**
	 * Specialized Horoscope & Panchang Location Lookup Endpoint.
	 *
	 * Returns full spatial and timezone parameters required for Vedic astrology
	 * algorithms (used by MeraRashifal, ZodiacBee, Palm Reading AI).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function lookup_place( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$query   = (string) $request->get_param( 'query' );
		$country = (string) ( $request->get_param( 'country' ) ?: 'IN' );

		if ( empty( trim( $query ) ) ) {
			return new WP_Error( 'missing_query', __( 'Query parameter is required.', 'antarman-knowledge-engine' ), array( 'status' => 400 ) );
		}

		$db_adapter = new WordPressDatabaseAdapter();
		$hierarchy  = new \AKE\Graph\HierarchyManager( $db_adapter );

		$result = $hierarchy->lookup_horoscope_location( $query, $country );

		if ( null === $result ) {
			return new WP_Error( 'place_not_found', sprintf( __( 'Location "%s" not found.', 'antarman-knowledge-engine' ), $query ), array( 'status' => 404 ) );
		}

		return new WP_REST_Response(
			array(
				'status' => 'success',
				'data'   => $result,
			),
			200
		);
	}

	/**
	 * Administrative Hierarchy Navigation Endpoint.
	 *
	 * Returns Country -> State -> District -> Place relational tree nodes.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_hierarchy( WP_REST_Request $request ): WP_REST_Response {
		$country  = $request->get_param( 'country' );
		$state    = (int) $request->get_param( 'state' );
		$district = (int) $request->get_param( 'district' );
		$limit    = max( 1, min( 500, (int) ( $request->get_param( 'limit' ) ?: 50 ) ) );

		$db_adapter = new WordPressDatabaseAdapter();
		$hierarchy  = new \AKE\Graph\HierarchyManager( $db_adapter );

		if ( ! empty( $district ) ) {
			$data  = $hierarchy->get_places_in_district( $district, $limit );
			$level = 'places';
		} elseif ( ! empty( $state ) ) {
			$data  = $hierarchy->get_districts( $state );
			$level = 'districts';
		} elseif ( ! empty( $country ) ) {
			$data  = $hierarchy->get_states( (string) $country );
			$level = 'states';
		} else {
			$data  = $hierarchy->get_countries();
			$level = 'countries';
		}

		return new WP_REST_Response(
			array(
				'level' => $level,
				'count' => count( $data ),
				'data'  => $data,
			),
			200
		);
	}

	/**
	 * Natural Language Semantic Vector Search Endpoint.
	 *
	 * Performs zero-cost local cosine similarity search across lore and entities.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function semantic_search( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$query     = (string) $request->get_param( 'query' );
		$type      = $request->get_param( 'type' ) ? sanitize_key( (string) $request->get_param( 'type' ) ) : null;
		$limit     = max( 1, min( 100, (int) ( $request->get_param( 'limit' ) ?: 10 ) ) );
		$min_score = (float) ( $request->get_param( 'min_score' ) ?: 0.05 );

		if ( empty( trim( $query ) ) ) {
			return new WP_Error( 'missing_query', __( 'Search query is required.', 'antarman-knowledge-engine' ), array( 'status' => 400 ) );
		}

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$engine     = new \AKE\AI\VectorSearchEngine( $db_adapter, $logger );

		$results = $engine->search( $query, $type, $limit, $min_score );

		return new WP_REST_Response(
			array(
				'status'  => 'success',
				'query'   => $query,
				'count'   => count( $results ),
				'results' => $results,
			),
			200
		);
	}

	/**
	 * Zero-Cost Knowledge Graph Narrative & AI Report Generator Endpoint.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_ai_narrative( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$entity_id = (string) $request->get_param( 'id' );
		$style     = (string) ( $request->get_param( 'style' ) ?: 'astrological' );
		$depth     = max( 1, min( 2, (int) ( $request->get_param( 'depth' ) ?: 1 ) ) );

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$narrative  = new \AKE\AI\GraphNarrativeEngine( $db_adapter, $logger );

		try {
			$report = $narrative->generate_narrative( $entity_id, $style, $depth );
			return new WP_REST_Response(
				array(
					'status' => 'success',
					'data'   => $report,
				),
				200
			);
		} catch ( \Throwable $e ) {
			return new WP_Error( 'narrative_error', $e->getMessage(), array( 'status' => 404 ) );
		}
	}

	/**
	 * Trigger Batch Semantic Vector Indexing Endpoint.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function trigger_ai_index( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$chunk_size  = max( 50, min( 1000, (int) ( $request->get_param( 'chunk_size' ) ?: 200 ) ) );
		$reindex_all = (bool) ( $request->get_param( 'reindex_all' ) ?? false );

		$db_adapter = new WordPressDatabaseAdapter();
		$logger     = Logger::get_instance();
		$indexer    = new \AKE\AI\SemanticIndexer( $db_adapter, $logger );

		try {
			$stats = $indexer->index_all( $chunk_size, $reindex_all );
			return new WP_REST_Response(
				array(
					'status'  => 'success',
					'message' => 'Semantic indexing completed successfully.',
					'stats'   => $stats,
				),
				200
			);
		} catch ( \Throwable $e ) {
			return new WP_Error( 'indexing_error', $e->getMessage(), array( 'status' => 500 ) );
		}
	}
}
