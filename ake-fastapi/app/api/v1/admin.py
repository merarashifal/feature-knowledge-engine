"""Third-Party API Key Issuance, Revocation & Dataset Ingestion Admin Endpoints."""

from typing import List, Literal

from fastapi import APIRouter, BackgroundTasks, Depends, HTTPException
from pydantic import BaseModel, Field
from sqlalchemy import select
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.auth import generate_raw_key, require_admin_access
from app.db.models import ApiKey
from app.db.session import get_db, get_session_factory
from app.services.ingestion_service import (
    DATASET_FILES,
    download_geonames_file,
    ingest_admin1,
    ingest_admin2,
    ingest_countries,
    ingest_places_dump,
)
from app.services.seed_service import seed_baseline_data

router = APIRouter(
    prefix="/admin",
    tags=["Admin & Third-Party Keys"],
    dependencies=[Depends(require_admin_access)],
)


class CreateKeyRequest(BaseModel):
    app_name: str = Field(..., examples=["MeraRashifal.com", "ZodiacBee.com", "PartnerApp"])
    scopes: List[str] = Field(default_factory=lambda: ["read"])
    rate_limit_per_min: int = Field(default=120, ge=10, le=50000)


class IngestRequest(BaseModel):
    target: Literal["india", "global_cities", "all"] = "india"


@router.post("/keys", status_code=201)
async def create_api_key(payload: CreateKeyRequest, db: AsyncSession = Depends(get_db)) -> dict:
    raw_key, prefix, hashed = generate_raw_key()
    key_obj = ApiKey(
        app_name=payload.app_name,
        key_prefix=prefix,
        key_hash=hashed,
        scopes=payload.scopes,
        rate_limit_per_min=payload.rate_limit_per_min,
        is_active=True,
    )
    db.add(key_obj)
    await db.commit()
    await db.refresh(key_obj)
    return {
        "id": key_obj.id,
        "app_name": key_obj.app_name,
        "api_key": raw_key,
        "prefix": prefix,
        "scopes": key_obj.scopes,
        "rate_limit_per_min": key_obj.rate_limit_per_min,
        "note": "Store this key securely; it will not be shown in full again.",
    }


@router.get("/keys")
async def list_api_keys(db: AsyncSession = Depends(get_db)) -> dict:
    rows = (await db.execute(select(ApiKey).order_by(ApiKey.id.desc()))).scalars().all()
    return {
        "data": [
            {
                "id": k.id,
                "uuid": k.uuid,
                "app_name": k.app_name,
                "prefix": k.key_prefix,
                "scopes": k.scopes,
                "rate_limit_per_min": k.rate_limit_per_min,
                "is_active": k.is_active,
                "last_used_at": k.last_used_at,
                "created_at": k.created_at,
            }
            for k in rows
        ]
    }


@router.delete("/keys/{key_id}")
async def revoke_api_key(key_id: int, db: AsyncSession = Depends(get_db)) -> dict:
    key_obj = (await db.execute(select(ApiKey).where(ApiKey.id == key_id))).scalar_one_or_none()
    if not key_obj:
        raise HTTPException(status_code=404, detail="API key not found.")
    key_obj.is_active = False
    await db.commit()
    return {"status": "revoked", "id": key_id}


@router.post("/seed")
async def trigger_seed(db: AsyncSession = Depends(get_db)) -> dict:
    summary = await seed_baseline_data(db)
    return {"status": "seeded", "summary": summary}


async def _run_background_ingestion(target: str) -> None:
    factory = get_session_factory()
    async with factory() as db:
        c_file = await download_geonames_file(DATASET_FILES["country_info"])
        await ingest_countries(db, c_file)

        a1_file = await download_geonames_file(DATASET_FILES["admin1"])
        await ingest_admin1(db, a1_file)

        a2_file = await download_geonames_file(DATASET_FILES["admin2"])
        await ingest_admin2(db, a2_file)

        if target in ("india", "all"):
            in_file = await download_geonames_file(DATASET_FILES["india"])
            await ingest_places_dump(db, in_file)

        if target in ("global_cities", "all"):
            gl_file = await download_geonames_file(DATASET_FILES["global_cities"])
            await ingest_places_dump(db, gl_file)


@router.post("/ingest", status_code=202)
async def trigger_geonames_ingestion(
    payload: IngestRequest,
    background_tasks: BackgroundTasks,
) -> dict:
    background_tasks.add_task(_run_background_ingestion, payload.target)
    return {
        "status": "accepted",
        "target": payload.target,
        "message": "GeoNames download & PostgreSQL batch ingestion started in background.",
    }
