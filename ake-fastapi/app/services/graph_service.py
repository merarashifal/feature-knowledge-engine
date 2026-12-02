"""Knowledge Graph Spatial Search (30 KM Default), Subgraph Traversal & Entity Management."""

import math
import uuid
from collections import deque
from typing import Any, Dict, List, Optional

from sqlalchemy import func, or_, select, text
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.ai import embed_text, entity_to_corpus_text
from app.db.models import Entity, EntityRelation, Place


def _haversine_km(lat1: float, lng1: float, lat2: float, lng2: float) -> float:
    r = 6371.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lng2 - lng1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return round(2 * r * math.asin(min(1.0, math.sqrt(a))), 2)


async def search_landmarks_near(
    db: AsyncSession,
    lat: float,
    lng: float,
    radius_km: float = 30.0,
    entity_type: Optional[str] = None,
    limit: int = 50,
) -> List[Dict[str, Any]]:
    """Find genuine landmark touchpoints (Temples, Forts, Monuments, Ghats, Saints, Rivers) within 30 KM."""
    is_pg = db.bind is not None and db.bind.dialect.name == "postgresql"
    types_filter: List[str] = (
        [t.strip().lower() for t in entity_type.split(",") if t.strip()]
        if entity_type
        else []
    )

    if is_pg:
        type_sql = "AND e.entity_type = ANY(:types)" if types_filter else ""
        sql = text(
            f"""
            SELECT e.id, e.uuid::text AS uuid, e.entity_type, e.name, e.slug, e.description,
                   e.metadata, e.ai_attributes,
                   COALESCE(e.latitude, p.latitude) AS latitude,
                   COALESCE(e.longitude, p.longitude) AS longitude,
                   p.name AS place_name,
                   ROUND((ST_Distance(
                       COALESCE(e.geog, p.geog),
                       ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography
                   ) / 1000.0)::numeric, 2) AS distance_km
            FROM ake_entity e
            LEFT JOIN ake_place p ON p.id = e.place_id
            WHERE e.status = 'published'
              AND COALESCE(e.geog, p.geog) IS NOT NULL
              AND ST_DWithin(
                  COALESCE(e.geog, p.geog),
                  ST_SetSRID(ST_MakePoint(:lng, :lat), 4326)::geography,
                  :radius_m
              )
              {type_sql}
            ORDER BY distance_km ASC, e.id ASC
            LIMIT :limit
            """
        )
        params: Dict[str, Any] = {
            "lat": lat,
            "lng": lng,
            "radius_m": radius_km * 1000.0,
            "limit": limit,
        }
        if types_filter:
            params["types"] = types_filter
        rows = (await db.execute(sql, params)).mappings().all()
        return [dict(r) for r in rows]

    # SQLite / bounding-box Haversine fallback
    lat_delta = radius_km / 111.0
    lng_delta = radius_km / (111.0 * max(math.cos(math.radians(lat)), 0.01))
    stmt = (
        select(Entity, Place.name, Place.latitude, Place.longitude)
        .outerjoin(Place, Place.id == Entity.place_id)
        .where(Entity.status == "published")
    )
    if types_filter:
        stmt = stmt.where(Entity.entity_type.in_(types_filter))

    stmt = stmt.where(
        or_(
            (Entity.latitude.between(lat - lat_delta, lat + lat_delta))
            & (Entity.longitude.between(lng - lng_delta, lng + lng_delta)),
            (Place.latitude.between(lat - lat_delta, lat + lat_delta))
            & (Place.longitude.between(lng - lng_delta, lng + lng_delta)),
        )
    )

    raw_rows = (await db.execute(stmt)).all()
    results = []
    for ent, place_name, p_lat, p_lng in raw_rows:
        e_lat = ent.latitude if ent.latitude is not None else p_lat
        e_lng = ent.longitude if ent.longitude is not None else p_lng
        if e_lat is None or e_lng is None:
            continue
        dist = _haversine_km(lat, lng, e_lat, e_lng)
        if dist <= radius_km:
            results.append(
                {
                    "id": ent.id,
                    "uuid": ent.uuid,
                    "entity_type": ent.entity_type,
                    "name": ent.name,
                    "slug": ent.slug,
                    "description": ent.description or "",
                    "metadata": ent.extra_meta or {},
                    "ai_attributes": ent.ai_attributes or {},
                    "latitude": e_lat,
                    "longitude": e_lng,
                    "place_name": place_name,
                    "distance_km": dist,
                }
            )
    results.sort(key=lambda r: (r["distance_km"], r["id"]))
    return results[:limit]


async def list_entities(
    db: AsyncSession,
    entity_type: Optional[str] = None,
    search: Optional[str] = None,
    page: int = 1,
    per_page: int = 20,
) -> Dict[str, Any]:
    stmt = select(Entity).where(Entity.status == "published")
    if entity_type:
        stmt = stmt.where(Entity.entity_type == entity_type.strip().lower())
    if search and search.strip():
        q = f"%{search.strip().lower()}%"
        stmt = stmt.where(
            or_(
                func.lower(Entity.name).like(q),
                func.lower(Entity.description).like(q),
            )
        )
    offset = (page - 1) * per_page
    stmt = stmt.order_by(Entity.id.desc()).limit(per_page).offset(offset)
    rows = (await db.execute(stmt)).scalars().all()
    return {
        "data": [
            {
                "id": e.id,
                "uuid": e.uuid,
                "entity_type": e.entity_type,
                "name": e.name,
                "slug": e.slug,
                "place_id": e.place_id,
                "latitude": e.latitude,
                "longitude": e.longitude,
                "description": e.description or "",
                "metadata": e.extra_meta or {},
                "ai_attributes": e.ai_attributes or {},
            }
            for e in rows
        ],
        "page": page,
        "per_page": per_page,
    }


async def get_entity_by_ref(db: AsyncSession, entity_ref: str) -> Optional[Entity]:
    stmt = select(Entity)
    if entity_ref.isdigit():
        stmt = stmt.where(Entity.id == int(entity_ref))
    else:
        is_uuid = False
        try:
            uuid.UUID(entity_ref)
            is_uuid = True
        except ValueError:
            pass
        if is_uuid:
            stmt = stmt.where(or_(Entity.slug == entity_ref, Entity.uuid == entity_ref))
        else:
            stmt = stmt.where(Entity.slug == entity_ref)
    return (await db.execute(stmt)).scalar_one_or_none()


async def get_subgraph_bfs(
    db: AsyncSession,
    entity_ref: str,
    depth: int = 1,
) -> Optional[Dict[str, Any]]:
    root = await get_entity_by_ref(db, entity_ref)
    if not root:
        return None

    visited_ids: set[int] = {root.id}
    nodes: Dict[int, Entity] = {root.id: root}
    edges: List[Dict[str, Any]] = []
    queue: deque[tuple[int, int]] = deque([(root.id, 0)])

    while queue:
        curr_id, curr_depth = queue.popleft()
        if curr_depth >= depth:
            continue

        rel_stmt = select(EntityRelation).where(
            or_(
                EntityRelation.source_entity_id == curr_id,
                EntityRelation.target_entity_id == curr_id,
            )
        )
        rels = (await db.execute(rel_stmt)).scalars().all()
        for r in rels:
            edges.append(
                {
                    "id": r.id,
                    "source_entity_id": r.source_entity_id,
                    "target_entity_id": r.target_entity_id,
                    "relation_type": r.relation_type,
                    "weight": float(r.weight),
                }
            )
            neighbor_id = (
                r.target_entity_id if r.source_entity_id == curr_id else r.source_entity_id
            )
            if neighbor_id not in visited_ids:
                visited_ids.add(neighbor_id)
                neighbor = (
                    await db.execute(select(Entity).where(Entity.id == neighbor_id))
                ).scalar_one_or_none()
                if neighbor:
                    nodes[neighbor.id] = neighbor
                    queue.append((neighbor.id, curr_depth + 1))

    return {
        "root_id": root.id,
        "nodes": [
            {
                "id": n.id,
                "uuid": n.uuid,
                "entity_type": n.entity_type,
                "name": n.name,
                "slug": n.slug,
                "description": n.description or "",
                "metadata": n.extra_meta or {},
                "ai_attributes": n.ai_attributes or {},
            }
            for n in nodes.values()
        ],
        "edges": edges,
    }


async def create_entity(db: AsyncSession, payload: Dict[str, Any]) -> Entity:
    corpus = entity_to_corpus_text(
        payload["name"],
        payload["entity_type"],
        payload.get("description", ""),
        payload.get("metadata", {}),
        payload.get("ai_attributes", {}),
    )
    ent = Entity(
        entity_type=payload["entity_type"],
        name=payload["name"],
        slug=payload["slug"],
        place_id=payload.get("place_id"),
        latitude=payload.get("latitude"),
        longitude=payload.get("longitude"),
        description=payload.get("description", ""),
        extra_meta=payload.get("metadata", {}),
        ai_attributes=payload.get("ai_attributes", {}),
        embedding=embed_text(corpus),
        status="published",
    )
    db.add(ent)
    await db.commit()
    await db.refresh(ent)
    return ent
