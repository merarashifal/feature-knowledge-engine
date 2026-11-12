<?php
/**
 * Knowledge Graph Entity Classification and Relationship Taxonomy.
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
 * Class Category
 *
 * Universal classification taxonomy managing entity types and graph relationship types.
 */
class Category {

	/**
	 * Canonical entity types for the Antarman Knowledge Graph.
	 *
	 * @var array<string, string>
	 */
	public const ENTITY_TYPES = array(
		'temple'           => 'Temples & Mandirs',
		'deity'            => 'Deities & Divine Personas',
		'festival'         => 'Festivals & Utsavs',
		'saint'            => 'Saints, Rishis & Gurus',
		'historical_place' => 'Historical Places & Monuments',
		'tourism'          => 'Tourism & Heritage Sites',
		'unesco'           => 'UNESCO World Heritage Sites',
		'ghat'             => 'Sacred Ghats & Riverbanks',
		'mountain'         => 'Sacred Mountains, Hills & Peaks',
		'lake'             => 'Lakes, Kunds & Water Bodies',
		'river'            => 'Sacred Rivers & Confluences (Sangam)',
		'ashram'           => 'Ashrams, Mathas & Spiritual Centers',
		'observatory'      => 'Astronomical Observatories & Vedhshalas',
		'pilgrimage'       => 'Pilgrimage Circuits & Yatras',
	);

	/**
	 * Canonical relationship types between entities.
	 *
	 * @var array<string, string>
	 */
	public const RELATION_TYPES = array(
		'located_in'      => 'Located in / Geospatial Containment',
		'dedicated_to'    => 'Dedicated to / Presiding Deity',
		'celebrates'      => 'Celebrates / Associated Festival',
		'visited_by'      => 'Visited or Founded by Saint/Guru',
		'flows_through'   => 'Flows through / Confluence with',
		'situated_on'     => 'Situated on Mountain / Riverbank',
		'associated_with' => 'Associated with Historical or Spiritual Lore',
		'part_of'         => 'Part of Circuit / Pilgrimage Network',
		'origin_of'       => 'Origin / Source Point of',
	);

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
	 * Retrieve all supported entity types.
	 *
	 * @return array<string, string>
	 */
	public static function get_entity_types(): array {
		return self::ENTITY_TYPES;
	}

	/**
	 * Retrieve all supported relationship types.
	 *
	 * @return array<string, string>
	 */
	public static function get_relation_types(): array {
		return self::RELATION_TYPES;
	}

	/**
	 * Create an entity record in the knowledge graph.
	 *
	 * @param string               $entity_type   Valid entity type key.
	 * @param string               $name          Entity title.
	 * @param string               $slug          Unique slug.
	 * @param int|null             $place_id      Optional linked place ID.
	 * @param string               $description   Detailed text.
	 * @param array<string, mixed> $metadata      Arbitrary structured attributes.
	 * @param array<string, mixed> $ai_attributes AI tags, semantic embeddings, summaries.
	 * @return array{id: int, uuid: string}|false
	 */
	public function create_entity(
		string $entity_type,
		string $name,
		string $slug,
		?int $place_id = null,
		string $description = '',
		array $metadata = array(),
		array $ai_attributes = array()
	): array|false {
		global $wpdb;

		$uuid  = Utils::generate_uuid4();
		$table = $this->db->get_table( 'entity' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'uuid'          => $uuid,
				'entity_type'   => sanitize_key( $entity_type ),
				'name'          => sanitize_text_field( $name ),
				'slug'          => sanitize_title( $slug ),
				'place_id'      => $place_id,
				'description'   => $description,
				'metadata'      => ! empty( $metadata ) ? wp_json_encode( $metadata ) : null,
				'ai_attributes' => ! empty( $ai_attributes ) ? wp_json_encode( $ai_attributes ) : null,
				'status'        => 'published',
				'created_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return false;
		}

		return array(
			'id'   => (int) $wpdb->insert_id,
			'uuid' => $uuid,
		);
	}

	/**
	 * Connect two entities with a typed directed relation edge.
	 *
	 * @param int                  $source_id     Source entity ID.
	 * @param int                  $target_id     Target entity ID.
	 * @param string               $relation_type Relation type key.
	 * @param float                $weight        Relationship affinity/weight (0.01 - 100.0).
	 * @param array<string, mixed> $metadata      Edge properties.
	 * @return int|false Relationship ID.
	 */
	public function link_entities( int $source_id, int $target_id, string $relation_type, float $weight = 1.0, array $metadata = array() ): int|false {
		global $wpdb;

		$table = $this->db->get_table( 'entity_relation' );

		$inserted = $wpdb->insert(
			$table,
			array(
				'source_entity_id' => $source_id,
				'target_entity_id' => $target_id,
				'relation_type'    => sanitize_key( $relation_type ),
				'weight'           => $weight,
				'metadata'         => ! empty( $metadata ) ? wp_json_encode( $metadata ) : null,
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%d', '%d', '%s', '%f', '%s', '%s' )
		);

		return false !== $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * Get connected entities for a source entity.
	 *
	 * @param int         $entity_id     Source entity ID.
	 * @param string|null $relation_type Optional filter.
	 * @return array<int, object>
	 */
	public function get_related_entities( int $entity_id, ?string $relation_type = null ): array {
		global $wpdb;

		$t_rel = $this->db->get_table( 'entity_relation' );
		$t_ent = $this->db->get_table( 'entity' );

		if ( $relation_type ) {
			$query = $wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT e.id, e.uuid, e.entity_type, e.name, e.slug, r.relation_type, r.weight
				 FROM {$t_rel} r
				 INNER JOIN {$t_ent} e ON r.target_entity_id = e.id
				 WHERE r.source_entity_id = %d AND r.relation_type = %s
				 ORDER BY r.weight DESC, e.name ASC",
				$entity_id,
				$relation_type
			);
		} else {
			$query = $wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				"SELECT e.id, e.uuid, e.entity_type, e.name, e.slug, r.relation_type, r.weight
				 FROM {$t_rel} r
				 INNER JOIN {$t_ent} e ON r.target_entity_id = e.id
				 WHERE r.source_entity_id = %d
				 ORDER BY r.weight DESC, e.name ASC",
				$entity_id
			);
		}

		return $wpdb->get_results( $query ) ?? array();
	}
}
