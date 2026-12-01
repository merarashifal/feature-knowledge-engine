"""Places Autocomplete, Horoscope Location Lookup & Zila/Taluka Hierarchy Endpoints."""

from typing import Optional

from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.ext.asyncio import AsyncSession

from app.core.auth import verify_api_key
from app.db.session import get_db
from app.services.place_service import (
    get_hierarchy,
    get_place_by_id,
    list_places,
    lookup_astrology_location,
)

router = APIRouter(tags=["Places & Astrology"], dependencies=[Depends(verify_api_key)])


@router.get("/places")
async def search_or_list_places(
    search: Optional[str] = Query(default=None, description="Prefix or fuzzy city/town/taluka name"),
    country: Optional[str] = Query(default=None, description="ISO2 country code, e.g. IN, US, GB"),
    lat: Optional[float] = Query(default=None, description="Center latitude for radial search"),
    lng: Optional[float] = Query(default=None, description="Center longitude for radial search"),
    radius_km: float = Query(default=30.0, ge=1.0, le=200.0, description="Radial perimeter in KM (default 30)"),
    page: int = Query(default=1, ge=1),
    per_page: int = Query(default=20, ge=1, le=100),
    db: AsyncSession = Depends(get_db),
) -> dict:
    return await list_places(
        db=db,
        search=search,
        country=country,
        lat=lat,
        lng=lng,
        radius_km=radius_km,
        page=page,
        per_page=per_page,
    )


@router.get("/places/lookup")
@router.get("/astrology/location")
async def astrology_location_lookup(
    query: str = Query(..., min_length=1, description="City, town, taluka, or Devanagari alias (e.g. Varanasi, काशी, Meerut, London)"),
    country: Optional[str] = Query(default=None, description="Optional ISO2 filter (e.g. IN, US)"),
    radius_km: float = Query(default=30.0, ge=1.0, le=200.0, description="Radius in KM for nearby spiritual/historical touchpoints"),
    db: AsyncSession = Depends(get_db),
) -> dict:
    result = await lookup_astrology_location(db=db, query=query, country=country, radius_km=radius_km)
    if result is None:
        raise HTTPException(status_code=404, detail=f'Location "{query}" not found.')
    return {"status": "success", "data": result}


@router.get("/hierarchy")
async def admin_hierarchy(
    country: Optional[str] = Query(default=None, description="ISO2 code to list States"),
    state: Optional[int] = Query(default=None, description="State ID to list Zilas/Districts"),
    district: Optional[int] = Query(default=None, description="District ID to list Talukas & Places"),
    limit: int = Query(default=100, ge=1, le=500),
    db: AsyncSession = Depends(get_db),
) -> dict:
    return await get_hierarchy(
        db=db,
        country=country,
        state_id=state,
        district_id=district,
        limit=limit,
    )


@router.get("/places/{place_ref}")
async def single_place(place_ref: str, db: AsyncSession = Depends(get_db)) -> dict:
    place = await get_place_by_id(db=db, place_ref=place_ref)
    if place is None:
        raise HTTPException(status_code=404, detail="Place not found.")
    return place
