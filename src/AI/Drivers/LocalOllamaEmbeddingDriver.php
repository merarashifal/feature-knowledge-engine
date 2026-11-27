<?php
/**
 * Local Self-Hosted Ollama Embedding Driver.
 *
 * Connects to a free, self-hosted Ollama runner (http://localhost:11434)
 * on the user's VPS or server. Zero per-token API cost.
 *
 * @package           AKE
 * @subpackage        AKE\AI\Drivers
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\AI\Drivers;

use AKE\AI\Contracts\EmbeddingProviderInterface;
use RuntimeException;

/**
 * Class LocalOllamaEmbeddingDriver
 */
class LocalOllamaEmbeddingDriver implements EmbeddingProviderInterface {

	/**
	 * Ollama API endpoint.
	 *
	 * @var string
	 */
	private string $endpoint;

	/**
	 * Model name.
	 *
	 * @var string
	 */
	private string $model;

	/**
	 * Dimensions.
	 *
	 * @var int
	 */
	private int $dimensions;

	/**
	 * Constructor.
	 *
	 * @param string $endpoint Ollama URL (default 'http://localhost:11434').
	 * @param string $model    Model name (default 'nomic-embed-text').
	 * @param int    $dimensions Dimensions (default 384).
	 */
	public function __construct( string $endpoint = 'http://localhost:11434', string $model = 'nomic-embed-text', int $dimensions = 384 ) {
		$this->endpoint   = rtrim( $endpoint, '/' ) . '/api/embeddings';
		$this->model      = $model;
		$this->dimensions = $dimensions;
	}

	/**
	 * Generate vector embedding via local Ollama HTTP API.
	 *
	 * @param string $text Input text.
	 * @return array<int, float>
	 */
	public function embed( string $text ): array {
		$payload = json_encode( array(
			'model'  => $this->model,
			'prompt' => $text,
		) );

		$ch = curl_init( $this->endpoint );
		curl_setopt_array( $ch, array(
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $payload,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT        => 10,
			CURLOPT_HTTPHEADER     => array( 'Content-Type: application/json' ),
		) );

		$response = curl_exec( $ch );
		$status   = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
		curl_close( $ch );

		if ( 200 !== $status || empty( $response ) ) {
			// Fallback to empty vector if Ollama daemon is offline
			return array_fill( 0, $this->dimensions, 0.0 );
		}

		$decoded = json_decode( (string) $response, true );
		if ( isset( $decoded['embedding'] ) && is_array( $decoded['embedding'] ) ) {
			return $decoded['embedding'];
		}

		return array_fill( 0, $this->dimensions, 0.0 );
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
		return 'local-ollama-' . $this->model;
	}
}
