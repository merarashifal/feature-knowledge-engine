<?php
/**
 * Multilingual Vernacular Script & Alias Manager.
 *
 * Manages native scripts (Devanagari, Tamil, Telugu, Kannada, Bengali, Gujarati, Sanskrit)
 * and colloquial/historic aliases for places and Knowledge Graph entities.
 *
 * @package           AKE
 * @subpackage        AKE\Graph
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\Graph;

use AKE\Contracts\DatabaseInterface;
use AKE\Contracts\LoggerInterface;

/**
 * Class AliasManager
 */
class AliasManager {

	/**
	 * Supported vernacular languages catalog.
	 *
	 * @var array<string, string>
	 */
	public const LANGUAGES = array(
		'hi' => 'Hindi (हिन्दी / Devanagari)',
		'sa' => 'Sanskrit (संस्कृतम् / Devanagari)',
		'mr' => 'Marathi (मराठी / Devanagari)',
		'ta' => 'Tamil (தமிழ்)',
		'te' => 'Telugu (తెలుగు)',
		'kn' => 'Kannada (ಕನ್ನಡ)',
		'ml' => 'Malayalam (മലയാളം)',
		'bn' => 'Bengali (বাংলা)',
		'gu' => 'Gujarati (ગુજરાતી)',
		'pa' => 'Punjabi (ਪੰਜਾਬੀ / Gurmukhi)',
		'or' => 'Odia (ଓଡ଼ିଆ)',
		'ur' => 'Urdu (اردو)',
		'en' => 'English / Romanized',
	);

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
	 * Add an alias to a place.
	 *
	 * @param int    $place_id      Place ID.
	 * @param string $language_code 2-letter ISO language code (e.g. 'hi', 'sa', 'ta').
	 * @param string $alias         Native text string.
	 * @param bool   $is_preferred  Official preferred vernacular name. Default false.
	 * @param bool   $is_historic   Historic name. Default false.
	 * @return int Inserted alias ID.
	 */
	public function add_place_alias( int $place_id, string $language_code, string $alias, bool $is_preferred = false, bool $is_historic = false ): int {
		$t_alias = $this->db->get_table( 'place_alias' );

		$inserted = $this->db->insert(
			$t_alias,
			array(
				'place_id'      => $place_id,
				'language_code' => strtolower( trim( $language_code ) ),
				'alias'         => trim( $alias ),
				'is_preferred'  => $is_preferred ? 1 : 0,
				'is_historic'   => $is_historic ? 1 : 0,
				'created_at'    => gmdate( 'Y-m-d H:i:s' ),
			)
		);

		return (int) $inserted;
	}

	/**
	 * Get all vernacular aliases for a place.
	 *
	 * @param int $place_id Place ID.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_place_aliases( int $place_id ): array {
		$t_alias = $this->db->get_table( 'place_alias' );
		$query   = $this->db->prepare(
			"SELECT id, language_code, alias, is_preferred, is_historic FROM `{$t_alias}` WHERE place_id = %d ORDER BY is_preferred DESC, id ASC",
			$place_id
		);

		return $this->db->get_results( $query );
	}

	/**
	 * Search places by exact or partial vernacular text.
	 *
	 * Example: Search by "उज्जैन" or "काशी" or "மதுரை".
	 *
	 * @param string      $vernacular_query Native script search query.
	 * @param string|null $language_code    Optional language code filter.
	 * @param int         $limit            Max results. Default 20.
	 * @return array<int, array<string, mixed>>
	 */
	public function search_by_alias( string $vernacular_query, ?string $language_code = null, int $limit = 20 ): array {
		$t_alias = $this->db->get_table( 'place_alias' );
		$t_place = $this->db->get_table( 'place' );

		$like = '%' . trim( $vernacular_query ) . '%';

		if ( null !== $language_code ) {
			$query = $this->db->prepare(
				"SELECT p.id, p.uuid, p.name, p.asciiname, p.latitude, p.longitude, a.language_code, a.alias, a.is_preferred
				 FROM `{$t_alias}` a
				 JOIN `{$t_place}` p ON a.place_id = p.id
				 WHERE a.alias LIKE %s AND a.language_code = %s
				 LIMIT %d",
				$like,
				strtolower( trim( $language_code ) ),
				$limit
			);
		} else {
			$query = $this->db->prepare(
				"SELECT p.id, p.uuid, p.name, p.asciiname, p.latitude, p.longitude, a.language_code, a.alias, a.is_preferred
				 FROM `{$t_alias}` a
				 JOIN `{$t_place}` p ON a.place_id = p.id
				 WHERE a.alias LIKE %s
				 LIMIT %d",
				$like,
				$limit
			);
		}

		return $this->db->get_results( $query );
	}
}
