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

		// Headless Ingestion Trigger Endpoint (Admin / Secret token protected)
		register_rest_route(
			self::NAMESPACE,
			'/import/geonames',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'trigger_geonames_ingestion' ),
				'permission_callback' => function( WP_REST_Request $request ) {
					return current_user_can( 'manage_options' );
				},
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
					'/places'            => 'Geospatial place search, coordinates, bounding radius, and hierarchy.',
					'/places/{id}'       => 'Detailed place metadata with vernacular aliases.',
					'/entities'          => 'Knowledge graph catalog (temples, deities, festivals, rivers, mountains).',
					'/entities/{id}'     => 'Entity profile with graph relations and attributes.',
					'/import/geonames'   => 'Headless batch ingestion controller.',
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
}
