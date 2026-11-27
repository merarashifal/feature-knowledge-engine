<?php
/**
 * Zero-Cost Knowledge Graph Narrative & AI Report Engine.
 *
 * Traverses directed Knowledge Graph relationship clusters (deities, temples,
 * sacred rivers, planetary rulers, festivals) to generate rich, coherent
 * astrological and cultural narratives with ZERO external LLM operating cost.
 *
 * @package           AKE
 * @subpackage        AKE\AI
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\AI;

use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;
use AKE\Graph\RelationManager;
use InvalidArgumentException;

/**
 * Class GraphNarrativeEngine
 */
class GraphNarrativeEngine {

	/**
	 * Database adapter.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Logger.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Relation manager for BFS graph traversals.
	 *
	 * @var RelationManager
	 */
	private RelationManager $relation_mgr;

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface $db     Database layer.
	 * @param LoggerInterface   $logger Logger.
	 */
	public function __construct( DatabaseInterface $db, LoggerInterface $logger ) {
		$this->db           = $db;
		$this->logger       = $logger;
		$this->relation_mgr = new RelationManager( $db, $logger );
	}

	/**
	 * Generate an automated narrative report for an entity.
	 *
	 * @param int|string $entity_id_or_slug Entity ID or slug.
	 * @param string     $style             Narrative style: 'astrological', 'pilgrimage', or 'cultural'.
	 * @param int        $depth             Graph exploration depth (1 or 2).
	 * @return array<string, mixed>
	 * @throws InvalidArgumentException
	 */
	public function generate_narrative( int|string $entity_id_or_slug, string $style = 'astrological', int $depth = 1 ): array {
		$t_entity = $this->db->get_table( 'entity' );

		// Resolve entity
		if ( is_numeric( $entity_id_or_slug ) ) {
			$sql = "SELECT * FROM `{$t_entity}` WHERE id = " . (int) $entity_id_or_slug . ' LIMIT 1';
		} else {
			$escaped = addslashes( (string) $entity_id_or_slug );
			$sql     = "SELECT * FROM `{$t_entity}` WHERE slug = '{$escaped}' OR uuid = '{$escaped}' LIMIT 1";
		}

		$rows = $this->db->get_results( $sql );
		if ( empty( $rows ) ) {
			throw new InvalidArgumentException( "Entity '{$entity_id_or_slug}' not found." );
		}

		$entity    = $rows[0];
		$entity_id = (int) $entity['id'];

		// 1. Extract connected BFS subgraph cluster
		$subgraph = $this->relation_mgr->get_subgraph( $entity_id, max( 1, min( 2, $depth ) ) );

		// 2. Classify connected nodes by entity type
		$nodes_by_type = array();
		foreach ( $subgraph['nodes'] as $node ) {
			if ( (int) $node['id'] === $entity_id ) {
				continue;
			}
			$type = (string) $node['entity_type'];
			if ( ! isset( $nodes_by_type[ $type ] ) ) {
				$nodes_by_type[ $type ] = array();
			}
			$nodes_by_type[ $type ][] = $node;
		}

		// 3. Synthesize style-specific narrative
		$narrative = '';
		$title     = '';

		switch ( $style ) {
			case 'pilgrimage':
				$title     = sprintf( 'Sacred Pilgrimage & Spiritual Circuit of %s', $entity['name'] );
				$narrative = $this->synthesize_pilgrimage_narrative( $entity, $nodes_by_type );
				break;

			case 'cultural':
				$title     = sprintf( 'Cultural Heritage & Historical Lineage of %s', $entity['name'] );
				$narrative = $this->synthesize_cultural_narrative( $entity, $nodes_by_type );
				break;

			case 'astrological':
			default:
				$title     = sprintf( 'Astrological Significance & Cosmic Energy of %s', $entity['name'] );
				$narrative = $this->synthesize_astrological_narrative( $entity, $nodes_by_type );
				break;
		}

		return array(
			'title'             => $title,
			'style'             => $style,
			'entity'            => array(
				'id'          => $entity_id,
				'name'        => (string) $entity['name'],
				'entity_type' => (string) $entity['entity_type'],
				'slug'        => (string) $entity['slug'],
				'summary'     => (string) ( $entity['description'] ?? '' ),
			),
			'narrative_summary' => $narrative,
			'connected_network' => array(
				'total_nodes' => count( $subgraph['nodes'] ),
				'total_edges' => count( $subgraph['edges'] ),
				'categories'  => array_map( 'count', $nodes_by_type ),
			),
			'raw_cluster'       => $subgraph,
		);
	}

	/**
	 * Synthesize Astrological narrative.
	 *
	 * @param array<string, mixed>                     $entity        Target node.
	 * @param array<string, array<int, array<string, mixed>>> $nodes_by_type Connected nodes.
	 * @return string
	 */
	private function synthesize_astrological_narrative( array $entity, array $nodes_by_type ): string {
		$name = (string) $entity['name'];
		$type = ucwords( str_replace( '_', ' ', (string) $entity['entity_type'] ) );

		$paras   = array();
		$paras[] = sprintf(
			'%s is recognized as a vital center of cosmic and spiritual resonance, classified as a %s in the sacred Vedic geography.',
			$name,
			$type
		);

		if ( ! empty( $nodes_by_type['deity'] ) ) {
			$deity_names = array_column( $nodes_by_type['deity'], 'name' );
			$paras[]     = sprintf(
				'In astrological lore, this site is deeply consecrated to %s. Devotional connection with this site is traditionally associated with mitigating malefic planetary influences and invoking auspicious celestial vibrations.',
				implode( ', ', $deity_names )
			);
		}

		if ( ! empty( $nodes_by_type['festival'] ) ) {
			$fest_names = array_column( $nodes_by_type['festival'], 'name' );
			$paras[]    = sprintf(
				'Cosmic energy peaks during the celebration of %s, when planetary alignments and solar transitions (Sankranti) magnify the spiritual efficacy of observances and rituals conducted here.',
				implode( ', ', $fest_names )
			);
		}

		if ( ! empty( $nodes_by_type['river'] ) ) {
			$river_names = array_column( $nodes_by_type['river'], 'name' );
			$paras[]     = sprintf(
				'The proximity of the sacred waters of %s imbues the region with deep purification potential, harmonizing water-element energies and lunar tides according to Vedic Panchang principles.',
				implode( ', ', $river_names )
			);
		}

		return implode( "\n\n", $paras );
	}

	/**
	 * Synthesize Pilgrimage narrative.
	 *
	 * @param array<string, mixed>                     $entity        Target node.
	 * @param array<string, array<int, array<string, mixed>>> $nodes_by_type Connected nodes.
	 * @return string
	 */
	private function synthesize_pilgrimage_narrative( array $entity, array $nodes_by_type ): string {
		$name    = (string) $entity['name'];
		$paras   = array();
		$paras[] = sprintf(
			'The pilgrimage to %s represents one of the revered milestones for seekers traversing traditional spiritual circuits.',
			$name
		);

		if ( ! empty( $nodes_by_type['ghat'] ) || ! empty( $nodes_by_type['river'] ) ) {
			$water_features = array_merge(
				array_column( $nodes_by_type['ghat'] ?? array(), 'name' ),
				array_column( $nodes_by_type['river'] ?? array(), 'name' )
			);
			$paras[] = sprintf(
				'Pilgrims traditionally begin their journey by taking holy ablution at %s before paying homage at the main sanctum.',
				implode( ' and ', $water_features )
			);
		}

		if ( ! empty( $nodes_by_type['temple'] ) ) {
			$temple_names = array_column( $nodes_by_type['temple'], 'name' );
			$paras[]      = sprintf(
				'Nearby temples that form an integral part of this sacred circumambulation (Parikrama) include %s.',
				implode( ', ', $temple_names )
			);
		}

		return implode( "\n\n", $paras );
	}

	/**
	 * Synthesize Cultural narrative.
	 *
	 * @param array<string, mixed>                     $entity        Target node.
	 * @param array<string, array<int, array<string, mixed>>> $nodes_by_type Connected nodes.
	 * @return string
	 */
	private function synthesize_cultural_narrative( array $entity, array $nodes_by_type ): string {
		$name    = (string) $entity['name'];
		$paras   = array();
		$paras[] = sprintf(
			'From an architectural and historical perspective, %s stands as a testament to centuries of continuous cultural veneration and indigenous architectural mastery.',
			$name
		);

		if ( ! empty( $nodes_by_type['saint'] ) ) {
			$saint_names = array_column( $nodes_by_type['saint'], 'name' );
			$paras[]     = sprintf(
				'Historical chronicles record the presence and teachings of revered saints such as %s, whose compositions and philosophical treatises permanently enriched the local traditions.',
				implode( ', ', $saint_names )
			);
		}

		if ( ! empty( $nodes_by_type['observatory'] ) ) {
			$paras[] = 'The region also hosted early astronomical instruments and observatories, bridging traditional Vedic cosmic geometry with classical sky observation.';
		}

		return implode( "\n\n", $paras );
	}
}
