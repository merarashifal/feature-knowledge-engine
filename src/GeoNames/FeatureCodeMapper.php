<?php
/**
 * GeoNames Feature Code Mapper & Knowledge Graph Entity Classifier.
 *
 * Maps GeoNames Feature Class ('P', 'S', 'H', 'T', 'L') and Feature Codes
 * to clean place types and automatically identifies spiritual, cultural, and
 * astronomical entities for projection into the Antarman Knowledge Graph.
 *
 * @package           AKE
 * @subpackage        AKE\GeoNames
 * @author            Antarman Technologies
 * @license           GPL-2.0-or-later
 */

declare(strict_types=1);

namespace AKE\GeoNames;

/**
 * Class FeatureCodeMapper
 */
class FeatureCodeMapper {

	/**
	 * Map of GeoNames Feature Code to standardized place_type.
	 *
	 * @var array<string, string>
	 */
	private static array $place_type_map = array(
		// Populated places (P)
		'PPL'   => 'village',
		'PPLA'  => 'state_capital',
		'PPLA2' => 'district_headquarters',
		'PPLA3' => 'subdistrict_headquarters',
		'PPLA4' => 'taluka_headquarters',
		'PPLC'  => 'national_capital',
		'PPLF'  => 'farm_village',
		'PPLG'  => 'seat_of_government',
		'PPLL'  => 'populated_locality',
		'PPLR'  => 'religious_community',
		'PPLS'  => 'settlement_cluster',
		'PPLW'  => 'destroyed_place',
		'PPLX'  => 'urban_subdivision',
		'STLMT' => 'settlement',

		// Sacred & Cultural Structures (S)
		'TPL'   => 'temple',
		'MSTY'  => 'monastery_ashram',
		'SHRN'  => 'shrine',
		'CH'    => 'church',
		'MSQ'   => 'mosque',
		'PGDA'  => 'pagoda',
		'HSTS'  => 'historical_site',
		'MNMT'  => 'monument',
		'RUIN'  => 'ancient_ruins',
		'OBS'   => 'observatory',
		'GHAT'  => 'sacred_ghat',

		// Hydrographic Sacred Waters (H)
		'STM'   => 'river',
		'STMA'  => 'river_anabranch',
		'LK'    => 'lake',
		'LKS'   => 'sacred_kunds',
		'WTR'   => 'waterbody',
		'CNFL'  => 'confluence_sangam',
		'SPNG'  => 'sacred_spring',
		'WTRS'  => 'waterfall',

		// Hypsographic Mountains & Caves (T)
		'MT'    => 'sacred_mountain',
		'MTS'   => 'mountain_range',
		'PK'    => 'sacred_peak',
		'HLL'   => 'sacred_hill',
		'CAVE'  => 'sacred_cave',
		'PASS'  => 'mountain_pass',
		'VAL'   => 'valley',
	);

	/**
	 * Map of Feature Codes that auto-project into ake_entity.
	 *
	 * Value specifies the target entity_type in the Knowledge Graph.
	 *
	 * @var array<string, string>
	 */
	private static array $entity_projection_map = array(
		'TPL'   => 'temple',
		'MSTY'  => 'ashram',
		'SHRN'  => 'pilgrimage',
		'PGDA'  => 'temple',
		'HSTS'  => 'historical_place',
		'MNMT'  => 'historical_place',
		'OBS'   => 'observatory',
		'GHAT'  => 'ghat',
		'STM'   => 'river',
		'CNFL'  => 'river',
		'LK'    => 'lake',
		'LKS'   => 'lake',
		'MT'    => 'mountain',
		'PK'    => 'mountain',
		'HLL'   => 'mountain',
		'CAVE'  => 'pilgrimage',
	);

	/**
	 * Resolve human-readable place_type from GeoNames feature class and code.
	 *
	 * @param string $feature_class E.g. 'P', 'S', 'H', 'T'.
	 * @param string $feature_code  E.g. 'PPL', 'TPL', 'STM'.
	 * @return string Standardized place type.
	 */
	public static function resolve_place_type( string $feature_class, string $feature_code ): string {
		$code = strtoupper( trim( $feature_code ) );

		if ( isset( self::$place_type_map[ $code ] ) ) {
			return self::$place_type_map[ $code ];
		}

		return match ( strtoupper( trim( $feature_class ) ) ) {
			'P'     => 'populated_place',
			'S'     => 'structure',
			'H'     => 'hydrographic_feature',
			'T'     => 'hypsographic_feature',
			'L'     => 'area_region',
			'A'     => 'administrative_division',
			default => 'geographic_feature',
		};
	}

	/**
	 * Determine if this GeoNames feature should automatically project into the Knowledge Graph (ake_entity).
	 *
	 * @param string $feature_class Feature class.
	 * @param string $feature_code  Feature code.
	 * @return string|null Entity type string (e.g. 'temple', 'river', 'mountain') or null if regular place.
	 */
	public static function resolve_entity_type( string $feature_class, string $feature_code ): ?string {
		$code = strtoupper( trim( $feature_code ) );
		return self::$entity_projection_map[ $code ] ?? null;
	}
}
