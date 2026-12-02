"""Geospatial Place Autocomplete, Astrological Lookup, 30 KM Touchpoints & Hierarchy Service."""

import math
import uuid
from typing import Any, Dict, List, Optional

from sqlalchemy import func, or_, select, text
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.astro import (
    compute_astrological_basis,
    compute_timezone_details,
    resolve_timezone_identifier,
)
from app.core.feature_codes import EXCLUDED_PLACE_TYPES
from app.db.models import Country, District, Entity, Place, PlaceAlias, State


def _haversine_km(lat1: float, lng1: float, lat2: float, lng2: float) -> float:
    r = 6371.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lng2 - lng1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return round(2 * r * math.asin(min(1.0, math.sqrt(a))), 2)


async def list_places(
    db: AsyncSession,
    search: Optional[str] = None,
    country: Optional[str] = None,
    lat: Optional[float] = None,
    lng: Optional[float] = None,
    radius_km: float = 30.0,
    include_non_places: bool = False,
    page: int = 1,
    per_page: int = 20,
) -> Dict[str, Any]:
    """Fast autocomplete, radial search (30 KM default), or top-places listing.

    Strictly excludes commercial noise (BLDG, HTL, SHOP, etc.) by default.
    """
    is_pg = db.bind is not None and db.bind.dialect.name == "postgresql"
    offset = (page - 1) * per_page

    # Mode 1: Radial Geospatial Proximity Search (30 KM default)
    if lat is not None and lng is not None:
        if is_pg:
            country_clause = "AND c.iso2 = :country_iso" if country else ""
            excl_clause = (
                "" if include_non_places else "AND NOT (p.place_type = ANY(:excluded))"
            )
            sql = text(
                f"""
                SELECT p.id, p.uuid::text AS uuid, p.geoname_id, p.name, p.asciiname, p.place_type,
                       p.latitude, p.longitude, p.timezone, p.elevation, p.population,
                       c.iso2 AS country_iso2, c.name AS country_name,
                       s.name AS state_name, d.name AS district_name,
                       ROUND((ST_Distance(p.geog, ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography) / 1000.0)::numeric, 2) AS distance_km
                FROM ake_place p
                JOIN ake_country c ON c.id = p.country_id
                LEFT JOIN ake_state s ON s.id = p.state_id
                LEFT JOIN ake_district d ON d.id = p.district_id
                WHERE p.geog IS NOT NULL
                  AND ST_DWithin(p.geog, ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography, :radius_m)
                  {country_clause}
                  {excl_clause}
                ORDER BY distance_km ASC, p.population DESC
                LIMIT :limit OFFSET :offset
                """
            )
            params: Dict[str, Any] = {
                "lat": lat,
                "lng": lng,
                "radius_m": radius_km * 1000.0,
                "limit": per_page,
                "offset": offset,
            }
            if country:
                params["country_iso"] = country.strip().upper()
            if not include_non_places:
                params["excluded"] = list(EXCLUDED_PLACE_TYPES)
            rows = (await db.execute(sql, params)).mappings().all()
            return {"data": [dict(r) for r in rows], "page": page, "per_page": per_page, "radius_km": radius_km}

        # Portable SQLite / bounding-box fallback
        lat_delta = radius_km / 111.0
        lng_delta = radius_km / (111.0 * max(math.cos(math.radians(lat)), 0.01))
        stmt = (
            select(Place, Country.iso2, Country.name, State.name, District.name)
            .join(Country, Country.id == Place.country_id)
            .outerjoin(State, State.id == Place.state_id)
            .outerjoin(District, District.id == Place.district_id)
            .where(
                Place.latitude.between(lat - lat_delta, lat + lat_delta),
                Place.longitude.between(lng - lng_delta, lng + lng_delta),
            )
        )
        if not include_non_places:
            stmt = stmt.where(Place.place_type.notin_(EXCLUDED_PLACE_TYPES))
        if country:
            stmt = stmt.where(Country.iso2 == country.strip().upper())

        raw_rows = (await db.execute(stmt)).all()
        matched = []
        for p, c_iso, c_name, s_name, d_name in raw_rows:
            dist = _haversine_km(lat, lng, p.latitude, p.longitude)
            if dist <= radius_km:
                matched.append(
                    {
                        "id": p.id,
                        "uuid": p.uuid,
                        "geoname_id": p.geoname_id,
                        "name": p.name,
                        "asciiname": p.asciiname,
                        "place_type": p.place_type,
                        "latitude": p.latitude,
                        "longitude": p.longitude,
                        "timezone": p.timezone,
                        "elevation": p.elevation,
                        "population": p.population,
                        "country_iso2": c_iso,
                        "country_name": c_name,
                        "state_name": s_name,
                        "district_name": d_name,
                        "distance_km": dist,
                    }
                )
        matched.sort(key=lambda x: (x["distance_km"], -x["population"]))
        return {
            "data": matched[offset : offset + per_page],
            "page": page,
            "per_page": per_page,
            "radius_km": radius_km,
        }

    # Mode 2: Autocomplete / Text Search (pg_trgm on Postgres, ILIKE/LIKE fallback elsewhere)
    stmt = (
        select(
            Place.id,
            Place.uuid,
            Place.geoname_id,
            Place.name,
            Place.asciiname,
            Place.place_type,
            Place.latitude,
            Place.longitude,
            Place.timezone,
            Place.elevation,
            Place.population,
            Country.iso2.label("country_iso2"),
            Country.name.label("country_name"),
            State.name.label("state_name"),
            District.name.label("district_name"),
        )
        .join(Country, Country.id == Place.country_id)
        .outerjoin(State, State.id == Place.state_id)
        .outerjoin(District, District.id == Place.district_id)
    )

    if not include_non_places:
        stmt = stmt.where(Place.place_type.notin_(EXCLUDED_PLACE_TYPES))

    if country:
        stmt = stmt.where(Country.iso2 == country.strip().upper())

    if search and search.strip():
        q = search.strip()
        alias_subq = select(PlaceAlias.place_id).where(
            func.lower(PlaceAlias.alias).like(f"{q.lower()}%")
        )
        if is_pg:
            stmt = stmt.where(
                or_(
                    Place.name.ilike(f"{q}%"),
                    Place.asciiname.ilike(f"{q}%"),
                    Place.name.op("%")(q),  # pg_trgm similarity match for typos
                    Place.id.in_(alias_subq),
                )
            )
            stmt = stmt.order_by(
                func.similarity(Place.name, q).desc(),
                Place.population.desc(),
                Place.id.asc(),
            )
        else:
            stmt = stmt.where(
                or_(
                    func.lower(Place.name).like(f"{q.lower()}%"),
                    func.lower(Place.asciiname).like(f"{q.lower()}%"),
                    Place.id.in_(alias_subq),
                )
            ).order_by(Place.population.desc(), Place.id.asc())
    else:
        stmt = stmt.order_by(Place.population.desc(), Place.id.asc())

    stmt = stmt.limit(per_page).offset(offset)
    rows = (await db.execute(stmt)).mappings().all()
    return {"data": [dict(r) for r in rows], "page": page, "per_page": per_page}


async def get_place_by_id(db: AsyncSession, place_ref: str) -> Optional[Dict[str, Any]]:
    """Fetch full place record by numeric ID or UUID, including aliases and lineage."""
    stmt = (
        select(Place, Country.name, Country.iso2, State.name, District.name)
        .join(Country, Country.id == Place.country_id)
        .outerjoin(State, State.id == Place.state_id)
        .outerjoin(District, District.id == Place.district_id)
    )
    if place_ref.isdigit():
        stmt = stmt.where(Place.id == int(place_ref))
    else:
        try:
            uuid.UUID(place_ref)
        except ValueError:
            return None
        stmt = stmt.where(Place.uuid == place_ref)

    row = (await db.execute(stmt)).first()
    if not row:
        return None

    place, c_name, c_iso, s_name, d_name = row
    aliases_res = (
        await db.execute(select(PlaceAlias).where(PlaceAlias.place_id == place.id))
    ).scalars().all()

    return {
        "id": place.id,
        "uuid": place.uuid,
        "geoname_id": place.geoname_id,
        "name": place.name,
        "asciiname": place.asciiname,
        "place_type": place.place_type,
        "latitude": place.latitude,
        "longitude": place.longitude,
        "elevation": place.elevation,
        "timezone": place.timezone,
        "population": place.population,
        "hierarchy": {
            "country": c_name,
            "iso2": c_iso,
            "state": s_name or "",
            "district": d_name or "",
        },
        "aliases": [
            {
                "language_code": a.language_code,
                "alias": a.alias,
                "is_preferred": a.is_preferred,
                "is_historic": a.is_historic,
            }
            for a in aliases_res
        ],
    }


async def lookup_astrology_location(
    db: AsyncSession,
    query: str,
    country: Optional[str] = "IN",
    radius_km: float = 30.0,
) -> Optional[Dict[str, Any]]:
    """Full horoscope/Panchang location resolver with Timezone offset, LMT, Zila lineage & 30 KM Landmarks."""
    clean_q = query.strip()
    if not clean_q:
        return None

    base_stmt = (
        select(Place, Country.name, Country.iso2, State.name, District.name)
        .join(Country, Country.id == Place.country_id)
        .outerjoin(State, State.id == Place.state_id)
        .outerjoin(District, District.id == Place.district_id)
        .where(Place.place_type.notin_(EXCLUDED_PLACE_TYPES))
    )
    if country and country.strip():
        base_stmt = base_stmt.where(Country.iso2 == country.strip().upper())

    q_lower = clean_q.lower()

    # 1. Exact name / asciiname / slug match
    exact_stmt = (
        base_stmt.where(
            or_(
                func.lower(Place.name) == q_lower,
                func.lower(Place.asciiname) == q_lower,
                func.lower(Place.slug) == q_lower,
            )
        )
        .order_by(Place.population.desc(), Place.id.asc())
        .limit(1)
    )
    row = (await db.execute(exact_stmt)).first()

    # 2. Vernacular / Multilingual Alias exact match (e.g. काशी, वाराणसी, Dilli)
    if not row:
        alias_stmt = (
            base_stmt.join(PlaceAlias, PlaceAlias.place_id == Place.id)
            .where(func.lower(PlaceAlias.alias) == q_lower)
            .order_by(Place.population.desc(), Place.id.asc())
            .limit(1)
        )
        row = (await db.execute(alias_stmt)).first()

    # 3. Prefix match fallback
    if not row:
        prefix_stmt = (
            base_stmt.where(
                or_(
                    func.lower(Place.name).like(f"{q_lower}%"),
                    func.lower(Place.asciiname).like(f"{q_lower}%"),
                )
            )
            .order_by(Place.population.desc(), Place.id.asc())
            .limit(1)
        )
        row = (await db.execute(prefix_stmt)).first()

    if not row:
        return None

    place, c_name, c_iso, s_name, d_name = row

    # Vernacular aliases grouped by language
    alias_rows = (
        await db.execute(
            select(PlaceAlias)
            .where(PlaceAlias.place_id == place.id)
            .order_by(PlaceAlias.is_preferred.desc(), PlaceAlias.id.asc())
            .limit(30)
        )
    ).scalars().all()

    aliases_grouped: Dict[str, List[str]] = {}
    for ar in alias_rows:
        aliases_grouped.setdefault(ar.language_code or "und", []).append(ar.alias)

    tz_id = resolve_timezone_identifier(place.timezone, place.latitude, place.longitude, c_iso)
    tz_details = compute_timezone_details(tz_id)
    astro_basis = compute_astrological_basis(
        place.latitude,
        place.longitude,
        tz_details["offset_hours"],
        c_iso,
    )

    # Fetch Knowledge Graph Landmark Touchpoints directly linked OR within 30 KM radius
    lat, lng = place.latitude, place.longitude
    lat_delta = radius_km / 111.0
    lng_delta = radius_km / (111.0 * max(math.cos(math.radians(lat)), 0.01))

    ent_stmt = (
        select(Entity, Place.latitude, Place.longitude)
        .outerjoin(Place, Place.id == Entity.place_id)
        .where(
            Entity.status == "published",
            or_(
                Entity.place_id == place.id,
                (Entity.latitude.between(lat - lat_delta, lat + lat_delta))
                & (Entity.longitude.between(lng - lng_delta, lng + lng_delta)),
                (Place.latitude.between(lat - lat_delta, lat + lat_delta))
                & (Place.longitude.between(lng - lng_delta, lng + lng_delta)),
            ),
        )
        .limit(150)
    )
    ent_rows = (await db.execute(ent_stmt)).all()

    knowledge_graph: Dict[str, List[Dict[str, Any]]] = {}
    for ent, p_lat, p_lng in ent_rows:
        e_lat = ent.latitude if ent.latitude is not None else p_lat
        e_lng = ent.longitude if ent.longitude is not None else p_lng
        if ent.place_id == place.id and (e_lat is None or e_lng is None):
            dist_km = 0.0
        elif e_lat is not None and e_lng is not None:
            dist_km = _haversine_km(lat, lng, e_lat, e_lng)
            if ent.place_id != place.id and dist_km > radius_km:
                continue
        else:
            continue

        knowledge_graph.setdefault(ent.entity_type, []).append(
            {
                "id": ent.id,
                "uuid": ent.uuid,
                "name": ent.name,
                "slug": ent.slug,
                "distance_km": dist_km,
                "description": ent.description or "",
                "metadata": ent.extra_meta or {},
                "ai_attributes": ent.ai_attributes or {},
            }
        )

    for bucket in knowledge_graph.values():
        bucket.sort(key=lambda item: (item["distance_km"], item["id"]))

    return {
        "id": place.id,
        "uuid": place.uuid,
        "geoname_id": place.geoname_id,
        "name": place.name,
        "ascii_name": place.asciiname or "",
        "place_type": place.place_type,
        "coordinates": {
            "latitude": place.latitude,
            "longitude": place.longitude,
        },
        "timezone": tz_details,
        "elevation_meters": place.elevation if place.elevation is not None else 0,
        "population": place.population,
        "astrological_basis": astro_basis,
        "hierarchy": {
            "country": c_name,
            "iso2": c_iso,
            "state": s_name or "",
            "district": d_name or "",
        },
        "vernacular_aliases": aliases_grouped,
        "knowledge_graph": knowledge_graph,
    }


async def get_hierarchy(
    db: AsyncSession,
    country: Optional[str] = None,
    state_id: Optional[int] = None,
    district_id: Optional[int] = None,
    limit: int = 100,
) -> Dict[str, Any]:
    """Navigate Country -> State -> Zila (District) -> Talukas/Places tree."""
    if district_id is not None:
        rows = (
            await db.execute(
                select(Place)
                .where(
                    Place.district_id == district_id,
                    Place.place_type.notin_(EXCLUDED_PLACE_TYPES),
                )
                .order_by(Place.population.desc(), Place.name.asc())
                .limit(limit)
            )
        ).scalars().all()
        return {
            "level": "places",
            "count": len(rows),
            "data": [
                {
                    "id": p.id,
                    "uuid": p.uuid,
                    "name": p.name,
                    "place_type": p.place_type,
                    "latitude": p.latitude,
                    "longitude": p.longitude,
                    "timezone": p.timezone,
                    "population": p.population,
                }
                for p in rows
            ],
        }

    if state_id is not None:
        rows = (
            await db.execute(
                select(District)
                .where(District.state_id == state_id)
                .order_by(District.name.asc())
                .limit(limit)
            )
        ).scalars().all()
        return {
            "level": "districts",
            "count": len(rows),
            "data": [
                {
                    "id": d.id,
                    "uuid": d.uuid,
                    "name": d.name,
                    "code": d.code,
                    "headquarters": d.headquarters,
                }
                for d in rows
            ],
        }

    if country is not None and country.strip():
        c_row = (
            await db.execute(select(Country).where(Country.iso2 == country.strip().upper()))
        ).scalar_one_or_none()
        if not c_row:
            return {"level": "states", "count": 0, "data": []}
        rows = (
            await db.execute(
                select(State)
                .where(State.country_id == c_row.id)
                .order_by(State.name.asc())
                .limit(limit)
            )
        ).scalars().all()
        return {
            "level": "states",
            "count": len(rows),
            "data": [
                {"id": s.id, "uuid": s.uuid, "name": s.name, "code": s.code, "type": s.state_type}
                for s in rows
            ],
        }

    rows = (
        await db.execute(select(Country).order_by(Country.name.asc()).limit(limit))
    ).scalars().all()
    return {
        "level": "countries",
        "count": len(rows),
        "data": [
            {
                "id": c.id,
                "uuid": c.uuid,
                "iso2": c.iso2,
                "iso3": c.iso3,
                "name": c.name,
                "capital": c.capital,
            }
            for c in rows
        ],
    }
