<?php
/**
 * Zero-Cost Batch Semantic & Vector Indexer.
 *
 * Processes Knowledge Graph entities in streaming chunks, generates dense
 * vector embeddings locally with zero memory leakage, and stores vectors
 * into ake_entity.ai_attributes.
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
 * Class SemanticIndexer
 */
class SemanticIndexer {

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
	 * Embedding driver.
	 *
	 * @var EmbeddingProviderInterface
	 */
	private EmbeddingProviderInterface $driver;

	/**
	 * Constructor.
	 *
	 * @param DatabaseInterface                $db     Database layer.
	 * @param LoggerInterface                  $logger Logger.
	 * @param EmbeddingProviderInterface|null  $driver Optional driver (default LocalTfIdfEmbeddingDriver).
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
	 * Run batch indexing across all published entities.
	 *
	 * @param int            $chunk_size  Rows per chunk (default 200).
	 * @param bool           $reindex_all Whether to re-index entities that already possess vectors.
	 * @param callable|null  $progress_cb Progress callback: fn(int $indexed, int $total).
	 * @return array{indexed: int, skipped: int, duration_seconds: float, model: string}
	 */
	public function index_all( int $chunk_size = 200, bool $reindex_all = false, ?callable $progress_cb = null ): array {
		$t_entity   = $this->db->get_table( 'entity' );
		$start_time = microtime( true );

		if ( ! $this->db->table_exists( $t_entity ) ) {
			return array(
				'indexed'          => 0,
				'skipped'          => 0,
				'duration_seconds' => 0.0,
				'model'            => $this->driver->get_name(),
			);
		}

		$last_id = 0;
		$indexed = 0;
		$skipped = 0;

		$this->logger->info(
			sprintf( 'Commencing batch semantic indexing (Driver: %s, Chunk: %d)', $this->driver->get_name(), $chunk_size )
		);

		while ( true ) {
			$sql = "SELECT id, name, entity_type, description, metadata, ai_attributes FROM `{$t_entity}` WHERE id > {$last_id} ORDER BY id ASC LIMIT {$chunk_size}";
			$chunk = $this->db->get_results( $sql );

			if ( empty( $chunk ) ) {
				break;
			}

			foreach ( $chunk as $row ) {
				$last_id = (int) $row['id'];

				// Check if already indexed with current model
				if ( ! $reindex_all && ! empty( $row['ai_attributes'] ) ) {
					$existing = json_decode( (string) $row['ai_attributes'], true );
					if ( is_array( $existing ) && isset( $existing['vector'] ) && ( $existing['model'] ?? '' ) === $this->driver->get_name() ) {
						$skipped++;
						continue;
					}
				}

				// Build text representation: name + type + description
				$text_parts = array(
					(string) $row['name'],
					(string) $row['entity_type'],
					(string) ( $row['description'] ?? '' ),
				);
				$corpus = implode( ' ', array_filter( $text_parts ) );

				$vector = $this->driver->embed( $corpus );

				$ai_data = array(
					'vector'     => $vector,
					'model'      => $this->driver->get_name(),
					'dimensions' => $this->driver->get_dimensions(),
					'indexed_at' => gmdate( 'Y-m-d H:i:s' ),
				);

				$this->db->update(
					$t_entity,
					array( 'ai_attributes' => wp_json_encode( $ai_data ) ),
					array( 'id' => (int) $row['id'] )
				);

				$indexed++;
			}

			if ( null !== $progress_cb ) {
				$progress_cb( $indexed, $indexed + $skipped );
			}

			if ( count( $chunk ) < $chunk_size ) {
				break;
			}
		}

		$duration = round( microtime( true ) - $start_time, 2 );

		$this->logger->info(
			sprintf( 'Semantic indexing completed: %d indexed, %d skipped in %ss', $indexed, $skipped, $duration )
		);

		return array(
			'indexed'          => $indexed,
			'skipped'          => $skipped,
			'duration_seconds' => $duration,
			'model'            => $this->driver->get_name(),
		);
	}

	/**
	 * Get statistics on vector indexing coverage.
	 *
	 * @return array{total_entities: int, indexed_entities: int, coverage_pct: float}
	 */
	public function get_stats(): array {
		$t_entity = $this->db->get_table( 'entity' );
		if ( ! $this->db->table_exists( $t_entity ) ) {
			return array(
				'total_entities'   => 0,
				'indexed_entities' => 0,
				'coverage_pct'     => 0.0,
			);
		}

		$total_rows = (int) ( $this->db->get_var( "SELECT COUNT(*) FROM `{$t_entity}`" ) ?? 0 );
		$indexed_rows = (int) ( $this->db->get_var( "SELECT COUNT(*) FROM `{$t_entity}` WHERE ai_attributes IS NOT NULL AND ai_attributes != ''" ) ?? 0 );

		$pct = $total_rows > 0 ? round( ( $indexed_rows / $total_rows ) * 100, 1 ) : 0.0;

		return array(
			'total_entities'   => $total_rows,
			'indexed_entities' => $indexed_rows,
			'coverage_pct'     => $pct,
		);
	}
}
