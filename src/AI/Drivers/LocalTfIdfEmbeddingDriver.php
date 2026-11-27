<?php
/**
 * 100% Free, Zero-Cost Local Subword TF-IDF Embedding Driver.
 *
 * Generates dense, normalized vector representations in pure PHP 8.1+ using
 * character n-gram hashing and term-frequency scaling. Operates entirely locally
 * with ZERO external API calls, zero dependencies, and zero runtime cost.
 *
 * @package           AKE
 * @subpackage        AKE\AI\Drivers
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\AI\Drivers;

use AKE\AI\Contracts\EmbeddingProviderInterface;

/**
 * Class LocalTfIdfEmbeddingDriver
 */
class LocalTfIdfEmbeddingDriver implements EmbeddingProviderInterface {

	/**
	 * Target vector dimensions (default 128).
	 *
	 * @var int
	 */
	private int $dimensions;

	/**
	 * Constructor.
	 *
	 * @param int $dimensions Vector dimensionality (e.g. 64, 128, 256).
	 */
	public function __construct( int $dimensions = 128 ) {
		$this->dimensions = max( 16, min( 1024, $dimensions ) );
	}

	/**
	 * Convert text into an L2-normalized dense vector.
	 *
	 * @param string $text Text to embed.
	 * @return array<int, float> Normalized vector.
	 */
	public function embed( string $text ): array {
		$clean = mb_strtolower( trim( $text ), 'UTF-8' );
		if ( empty( $clean ) ) {
			return array_fill( 0, $this->dimensions, 0.0 );
		}

		$vector = array_fill( 0, $this->dimensions, 0.0 );

		// 1. Word tokenization
		$words = preg_split( '/[\s\p{P}]+/u', $clean, -1, PREG_SPLIT_NO_EMPTY ) ?: array();
		$tf    = array();

		foreach ( $words as $word ) {
			$tf[ $word ] = ( $tf[ $word ] ?? 0 ) + 1;

			// 2. Character 3-gram subwords for morphological and vernacular robustness
			$len = mb_strlen( $word, 'UTF-8' );
			if ( $len >= 3 ) {
				for ( $i = 0; $i <= $len - 3; $i++ ) {
					$trigram        = mb_substr( $word, $i, 3, 'UTF-8' );
					$tf[ $trigram ] = ( $tf[ $trigram ] ?? 0 ) + 0.5;
				}
			}
		}

		// 3. Feature hashing into fixed dimensional vector
		foreach ( $tf as $feature => $count ) {
			$hash   = crc32( (string) $feature );
			$index  = abs( $hash ) % $this->dimensions;
			$weight = log( 1.0 + (float) $count );

			// Alternate sign based on secondary hash bit to reduce bucket collisions
			$sign = ( $hash & 0x10000 ) ? 1.0 : -1.0;
			$vector[ $index ] += $sign * $weight;
		}

		// 4. L2 Normalization: ||v|| = 1.0 (so dot product equals cosine similarity)
		$sum_sq = 0.0;
		foreach ( $vector as $val ) {
			$sum_sq += $val * $val;
		}

		$norm = sqrt( $sum_sq );
		if ( $norm > 0.000001 ) {
			foreach ( $vector as $i => $val ) {
				$vector[ $i ] = round( $val / $norm, 6 );
			}
		}

		return $vector;
	}

	/**
	 * Get dimensions.
	 *
	 * @return int
	 */
	public function get_dimensions(): int {
		return $this->dimensions;
	}

	/**
	 * Get provider name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'local-subword-tfidf-' . $this->dimensions;
	}
}
