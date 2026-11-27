<?php
/**
 * Antarman Knowledge Engine (AKE) — Official PHP Client SDK.
 *
 * Lightweight, zero-dependency PHP 8.1+ client for seamless integration with
 * MeraRashifal, ZodiacBee, Palm Reading AI, Panchang, and external microservices.
 *
 * @package           AKE\SDK
 * @author            Antarman Technologies
 * @license           MIT / GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\SDK;

use RuntimeException;
use InvalidArgumentException;

/**
 * Class AkeClient
 */
class AkeClient {

	/**
	 * Base URL of the AKE host (e.g. 'https://merarashifal.com' or 'http://localhost:8080').
	 *
	 * @var string
	 */
	private string $base_url;

	/**
	 * Secret API Key for authentication (e.g. 'ake_live_...').
	 *
	 * @var string|null
	 */
	private ?string $api_key;

	/**
	 * Request timeout in seconds.
	 *
	 * @var int
	 */
	private int $timeout;

	/**
	 * Constructor.
	 *
	 * @param string      $base_url Base URL of the AKE instance.
	 * @param string|null $api_key  Optional API Key issued by AKE.
	 * @param int         $timeout  cURL timeout in seconds.
	 */
	public function __construct( string $base_url, ?string $api_key = null, int $timeout = 15 ) {
		$this->base_url = rtrim( $base_url, '/' );
		$this->api_key  = ! empty( $api_key ) ? trim( $api_key ) : null;
		$this->timeout  = $timeout;
	}

	/**
	 * Factory constructor.
	 *
	 * @param string      $base_url Base URL.
	 * @param string|null $api_key  API Key.
	 * @return self
	 */
	public static function connect( string $base_url, ?string $api_key = null ): self {
		return new self( $base_url, $api_key );
	}

	/**
	 * Specialized Horoscope & Panchang Location Lookup.
	 *
	 * Returns full spatial parameters required for astrological calculations:
	 * exact latitude/longitude, IANA timezone, elevation, LMT offset, and vernacular aliases.
	 *
	 * @param string $city_or_town City, town, or sacred place name.
	 * @param string $country_iso  Country ISO2 code (default 'IN').
	 * @return array<string, mixed>|null
	 */
	public function lookupHoroscopeLocation( string $city_or_town, string $country_iso = 'IN' ): ?array {
		$res = $this->get( '/wp-json/ake/v1/places/lookup', array(
			'query'   => $city_or_town,
			'country' => $country_iso,
		) );

		return $res['data'] ?? null;
	}

	/**
	 * Search places by text query and optional radial GPS bounds.
	 *
	 * @param string      $query     Search term.
	 * @param string|null $country   Country filter.
	 * @param float|null  $lat       Center latitude for radial search.
	 * @param float|null  $lng       Center longitude for radial search.
	 * @param float       $radius_km Radial distance in kilometers.
	 * @param int         $page      Page number.
	 * @param int         $per_page  Results per page.
	 * @return array<string, mixed>
	 */
	public function searchPlaces(
		string $query = '',
		?string $country = null,
		?float $lat = null,
		?float $lng = null,
		float $radius_km = 25.0,
		int $page = 1,
		int $per_page = 20
	): array {
		$params = array(
			'page'     => $page,
			'per_page' => $per_page,
		);

		if ( ! empty( $query ) ) {
			$params['search'] = $query;
		}
		if ( ! empty( $country ) ) {
			$params['country'] = $country;
		}
		if ( null !== $lat && null !== $lng ) {
			$params['lat']       = $lat;
			$params['lng']       = $lng;
			$params['radius_km'] = $radius_km;
		}

		return $this->get( '/wp-json/ake/v1/places', $params );
	}

	/**
	 * Fetch administrative hierarchy tree nodes.
	 *
	 * @param string|null $country  Country ISO2 or ID.
	 * @param int|null    $state    State ID.
	 * @param int|null    $district District ID.
	 * @param int         $limit    Limit.
	 * @return array<string, mixed>
	 */
	public function getHierarchy( ?string $country = null, ?int $state = null, ?int $district = null, int $limit = 50 ): array {
		$params = array( 'limit' => $limit );
		if ( ! empty( $district ) ) {
			$params['district'] = $district;
		} elseif ( ! empty( $state ) ) {
			$params['state'] = $state;
		} elseif ( ! empty( $country ) ) {
			$params['country'] = $country;
		}

		return $this->get( '/wp-json/ake/v1/hierarchy', $params );
	}

	/**
	 * Search Knowledge Graph entities (temples, deities, festivals, rivers, mountains).
	 *
	 * @param string|null $type     Entity type filter.
	 * @param string|null $search   Text query.
	 * @param int         $page     Page.
	 * @param int         $per_page Per page.
	 * @return array<string, mixed>
	 */
	public function getEntities( ?string $type = null, ?string $search = null, int $page = 1, int $per_page = 20 ): array {
		$params = array(
			'page'     => $page,
			'per_page' => $per_page,
		);
		if ( ! empty( $type ) ) {
			$params['type'] = $type;
		}
		if ( ! empty( $search ) ) {
			$params['search'] = $search;
		}

		return $this->get( '/wp-json/ake/v1/entities', $params );
	}

	/**
	 * Retrieve a single entity profile with its directed graph relations.
	 *
	 * @param string|int $id_or_slug Entity ID or canonical slug.
	 * @return array<string, mixed>|null
	 */
	public function getEntity( string|int $id_or_slug ): ?array {
		try {
			return $this->get( '/wp-json/ake/v1/entities/' . urlencode( (string) $id_or_slug ) );
		} catch ( RuntimeException $e ) {
			if ( str_contains( $e->getMessage(), '404' ) ) {
				return null;
			}
			throw $e;
		}
	}

	/**
	 * Extract connected BFS subgraph cluster (nodes and edges) for AI narrative generation.
	 *
	 * @param string|int $entity_id Central entity ID.
	 * @param int        $depth     Traversal depth (1 or 2).
	 * @return array<string, mixed>
	 */
	public function getEntitySubgraph( string|int $entity_id, int $depth = 1 ): array {
		return $this->get( '/wp-json/ake/v1/entities/' . urlencode( (string) $entity_id ) . '/graph', array( 'depth' => $depth ) );
	}

	/**
	 * Find sacred sites, temples, or features near given coordinates.
	 *
	 * @param float       $lat       Latitude.
	 * @param float       $lng       Longitude.
	 * @param float       $radius_km Radius in kilometers.
	 * @param string|null $type      Optional entity type filter (e.g. 'temple', 'ghat', 'river').
	 * @param int         $limit     Max results.
	 * @return array<string, mixed>
	 */
	public function findNear( float $lat, float $lng, float $radius_km = 50.0, ?string $type = null, int $limit = 20 ): array {
		$params = array(
			'lat'       => $lat,
			'lng'       => $lng,
			'radius_km' => $radius_km,
			'limit'     => $limit,
		);
		if ( ! empty( $type ) ) {
			$params['type'] = $type;
		}

		return $this->get( '/wp-json/ake/v1/graph/search', $params );
	}

	/**
	 * Create a new Knowledge Graph entity node.
	 *
	 * @param array<string, mixed> $data Entity attributes.
	 * @return array<string, mixed>
	 */
	public function createEntity( array $data ): array {
		return $this->post( '/wp-json/ake/v1/entities', $data );
	}

	/**
	 * Link two entities with a directed relationship edge.
	 *
	 * @param int                  $source_id   Source entity ID.
	 * @param int                  $target_id   Target entity ID.
	 * @param string               $type        Relation type (e.g. 'dedicated_to', 'located_in').
	 * @param float                $weight      Edge weight.
	 * @param array<string, mixed> $metadata    Additional edge attributes.
	 * @return array<string, mixed>
	 */
	public function linkRelation( int $source_id, int $target_id, string $type, float $weight = 1.0, array $metadata = array() ): array {
		return $this->post( '/wp-json/ake/v1/relations', array(
			'source_id'     => $source_id,
			'target_id'     => $target_id,
			'relation_type' => $type,
			'weight'        => $weight,
			'metadata'      => $metadata,
		) );
	}

	/**
	 * Stream and generate an export artifact.
	 *
	 * @param string $format   Format ('geojson', 'json', 'csv', 'sql').
	 * @param string $scope    Target scope ('places', 'entities', 'relations').
	 * @param bool   $compress Compress into zip.
	 * @return array<string, mixed>
	 */
	public function triggerExport( string $format, string $scope = 'places', bool $compress = true ): array {
		return $this->post( '/wp-json/ake/v1/export/' . urlencode( $format ), array(
			'scope'    => $scope,
			'compress' => $compress,
		) );
	}

	/**
	 * List recent generated export archives.
	 *
	 * @return array<string, mixed>
	 */
	public function listExports(): array {
		return $this->get( '/wp-json/ake/v1/export/list' );
	}

	/**
	 * Natural language semantic vector search across entities and sacred lore.
	 *
	 * @param string      $query     Search query.
	 * @param string|null $type      Optional entity type filter.
	 * @param int         $limit     Max results.
	 * @param float       $min_score Minimum cosine similarity threshold.
	 * @return array<string, mixed>
	 */
	public function semanticSearch( string $query, ?string $type = null, int $limit = 10, float $min_score = 0.05 ): array {
		$payload = array(
			'query'     => $query,
			'limit'     => $limit,
			'min_score' => $min_score,
		);
		if ( ! empty( $type ) ) {
			$payload['type'] = $type;
		}

		return $this->post( '/wp-json/ake/v1/ai/semantic-search', $payload );
	}

	/**
	 * Synthesize an automated Knowledge Graph AI narrative / report.
	 *
	 * @param string|int $entity_id Target entity ID or slug.
	 * @param string     $style     Style: 'astrological', 'pilgrimage', or 'cultural'.
	 * @param int        $depth     Graph traversal depth.
	 * @return array<string, mixed>
	 */
	public function getNarrative( string|int $entity_id, string $style = 'astrological', int $depth = 1 ): array {
		return $this->get( '/wp-json/ake/v1/ai/narrative/' . urlencode( (string) $entity_id ), array(
			'style' => $style,
			'depth' => $depth,
		) );
	}

	/**
	 * Trigger batch vector indexing on server.
	 *
	 * @param int  $chunk_size  Chunk size.
	 * @param bool $reindex_all Whether to force re-indexing.
	 * @return array<string, mixed>
	 */
	public function triggerAiIndex( int $chunk_size = 200, bool $reindex_all = false ): array {
		return $this->post( '/wp-json/ake/v1/ai/index', array(
			'chunk_size'  => $chunk_size,
			'reindex_all' => $reindex_all,
		) );
	}

	/**
	 * Execute HTTP GET request.
	 *
	 * @param string               $endpoint URI endpoint.
	 * @param array<string, mixed> $query    Query parameters.
	 * @return array<string, mixed>
	 * @throws RuntimeException
	 */
	public function get( string $endpoint, array $query = array() ): array {
		$url = $this->base_url . $endpoint;
		if ( ! empty( $query ) ) {
			$url .= '?' . http_build_query( $query );
		}

		return $this->request( 'GET', $url );
	}

	/**
	 * Execute HTTP POST request.
	 *
	 * @param string               $endpoint URI endpoint.
	 * @param array<string, mixed> $payload  JSON body payload.
	 * @return array<string, mixed>
	 * @throws RuntimeException
	 */
	public function post( string $endpoint, array $payload = array() ): array {
		$url = $this->base_url . $endpoint;
		return $this->request( 'POST', $url, $payload );
	}

	/**
	 * Low-level HTTP transport driver using native cURL.
	 *
	 * @param string                    $method  HTTP verb ('GET', 'POST', 'DELETE').
	 * @param string                    $url     Full target URL.
	 * @param array<string, mixed>|null $payload Request body.
	 * @return array<string, mixed>
	 * @throws RuntimeException
	 */
	private function request( string $method, string $url, ?array $payload = null ): array {
		$ch = curl_init();

		$headers = array(
			'Accept: application/json',
			'User-Agent: Antarman-AKE-PHP-SDK/' . ( defined( 'AKE_VERSION' ) ? AKE_VERSION : '1.0' ),
		);

		if ( ! empty( $this->api_key ) ) {
			$headers[] = 'Authorization: Bearer ' . $this->api_key;
			$headers[] = 'X-AKE-Key: ' . $this->api_key;
		}

		$options = array(
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => $this->timeout,
			CURLOPT_CUSTOMREQUEST  => $method,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
		);

		if ( null !== $payload ) {
			$json_body = json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$headers[] = 'Content-Type: application/json';
			$options[ CURLOPT_POSTFIELDS ] = $json_body;
		}

		$options[ CURLOPT_HTTPHEADER ] = $headers;
		curl_setopt_array( $ch, $options );

		$response = curl_exec( $ch );
		$errno    = curl_errno( $ch );
		$status   = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );

		if ( 0 !== $errno ) {
			$err_msg = curl_error( $ch );
			curl_close( $ch );
			throw new RuntimeException( "cURL transport error ({$errno}): {$err_msg}" );
		}

		curl_close( $ch );

		$decoded = json_decode( (string) $response, true );
		if ( ! is_array( $decoded ) ) {
			if ( $status >= 400 ) {
				throw new RuntimeException( "AKE API returned HTTP {$status}: {$response}" );
			}
			return array( 'raw' => $response, 'status' => $status );
		}

		if ( $status >= 400 ) {
			$message = $decoded['message'] ?? ( $decoded['code'] ?? "HTTP error {$status}" );
			throw new RuntimeException( "AKE API Error ({$status}): {$message}" );
		}

		return $decoded;
	}
}
