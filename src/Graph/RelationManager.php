<?php
/**
 * Knowledge Graph Directed Edge & Traversal Manager.
 *
 * Coordinates relationships (located_in, dedicated_to, celebrates, flows_through, etc.)
 * and subgraph extraction for AI narrative and report engines.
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
use InvalidArgumentException;

/**
 * Class RelationManager
 */
class RelationManager {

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
	 * Connect two entities with a directed, weighted relationship edge.
	 *
	 * @param int                  $source_id     Source entity ID.
	 * @param int                  $target_id     Target entity ID.
	 * @param string               $relation_type Canonical relation key.
	 * @param float                $weight        Affinity weight (0.1 - 100.0). Default 1.0.
	 * @param array<string, mixed> $metadata      Edge attributes.
	 * @return int Relationship ID.
	 * @throws InvalidArgumentException
	 */
	public function link( int $source_id, int $target_id, string $relation_type, float $weight = 1.0, array $metadata = array() ): int {
		$type = sanitize_key( $relation_type );
		if ( ! isset( Category::RELATION_TYPES[ $type ] ) ) {
			throw new InvalidArgumentException( "Invalid or unsupported relation_type: '{$relation_type}'" );
		}

		if ( $source_id === $target_id ) {
			throw new InvalidArgumentException( 'Source and target entities cannot be identical.' );
		}

		$t_rel = $this->db->get_table( 'entity_relation' );

		// Check if relation edge already exists
		$existing_id = $this->db->get_var(
			$this->db->prepare(
				"SELECT id FROM `{$t_rel}` WHERE source_entity_id = %d AND target_entity_id = %d AND relation_type = %s LIMIT 1",
				$source_id,
				$target_id,
				$type
			)
		);

		$meta_json = ! empty( $metadata ) ? wp_json_encode( $metadata ) : null;

		if ( $existing_id ) {
			$this->db->update(
				$t_rel,
				array( 'weight' => $weight, 'metadata' => $meta_json ),
				array( 'id' => (int) $existing_id )
			);
			return (int) $existing_id;
		}

		$inserted = $this->db->insert(
			$t_rel,
			array(
				'source_entity_id' => $source_id,
				'target_entity_id' => $target_id,
				'relation_type'    => $type,
				'weight'           => $weight,
				'metadata'         => $meta_json,
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
			)
		);

		$this->logger->info(
			"Linked entity #{$source_id} -[{$type}]-> #{$target_id} (Edge #{$inserted})"
		);

		return (int) $inserted;
	}

	/**
	 * Remove a relationship edge between two entities.
	 *
	 * @param int         $source_id     Source entity ID.
	 * @param int         $target_id     Target entity ID.
	 * @param string|null $relation_type Optional specific relation type.
	 * @return bool
	 */
	public function unlink( int $source_id, int $target_id, ?string $relation_type = null ): bool {
		$t_rel = $this->db->get_table( 'entity_relation' );

		if ( null !== $relation_type ) {
			$sql = $this->db->prepare(
				"DELETE FROM `{$t_rel}` WHERE source_entity_id = %d AND target_entity_id = %d AND relation_type = %s",
				$source_id,
				$target_id,
				sanitize_key( $relation_type )
			);
		} else {
			$sql = $this->db->prepare(
				"DELETE FROM `{$t_rel}` WHERE source_entity_id = %d AND target_entity_id = %d",
				$source_id,
				$target_id
			);
		}

		return false !== $this->db->query( $sql );
	}

	/**
	 * Delete a specific relation edge by primary ID.
	 *
	 * @param int $relation_id Relation table primary key.
	 * @return bool
	 */
	public function delete_edge( int $relation_id ): bool {
		$t_rel = $this->db->get_table( 'entity_relation' );
		$sql   = $this->db->prepare( "DELETE FROM `{$t_rel}` WHERE id = %d", $relation_id );
		return false !== $this->db->query( $sql );
	}

	/**
	 * Retrieve outgoing edges (entities pointed to by source).
	 *
	 * @param int         $source_id     Source entity ID.
	 * @param string|null $relation_type Optional filter.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_outgoing( int $source_id, ?string $relation_type = null ): array {
		$t_rel = $this->db->get_table( 'entity_relation' );
		$t_ent = $this->db->get_table( 'entity' );

		if ( null !== $relation_type ) {
			$query = $this->db->prepare(
				"SELECT r.id as edge_id, r.relation_type, r.weight, r.metadata as edge_metadata,
				        e.id as entity_id, e.uuid, e.entity_type, e.name, e.slug, e.description, e.place_id
				 FROM `{$t_rel}` r
				 JOIN `{$t_ent}` e ON r.target_entity_id = e.id
				 WHERE r.source_entity_id = %d AND r.relation_type = %s
				 ORDER BY r.weight DESC, e.name ASC",
				$source_id,
				sanitize_key( $relation_type )
			);
		} else {
			$query = $this->db->prepare(
				"SELECT r.id as edge_id, r.relation_type, r.weight, r.metadata as edge_metadata,
				        e.id as entity_id, e.uuid, e.entity_type, e.name, e.slug, e.description, e.place_id
				 FROM `{$t_rel}` r
				 JOIN `{$t_ent}` e ON r.target_entity_id = e.id
				 WHERE r.source_entity_id = %d
				 ORDER BY r.weight DESC, e.name ASC",
				$source_id
			);
		}

		return $this->db->get_results( $query );
	}

	/**
	 * Retrieve incoming edges (entities pointing to target).
	 *
	 * @param int         $target_id     Target entity ID.
	 * @param string|null $relation_type Optional filter.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_incoming( int $target_id, ?string $relation_type = null ): array {
		$t_rel = $this->db->get_table( 'entity_relation' );
		$t_ent = $this->db->get_table( 'entity' );

		if ( null !== $relation_type ) {
			$query = $this->db->prepare(
				"SELECT r.id as edge_id, r.relation_type, r.weight, r.metadata as edge_metadata,
				        e.id as entity_id, e.uuid, e.entity_type, e.name, e.slug, e.description, e.place_id
				 FROM `{$t_rel}` r
				 JOIN `{$t_ent}` e ON r.source_entity_id = e.id
				 WHERE r.target_entity_id = %d AND r.relation_type = %s
				 ORDER BY r.weight DESC, e.name ASC",
				$target_id,
				sanitize_key( $relation_type )
			);
		} else {
			$query = $this->db->prepare(
				"SELECT r.id as edge_id, r.relation_type, r.weight, r.metadata as edge_metadata,
				        e.id as entity_id, e.uuid, e.entity_type, e.name, e.slug, e.description, e.place_id
				 FROM `{$t_rel}` r
				 JOIN `{$t_ent}` e ON r.source_entity_id = e.id
				 WHERE r.target_entity_id = %d
				 ORDER BY r.weight DESC, e.name ASC",
				$target_id
			);
		}

		return $this->db->get_results( $query );
	}

	/**
	 * Extract complete subgraph around a root entity up to max depth (Breadth-First Search).
	 *
	 * Generates graph clusters for visualization, API consumption, and LLM narrative enrichment.
	 *
	 * @param int $root_entity_id Starting node.
	 * @param int $max_depth      Traversal depth (1 or 2 recommended). Default 1.
	 * @return array{root_id: int, nodes: array<int, mixed>, edges: array<int, mixed>}
	 */
	public function get_subgraph( int $root_entity_id, int $max_depth = 1 ): array {
		$t_rel = $this->db->get_table( 'entity_relation' );
		$t_ent = $this->db->get_table( 'entity' );

		$visited_nodes = array( $root_entity_id => true );
		$queue         = array( array( 'id' => $root_entity_id, 'depth' => 0 ) );
		$collected_edges = array();
		$collected_nodes = array();

		// Fetch root node
		$root = $this->db->get_row( $this->db->prepare( "SELECT id, uuid, entity_type, name, slug FROM `{$t_ent}` WHERE id = %d", $root_entity_id ) );
		if ( $root ) {
			$collected_nodes[ $root_entity_id ] = (array) $root;
		}

		while ( ! empty( $queue ) ) {
			$current = array_shift( $queue );
			$curr_id = $current['id'];
			$curr_depth = $current['depth'];

			if ( $curr_depth >= $max_depth ) {
				continue;
			}

			// Fetch connected edges (both directions)
			$edges = $this->db->get_results(
				$this->db->prepare(
					"SELECT id, source_entity_id, target_entity_id, relation_type, weight
					 FROM `{$t_rel}`
					 WHERE source_entity_id = %d OR target_entity_id = %d",
					$curr_id,
					$curr_id
				)
			);

			foreach ( $edges as $edge ) {
				$edge_id = (int) $edge['id'];
				$src     = (int) $edge['source_entity_id'];
				$tgt     = (int) $edge['target_entity_id'];

				$collected_edges[ $edge_id ] = $edge;

				$next_id = ( $src === $curr_id ) ? $tgt : $src;

				if ( ! isset( $visited_nodes[ $next_id ] ) ) {
					$visited_nodes[ $next_id ] = true;

					$node = $this->db->get_row(
						$this->db->prepare( "SELECT id, uuid, entity_type, name, slug FROM `{$t_ent}` WHERE id = %d", $next_id )
					);

					if ( $node ) {
						$collected_nodes[ $next_id ] = (array) $node;
						$queue[] = array( 'id' => $next_id, 'depth' => $curr_depth + 1 );
					}
				}
			}
		}

		return array(
			'root_id' => $root_entity_id,
			'nodes'   => array_values( $collected_nodes ),
			'edges'   => array_values( $collected_edges ),
		);
	}
}
