<?php
/**
 * Embedding Provider Contract.
 *
 * Defines the contract for text-to-vector embedding drivers, supporting
 * 100% free local mathematical drivers, self-hosted Ollama models, and external providers.
 *
 * @package           AKE
 * @subpackage        AKE\AI\Contracts
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\AI\Contracts;

/**
 * Interface EmbeddingProviderInterface
 */
interface EmbeddingProviderInterface {

	/**
	 * Convert text into a dense floating-point vector representation.
	 *
	 * @param string $text Input text.
	 * @return array<int, float> Normalized vector.
	 */
	public function embed( string $text ): array;

	/**
	 * Get the dimensionality of the generated vectors.
	 *
	 * @return int Vector dimensions (e.g. 128, 384, 768).
	 */
	public function get_dimensions(): int;

	/**
	 * Get the unique provider identifier.
	 *
	 * @return string Provider name (e.g. 'local-subword-tfidf', 'local-ollama').
	 */
	public function get_name(): string;
}
