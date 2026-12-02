"""Knowledge Graph Entities, 30 KM Landmark Proximity & Subgraph Traversal Endpoints."""

from typing import Any, Dict, Optional

from fastapi import APIRouter, Depends, HTTPException, Query
from pydantic import BaseModel, Field
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.auth import require_admin_access, verify_api_key
from app.db.models import ApiKey
from app.db.session import get_db
from app.services.graph_service import (
    create_entity,
    get_entity_by_ref,
    get_subgraph_bfs,
    list_entities,
    search_landmarks_near,
)

router = APIRouter(tags=["Knowledge Graph"])


def _is_admin(auth_key: Optional[ApiKey]) -> bool:
    return auth_key is not None and "admin" in (auth_key.scopes or [])


class CreateEntityRequest(BaseModel):
    entity_type: str = Field(..., examples=["temple", "historical_place", "monument", "saint", "ghat"])
    name: str
    slug: str
    place_id: Optional[int] = None
    latitude: Optional[float] = None
    longitude: Optional[float] = None
    description: str = ""
    metadata: Dict[str, Any] = Field(default_factory=dict)
    ai_attributes: Dict[str, Any] = Field(default_factory=dict)


@router.get("/graph/search")
async def search_graph_near(
    lat: float = Query(..., description="Center latitude"),
    lng: float = Query(..., description="Center longitude"),
    radius_km: float = Query(default=30.0, ge=1.0, le=100.0, description="Search radius in KM (default 30)"),
    type: Optional[str] = Query(default=None, description="Comma-separated types e.g. temple,historical_place,monument"),
    limit: int = Query(default=30, ge=1, le=200),
    auth_key: Optional[ApiKey] = Depends(verify_api_key),
    db: AsyncSession = Depends(get_db),
) -> dict:
    if not _is_admin(auth_key):
        limit = min(limit, 30)
    results = await search_landmarks_near(
        db=db,
        lat=lat,
        lng=lng,
        radius_km=radius_km,
        entity_type=type,
        limit=limit,
    )
    return {"radius_km": radius_km, "count": len(results), "data": results}


@router.get("/entities")
async def get_entities(
    type: Optional[str] = Query(default=None),
    search: Optional[str] = Query(default=None),
    page: int = Query(default=1, ge=1),
    per_page: int = Query(default=20, ge=1, le=100),
    auth_key: Optional[ApiKey] = Depends(verify_api_key),
    db: AsyncSession = Depends(get_db),
) -> dict:
    if not _is_admin(auth_key):
        if page > 5:
            raise HTTPException(status_code=400, detail="Pagination cap exceeded (max page 5 for read keys).")
        per_page = min(per_page, 20)
        if not type and (not search or len(search.strip()) < 2):
            raise HTTPException(
                status_code=400,
                detail="Anti-scraping policy: provide 'type' or 'search' (min 2 chars).",
            )
    return await list_entities(db=db, entity_type=type, search=search, page=page, per_page=per_page)


@router.get("/entities/{entity_ref}")
async def get_single_entity(
    entity_ref: str,
    auth_key: Optional[ApiKey] = Depends(verify_api_key),
    db: AsyncSession = Depends(get_db),
) -> dict:
    ent = await get_entity_by_ref(db=db, entity_ref=entity_ref)
    if not ent:
        raise HTTPException(status_code=404, detail="Entity not found.")
    return {
        "id": ent.id,
        "uuid": ent.uuid,
        "entity_type": ent.entity_type,
        "name": ent.name,
        "slug": ent.slug,
        "place_id": ent.place_id,
        "latitude": ent.latitude,
        "longitude": ent.longitude,
        "description": ent.description or "",
        "metadata": ent.extra_meta or {},
        "ai_attributes": ent.ai_attributes or {},
    }


@router.get("/entities/{entity_ref}/graph")
async def get_entity_graph(
    entity_ref: str,
    depth: int = Query(default=1, ge=1, le=3),
    auth_key: Optional[ApiKey] = Depends(verify_api_key),
    db: AsyncSession = Depends(get_db),
) -> dict:
    subgraph = await get_subgraph_bfs(db=db, entity_ref=entity_ref, depth=depth)
    if not subgraph:
        raise HTTPException(status_code=404, detail="Entity not found.")
    return subgraph


@router.post("/entities", status_code=201, dependencies=[Depends(require_admin_access)])
async def create_new_entity(payload: CreateEntityRequest, db: AsyncSession = Depends(get_db)) -> dict:
    ent = await create_entity(db=db, payload=payload.model_dump())
    return {"status": "created", "id": ent.id, "uuid": ent.uuid, "slug": ent.slug}
