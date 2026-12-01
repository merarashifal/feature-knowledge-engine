"""Health check and database telemetry endpoints."""

from fastapi import APIRouter, Depends
from sqlalchemy import func, select
from sqlalchemy.ext.asyncio import AsyncSession

from app.config import get_settings
from app.db.models import Country, District, Entity, Place, PlaceAlias, State
from app.db.session import get_db

router = APIRouter(tags=["System & Health"])


@router.get("/health")
async def health_check(db: AsyncSession = Depends(get_db)) -> dict:
    settings = get_settings()
    await db.execute(select(1))
    return {
        "status": "ok",
        "service": settings.app_name,
        "version": settings.app_version,
        "database_dialect": db.bind.dialect.name if db.bind else "unknown",
        "operating_cost": "$0.00",
    }


@router.get("/stats")
async def get_stats(db: AsyncSession = Depends(get_db)) -> dict:
    return {
        "countries": (await db.execute(select(func.count(Country.id)))).scalar_one(),
        "states": (await db.execute(select(func.count(State.id)))).scalar_one(),
        "districts": (await db.execute(select(func.count(District.id)))).scalar_one(),
        "places": (await db.execute(select(func.count(Place.id)))).scalar_one(),
        "aliases": (await db.execute(select(func.count(PlaceAlias.id)))).scalar_one(),
        "entities": (await db.execute(select(func.count(Entity.id)))).scalar_one(),
    }
