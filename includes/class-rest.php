<?php
/**
 * REST API v1 Namespace and Endpoint Gateway.
 *
 * @package           AKE
 * @subpackage        AKE/Includes
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE;

use WP_REST_Server;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class REST
 *
 * Registers the root `ake/v1` namespace and provides discovery stubs for future REST API endpoints.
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
	 * In Phase 1, initializes the namespace schema without exposing public data endpoints yet.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_namespace_index' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Return root discovery index for the ake/v1 namespace.
	 *
	 * @param WP_REST_Request $request REST request object.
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
					'/' => array(
						'methods'     => array( 'GET' ),
						'description' => 'Root discovery endpoint for the Antarman Knowledge Engine REST API.',
					),
				),
				'endpoints_planned' => array(
					'/places'    => 'Geospatial place search, spatial distance queries, and hierarchy lookup.',
					'/entities'  => 'Knowledge graph entity catalog (temples, deities, festivals, saints, etc.).',
					'/relations' => 'Entity relationship edge graph traversals.',
					'/jobs'      => 'Asynchronous batch job submission and telemetry monitoring.',
				),
			),
			200
		);
	}
}
