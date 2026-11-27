<?php
/**
 * Mathematical Vector & Semantic Search Engine.
 *
 * Performs cosine similarity search across Knowledge Graph entities directly in
 * PHP and MySQL with ZERO external vector database or API dependencies.
 *
 * @package           AKE
 * @subpackage        AKE\AI
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\AI;

use AKE\AI\Contracts\EmbeddingProviderInterface;
use AKE\AI\Drivers\LocalTfIdfEmbeddingDriver;
use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;

/**
 * Class VectorSearchEngine
 */
class VectorSearchEngine {

	/**
	 * Database adapter.
	 *
	 * @var DatabaseInterface
	 */
	private DatabaseInterface $db;

	/**
	 * Embedding driver.
	 *
	 * @var EmbeddingProviderInterface
	 */
	private EmbeddingProviderInterface $driver;

	/**
	 * Logger.
	 *
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface                $db     Database layer.
	 * @param LoggerInterface                  $logger Logger.
	 * @param EmbeddingProviderInterface|null  $driver Optional embedding driver (default LocalTfIdfEmbeddingDriver).
	 */
	public function __construct(
		DatabaseInterface $db,
		LoggerInterface $logger,
		?EmbeddingProviderInterface $driver = null
	) {
		$this->db     = $db;
		$this->logger = $logger;
		$this->driver = $driver ?? new LocalTfIdfEmbeddingDriver( 128 );
	}

	/**
	 * Search entities using semantic vector similarity.
	 *
	 * @param string      $query       Natural language search query.
	 * @param string|null $entity_type Optional entity type filter (e.g. 'temple', 'river', 'deity').
	 * @param int         $limit       Max results to return (default 10).
	 * @param float       $min_score   Minimum cosine similarity threshold (default 0.05).
	 * @return array<int, array<string, mixed>> Ranked list of entities with similarity scores.
	 */
	public function search(
		string $query,
		?string $entity_type = null,
		int $limit = 10,
		float $min_score = 0.05
	): array {
		$clean_query = trim( $query );
		if ( empty( $clean_query ) ) {
			return array();
		}

		$t_entity = $this->db->get_table( 'entity' );
		if ( ! $this->db->table_exists( $t_entity ) ) {
			return array();
		}

		// 1. Generate query vector
		$query_vector = $this->driver->embed( $clean_query );

		// 2. Fetch candidate entities (hybrid retrieval: entities with vectors or keyword matches)
		$where_clauses = array( "status = 'published'" );
		if ( ! empty( $entity_type ) ) {
			$where_clauses[] = "entity_type = '" . addslashes( $entity_type ) . "'";
		}

		$where_sql = implode( ' AND ', $where_clauses );
		$sql       = "SELECT id, uuid, entity_type, name, slug, description, metadata, ai_attributes FROM `{$t_entity}` WHERE {$where_sql} LIMIT 500";
		$rows      = $this->db->get_results( $sql );

		if ( empty( $rows ) ) {
			return array();
		}

		$scored_results = array();

		foreach ( $rows as $row ) {
			$entity_vector = null;

			// Extract stored vector from ai_attributes
			if ( ! empty( $row['ai_attributes'] ) ) {
				$ai_data = json_decode( (string) $row['ai_attributes'], true );
				if ( is_array( $ai_data ) && isset( $ai_data['vector'] ) && is_array( $ai_data['vector'] ) ) {
					$entity_vector = $ai_data['vector'];
				}
			}

			// On-the-fly lazy embedding if not yet indexed
			if ( empty( $entity_vector ) ) {
				$text_to_embed = (string) $row['name'] . ' ' . (string) ( $row['description'] ?? '' );
				$entity_vector = $this->driver->embed( $text_to_embed );

				// Persist lazy vector back to DB asynchronously / quietly
				$new_ai_data = array(
					'vector'     => $entity_vector,
					'model'      => $this->driver->get_name(),
					'dimensions' => $this->driver->get_dimensions(),
					'indexed_at' => gmdate( 'Y-m-d H:i:s' ),
				);
				$this->db->update(
					$t_entity,
					array( 'ai_attributes' => wp_json_encode( $new_ai_data ) ),
					array( 'id' => (int) $row['id'] )
				);
			}

			// Calculate Cosine Similarity
			$similarity = $this->cosine_similarity( $query_vector, $entity_vector );

			if ( $similarity >= $min_score ) {
				$scored_results[] = array(
					'id'          => (int) $row['id'],
					'uuid'        => (string) $row['uuid'],
					'name'        => (string) $row['name'],
					'slug'        => (string) $row['slug'],
					'entity_type' => (string) $row['entity_type'],
					'description' => (string) ( $row['description'] ?? '' ),
					'metadata'    => ! empty( $row['metadata'] ) ? json_decode( (string) $row['metadata'], true ) : array(),
					'score'       => round( $similarity, 4 ),
				);
			}
		}

		// Sort by similarity descending
		usort( $scored_results, static function ( array $a, array $b ): int {
			return $b['score'] <=> $a['score'];
		} );

		return array_slice( $scored_results, 0, $limit );
	}

	/**
	 * Compute cosine similarity between two dense vectors.
	 *
	 * cos(theta) = (A . B) / (||A|| * ||B||)
	 *
	 * @param array<int, float> $vec_a First vector.
	 * @param array<int, float> $vec_b Second vector.
	 * @return float Cosine similarity score between -1.0 and 1.0 (typically 0.0 to 1.0 for TF-IDF).
	 */
	public function cosine_similarity( array $vec_a, array $vec_b ): float {
		$len = min( count( $vec_a ), count( $vec_b ) );
		if ( 0 === $len ) {
			return 0.0;
		}

		$dot_product = 0.0;
		$norm_a      = 0.0;
		$norm_b      = 0.0;

		for ( $i = 0; $i < $len; $i++ ) {
			$a = (float) $vec_a[ $i ];
			$b = (float) $vec_b[ $i ];

			$dot_product += $a * $b;
			$norm_a      += $a * $a;
			$norm_b      += $b * $b;
		}

		if ( $norm_a <= 0.0 || $norm_b <= 0.0 ) {
			return 0.0;
		}

		return $dot_product / ( sqrt( $norm_a ) * sqrt( $norm_b ) );
	}

	/**
	 * Get current embedding driver.
	 *
	 * @return EmbeddingProviderInterface
	 */
	public function get_driver(): EmbeddingProviderInterface {
		return $this->driver;
	}
}
