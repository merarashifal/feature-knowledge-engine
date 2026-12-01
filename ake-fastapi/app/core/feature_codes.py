"""GeoNames Feature Code Mapper & Strict Commercial Blacklist Filter.

Ensures private offices, IT companies (e.g. PointerSoft), sweet shops (e.g. Bikaner Sweet Shop),
and commercial hotels never pollute cultural/spiritual touchpoints or place searches.
"""

from typing import Optional

PLACE_TYPE_MAP: dict[str, str] = {
    # Populated places (P) — Country -> State -> Zila -> Taluka -> Village
    "PPLC": "national_capital",
    "PPLA": "state_capital",
    "PPLA2": "district_headquarters",
    "PPLA3": "subdistrict_headquarters",
    "PPLA4": "taluka_headquarters",
    "PPL": "city_town_village",
    "PPLF": "farm_village",
    "PPLG": "seat_of_government",
    "PPLL": "populated_locality",
    "PPLR": "religious_community",
    "PPLS": "settlement_cluster",
    "PPLW": "destroyed_place",
    "PPLX": "urban_subdivision",
    "STLMT": "settlement",
    # Sacred & Cultural Landmark Structures (S)
    "TPL": "temple",
    "MSTY": "ashram",
    "SHRN": "pilgrimage",
    "PGDA": "temple",
    "MSQ": "monument",
    "CH": "monument",
    "HSTS": "historical_place",
    "MNMT": "monument",
    "FT": "historical_place",
    "PAL": "historical_place",
    "GATE": "monument",
    "ARCH": "monument",
    "RUIN": "historical_place",
    "OBS": "observatory",
    "GHAT": "ghat",
    # Hydrographic Sacred Waters (H)
    "STM": "river",
    "STMA": "river",
    "CNFL": "river",
    "LK": "lake",
    "LKS": "lake",
    "SPNG": "pilgrimage",
    "WTRS": "pilgrimage",
    # Hypsographic Sacred Mountains & Caves (T)
    "MT": "mountain",
    "MTS": "mountain",
    "PK": "mountain",
    "HLL": "mountain",
    "CAVE": "pilgrimage",
}

# Explicit commercial / private POI blacklist (dropped globally during ingestion and queries)
COMMERCIAL_BLACKLIST: set[str] = {
    "BLDG",  # Commercial office / private firm building
    "HTL",   # Hotel / guest house
    "REST",  # Restaurant / cafe
    "SHOP",  # Sweet shop / store
    "STOR",  # Retail store
    "ML",    # Mill / factory
    "FCT",   # Industrial factory
    "GAS",   # Petrol pump / gas station
    "CMTY",  # Cemetery
    "HSP",   # Hospital / clinic
    "PO",    # Post office
    "POL",   # Police station
    "BNK",   # Bank branch
    "PRK",   # Parking lot
    "STN",   # Metro / train station
    "SCH",   # Generic school
    "AIRP",  # Airport
    "BUS",   # Bus stop
}

# Excluded generic place_types in radial proximity queries
EXCLUDED_PLACE_TYPES: tuple[str, ...] = (
    "structure",
    "hotel",
    "shop",
    "commercial",
    "office",
    "geographic_feature",
    "urban_subdivision",
)

# Feature codes eligible for projection into Knowledge Graph (ake_entity)
ENTITY_PROJECTION_MAP: dict[str, str] = {
    "TPL": "temple",
    "MSTY": "ashram",
    "SHRN": "pilgrimage",
    "PGDA": "temple",
    "MSQ": "monument",
    "CH": "monument",
    "HSTS": "historical_place",
    "MNMT": "monument",
    "FT": "historical_place",
    "PAL": "historical_place",
    "GATE": "monument",
    "ARCH": "monument",
    "RUIN": "historical_place",
    "OBS": "observatory",
    "GHAT": "ghat",
    "STM": "river",
    "CNFL": "river",
    "LK": "lake",
    "LKS": "lake",
    "SPNG": "pilgrimage",
    "MT": "mountain",
    "PK": "mountain",
    "HLL": "mountain",
    "CAVE": "pilgrimage",
}


def is_blacklisted(feature_class: str, feature_code: str) -> bool:
    """Return True for commercial establishments, offices, hotels, shops, or generic S structures."""
    f_class = feature_class.strip().upper()
    f_code = feature_code.strip().upper()

    if f_code in COMMERCIAL_BLACKLIST:
        return True

    # Any generic 'S' (structure) NOT explicitly whitelisted as cultural/spiritual/historical is rejected
    if f_class == "S" and f_code not in ENTITY_PROJECTION_MAP:
        return True

    return False


def resolve_place_type(feature_class: str, feature_code: str, population: int = 0) -> str:
    """Classify GeoNames feature into clean standardized place_type."""
    f_class = feature_class.strip().upper()
    f_code = feature_code.strip().upper()

    if f_code in PLACE_TYPE_MAP:
        mapped = PLACE_TYPE_MAP[f_code]
        if mapped == "city_town_village":
            if population >= 100_000:
                return "city"
            if population >= 10_000:
                return "town"
            return "village"
        return mapped

    return {
        "P": "populated_place",
        "S": "structure",
        "H": "hydrographic_feature",
        "T": "hypsographic_feature",
        "L": "area_region",
        "A": "administrative_division",
    }.get(f_class, "geographic_feature")


def resolve_entity_type(feature_class: str, feature_code: str) -> Optional[str]:
    """Return Knowledge Graph entity_type if feature qualifies as a landmark touchpoint."""
    return ENTITY_PROJECTION_MAP.get(feature_code.strip().upper())
