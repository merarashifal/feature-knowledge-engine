"""Zero-Cost ($0.00) Semantic Vector Search, Graph Narrative Synthesis & Batch Indexer."""

from typing import Optional

from fastapi import APIRouter, Depends, HTTPException, Query
from pydantic import BaseModel, Field
from sqlalchemy import select
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.ai import (
    cosine_similarity,
    embed_text,
    entity_to_corpus_text,
    synthesize_narrative,
)
from app.core.auth import require_admin_access, verify_api_key
from app.db.models import Country, Entity, Place, State
from app.db.session import get_db
from app.services.graph_service import get_subgraph_bfs

router = APIRouter(prefix="/ai", tags=["Zero-Cost AI & Semantic Search"], dependencies=[Depends(verify_api_key)])


class SemanticSearchRequest(BaseModel):
    query: str = Field(..., min_length=2)
    type: Optional[str] = None
    limit: int = Field(default=10, ge=1, le=50)
    min_score: float = Field(default=0.05, ge=0.0, le=1.0)


@router.post("/semantic-search")
async def semantic_search(payload: SemanticSearchRequest, db: AsyncSession = Depends(get_db)) -> dict:
    query_vec = embed_text(payload.query)
    stmt = select(Entity).where(Entity.status == "published")
    if payload.type:
        stmt = stmt.where(Entity.entity_type == payload.type.strip().lower())

    rows = (await db.execute(stmt)).scalars().all()
    scored = []
    for ent in rows:
        vec = ent.embedding
        if not vec:
            corpus = entity_to_corpus_text(
                ent.name,
                ent.entity_type,
                ent.description or "",
                ent.extra_meta or {},
                ent.ai_attributes or {},
            )
            vec = embed_text(corpus)
        score = cosine_similarity(query_vec, vec)
        if score >= payload.min_score:
            scored.append(
                {
                    "entity_id": ent.id,
                    "uuid": ent.uuid,
                    "name": ent.name,
                    "slug": ent.slug,
                    "type": ent.entity_type,
                    "score": score,
                    "confidence": f"{round(score * 100, 1)}%",
                    "description": ent.description or "",
                    "metadata": ent.extra_meta or {},
                }
            )
    scored.sort(key=lambda r: r["score"], reverse=True)
    return {
        "query": payload.query,
        "driver": "LocalTfIdf3GramHashing (128-dim L2-Normalized)",
        "operating_cost": "$0.00",
        "results": scored[: payload.limit],
    }


@router.get("/narrative/{entity_ref}")
async def generate_narrative(
    entity_ref: str,
    style: str = Query(default="astrological", pattern="^(astrological|pilgrimage|cultural)$"),
    depth: int = Query(default=1, ge=1, le=2),
    db: AsyncSession = Depends(get_db),
) -> dict:
    subgraph = await get_subgraph_bfs(db=db, entity_ref=entity_ref, depth=depth)
    if not subgraph:
        raise HTTPException(status_code=404, detail="Entity not found.")

    root_id = subgraph["root_id"]
    ent = (await db.execute(select(Entity).where(Entity.id == root_id))).scalar_one()

    place_name, state_name = None, None
    if ent.place_id:
        p_row = (
            await db.execute(
                select(Place.name, State.name, Country.name)
                .outerjoin(State, State.id == Place.state_id)
                .join(Country, Country.id == Place.country_id)
                .where(Place.id == ent.place_id)
            )
        ).first()
        if p_row:
            place_name, state_name, _ = p_row

    edge_map = {}
    for edge in subgraph["edges"]:
        target = edge["target_entity_id"] if edge["source_entity_id"] == root_id else edge["source_entity_id"]
        edge_map[target] = edge["relation_type"]

    connected = [
        {"name": n["name"], "type": n["entity_type"], "relation_type": edge_map.get(n["id"], "related")}
        for n in subgraph["nodes"]
        if n["id"] != root_id
    ]

    narrative = synthesize_narrative(
        entity_name=ent.name,
        entity_type=ent.entity_type,
        description=ent.description or "",
        place_name=place_name,
        state_name=state_name,
        metadata=ent.extra_meta or {},
        ai_attributes=ent.ai_attributes or {},
        connected_nodes=connected,
        style=style,
    )

    return {
        "entity_id": ent.id,
        "name": ent.name,
        "style": style,
        "narrative": narrative,
        "connected_nodes": connected,
        "operating_cost": "$0.00",
    }


@router.post("/index", dependencies=[Depends(require_admin_access)])
async def reindex_vectors(db: AsyncSession = Depends(get_db)) -> dict:
    rows = (await db.execute(select(Entity))).scalars().all()
    for ent in rows:
        corpus = entity_to_corpus_text(
            ent.name,
            ent.entity_type,
            ent.description or "",
            ent.extra_meta or {},
            ent.ai_attributes or {},
        )
        ent.embedding = embed_text(corpus)
    await db.commit()
    return {"status": "indexed", "total_entities_vectorized": len(rows), "cost": "$0.00"}
