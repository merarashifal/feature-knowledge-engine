<?php
/**
 * Knowledge Graph Entity Manager.
 *
 * Framework-agnostic repository managing entities (Temples, Deities, Festivals,
 * Saints, Rivers, Mountains, Observatories, etc.) with JSON metadata and spatial links.
 *
 * @package           AKE
 * @subpackage        AKE\Graph
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Graph;

use AKE\Category;
use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;
use AKE\Utils;
use InvalidArgumentException;
use RuntimeException;

/**
 * Class EntityManager
 */
class EntityManager {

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
	 * Create a new entity in the Knowledge Graph.
	 *
	 * @param array<string, mixed> $data Entity attributes.
	 * @return array{id: int, uuid: string}
	 * @throws InvalidArgumentException
	 */
	public function create( array $data ): array {
		$entity_type = sanitize_key( (string) ( $data['entity_type'] ?? '' ) );
		$name        = trim( (string) ( $data['name'] ?? '' ) );

		if ( empty( $entity_type ) || ! isset( Category::ENTITY_TYPES[ $entity_type ] ) ) {
			throw new InvalidArgumentException( "Invalid or unsupported entity_type: '{$entity_type}'" );
		}

		if ( empty( $name ) ) {
			throw new InvalidArgumentException( 'Entity name cannot be empty.' );
		}

		$uuid  = ! empty( $data['uuid'] ) && Utils::is_valid_uuid( $data['uuid'] ) ? $data['uuid'] : Utils::generate_uuid4();
		$slug  = ! empty( $data['slug'] ) ? sanitize_title( $data['slug'] ) : sanitize_title( $name . '-' . substr( $uuid, 0, 8 ) );
		$table = $this->db->get_table( 'entity' );

		$metadata      = is_array( $data['metadata'] ?? null ) ? wp_json_encode( $data['metadata'] ) : ( $data['metadata'] ?? null );
		$ai_attributes = is_array( $data['ai_attributes'] ?? null ) ? wp_json_encode( $data['ai_attributes'] ) : ( $data['ai_attributes'] ?? null );
		$place_id      = ! empty( $data['place_id'] ) ? (int) $data['place_id'] : null;
		$description   = trim( (string) ( $data['description'] ?? '' ) );
		$status        = sanitize_key( (string) ( $data['status'] ?? 'published' ) );

		$insert_id = $this->db->insert(
			$table,
			array(
				'uuid'          => $uuid,
				'entity_type'   => $entity_type,
				'name'          => $name,
				'slug'          => $slug,
				'place_id'      => $place_id,
				'description'   => $description,
				'metadata'      => $metadata,
				'ai_attributes' => $ai_attributes,
				'status'        => $status,
				'created_at'    => gmdate( 'Y-m-d H:i:s' ),
			)
		);

		if ( false === $insert_id ) {
			throw new RuntimeException( "Failed to insert entity: {$name}" );
		}

		$this->logger->info(
			"Created entity #{$insert_id} [{$entity_type}] '{$name}'",
			array( 'uuid' => $uuid, 'slug' => $slug )
		);

		return array(
			'id'   => (int) $insert_id,
			'uuid' => $uuid,
		);
	}

	/**
	 * Update an existing entity.
	 *
	 * @param int                  $id   Entity ID.
	 * @param array<string, mixed> $data Updatable columns.
	 * @return bool
	 */
	public function update( int $id, array $data ): bool {
		$table = $this->db->get_table( 'entity' );

		$updates = array();
		if ( isset( $data['name'] ) ) {
			$updates['name'] = trim( (string) $data['name'] );
		}
		if ( isset( $data['entity_type'] ) && isset( Category::ENTITY_TYPES[ $data['entity_type'] ] ) ) {
			$updates['entity_type'] = sanitize_key( (string) $data['entity_type'] );
		}
		if ( isset( $data['slug'] ) ) {
			$updates['slug'] = sanitize_title( (string) $data['slug'] );
		}
		if ( array_key_exists( 'place_id', $data ) ) {
			$updates['place_id'] = ! empty( $data['place_id'] ) ? (int) $data['place_id'] : null;
		}
		if ( isset( $data['description'] ) ) {
			$updates['description'] = trim( (string) $data['description'] );
		}
		if ( isset( $data['status'] ) ) {
			$updates['status'] = sanitize_key( (string) $data['status'] );
		}
		if ( isset( $data['metadata'] ) ) {
			$updates['metadata'] = is_array( $data['metadata'] ) ? wp_json_encode( $data['metadata'] ) : $data['metadata'];
		}
		if ( isset( $data['ai_attributes'] ) ) {
			$updates['ai_attributes'] = is_array( $data['ai_attributes'] ) ? wp_json_encode( $data['ai_attributes'] ) : $data['ai_attributes'];
		}

		if ( empty( $updates ) ) {
			return true;
		}

		$result = $this->db->update( $table, $updates, array( 'id' => $id ) );
		return false !== $result;
	}

	/**
	 * Delete an entity and cascade its relationship edges.
	 *
	 * @param int $id Entity ID.
	 * @return bool
	 */
	public function delete( int $id ): bool {
		$t_entity   = $this->db->get_table( 'entity' );
		$t_relation = $this->db->get_table( 'entity_relation' );

		return $this->db->transaction( function( DatabaseInterface $db ) use ( $id, $t_entity, $t_relation ) {
			// Delete connected edges
			$db->query( $db->prepare( "DELETE FROM `{$t_relation}` WHERE source_entity_id = %d OR target_entity_id = %d", $id, $id ) );

			// Delete entity record
			$db->query( $db->prepare( "DELETE FROM `{$t_entity}` WHERE id = %d", $id ) );

			$this->logger->info( "Deleted entity #{$id} and cascaded connected graph relations." );
			return true;
		} );
	}

	/**
	 * Fetch a single entity by numeric ID, optionally joining spatial place coordinates.
	 *
	 * @param int  $id          Entity ID.
	 * @param bool $join_places Include joined place data. Default true.
	 * @return array<string, mixed>|null
	 */
	public function get_by_id( int $id, bool $join_places = true ): ?array {
		$t_entity = $this->db->get_table( 'entity' );
		$t_place  = $this->db->get_table( 'place' );

		if ( $join_places ) {
			$query = $this->db->prepare(
				"SELECT e.*, p.name as place_name, p.latitude, p.longitude, p.timezone
				 FROM `{$t_entity}` e
				 LEFT JOIN `{$t_place}` p ON e.place_id = p.id
				 WHERE e.id = %d LIMIT 1",
				$id
			);
		} else {
			$query = $this->db->prepare( "SELECT * FROM `{$t_entity}` WHERE id = %d LIMIT 1", $id );
		}

		$row = $this->db->get_row( $query );
		if ( ! $row ) {
			return null;
		}

		return $this->hydrate_entity( (array) $row );
	}

	/**
	 * Fetch a single entity by UUID.
	 *
	 * @param string $uuid Stable UUID.
	 * @return array<string, mixed>|null
	 */
	public function get_by_uuid( string $uuid ): ?array {
		$t_entity = $this->db->get_table( 'entity' );
		$t_place  = $this->db->get_table( 'place' );

		$query = $this->db->prepare(
			"SELECT e.*, p.name as place_name, p.latitude, p.longitude, p.timezone
			 FROM `{$t_entity}` e
			 LEFT JOIN `{$t_place}` p ON e.place_id = p.id
			 WHERE e.uuid = %s LIMIT 1",
			$uuid
		);

		$row = $this->db->get_row( $query );
		return $row ? $this->hydrate_entity( (array) $row ) : null;
	}

	/**
	 * Search and list entities with multi-dimensional filtering.
	 *
	 * @param array<string, mixed> $filters Filters: 'type', 'search', 'place_id', 'status'.
	 * @param int                  $page    Page number. Default 1.
	 * @param int                  $per_page Items per page. Default 20.
	 * @return array{data: array<int, array<string, mixed>>, total: int, pages: int}
	 */
	public function list( array $filters = array(), int $page = 1, int $per_page = 20 ): array {
		$t_entity = $this->db->get_table( 'entity' );
		$t_place  = $this->db->get_table( 'place' );

		$where = array( '1=1' );
		$binds = array();

		if ( ! empty( $filters['type'] ) ) {
			$where[] = 'e.entity_type = %s';
			$binds[] = sanitize_key( $filters['type'] );
		}

		if ( ! empty( $filters['status'] ) ) {
			$where[] = 'e.status = %s';
			$binds[] = sanitize_key( $filters['status'] );
		}

		if ( ! empty( $filters['place_id'] ) ) {
			$where[] = 'e.place_id = %d';
			$binds[] = (int) $filters['place_id'];
		}

		if ( ! empty( $filters['search'] ) ) {
			$where[] = '(e.name LIKE %s OR e.slug LIKE %s)';
			$like    = '%' . sanitize_text_field( $filters['search'] ) . '%';
			$binds[] = $like;
			$binds[] = $like;
		}

		$where_clause = implode( ' AND ', $where );

		// Count total records matching filters
		$count_query = "SELECT COUNT(*) FROM `{$t_entity}` e WHERE {$where_clause}";
		if ( ! empty( $binds ) ) {
			$count_query = $this->db->prepare( $count_query, ...$binds );
		}
		$total = (int) ( $this->db->get_var( $count_query ) ?? 0 );

		// Paginated query
		$offset = max( 0, ( $page - 1 ) * $per_page );
		$query  = "SELECT e.*, p.name as place_name, p.latitude, p.longitude
		           FROM `{$t_entity}` e
		           LEFT JOIN `{$t_place}` p ON e.place_id = p.id
		           WHERE {$where_clause}
		           ORDER BY e.id DESC
		           LIMIT %d OFFSET %d";

		$final_binds   = array_merge( $binds, array( $per_page, $offset ) );
		$records       = $this->db->get_results( $this->db->prepare( $query, ...$final_binds ) );
		$hydrated_list = array_map( array( $this, 'hydrate_entity' ), $records );

		return array(
			'data'  => $hydrated_list,
			'total' => $total,
			'pages' => (int) ceil( $total / max( 1, $per_page ) ),
		);
	}

	/**
	 * Decode JSON metadata and AI attributes on fetched entity rows.
	 *
	 * @param array<string, mixed> $entity Raw database row.
	 * @return array<string, mixed>
	 */
	public function hydrate_entity( array $entity ): array {
		if ( ! empty( $entity['metadata'] ) && is_string( $entity['metadata'] ) ) {
			$entity['metadata'] = json_decode( $entity['metadata'], true );
		}
		if ( ! empty( $entity['ai_attributes'] ) && is_string( $entity['ai_attributes'] ) ) {
			$entity['ai_attributes'] = json_decode( $entity['ai_attributes'], true );
		}
		return $entity;
	}
}
