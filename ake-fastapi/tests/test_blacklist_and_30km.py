"""Tests for Mandatory Commercial Blacklist & 30 KM Landmark Touchpoints."""

import pytest
from httpx import AsyncClient

from app.core.feature_codes import is_blacklisted, resolve_entity_type
from app.db.models import Country, Place
from app.db.session import get_session_factory


def test_commercial_blacklist_rules() -> None:
    # Private companies, sweet shops, hotels, stations MUST be blacklisted
    assert is_blacklisted("S", "BLDG") is True
    assert is_blacklisted("S", "SHOP") is True
    assert is_blacklisted("S", "HTL") is True
    assert is_blacklisted("S", "REST") is True
    assert is_blacklisted("S", "STN") is True

    # Genuine cultural, spiritual & heritage features MUST NOT be blacklisted
    assert is_blacklisted("S", "TPL") is False
    assert is_blacklisted("S", "FT") is False
    assert is_blacklisted("S", "MNMT") is False
    assert is_blacklisted("S", "HSTS") is False
    assert is_blacklisted("S", "OBS") is False
    assert is_blacklisted("P", "PPLA2") is False

    assert resolve_entity_type("S", "TPL") == "temple"
    assert resolve_entity_type("S", "FT") == "historical_place"
    assert resolve_entity_type("S", "BLDG") is None


@pytest.mark.asyncio
async def test_30km_landmarks_exclude_commercial_noise(client: AsyncClient) -> None:
    # Inject a simulated legacy 'structure' row to ensure query-level filter also drops it
    from sqlalchemy import select

    async with get_session_factory()() as db:
        india = (await db.execute(select(Country).where(Country.iso2 == "IN"))).scalar_one()
        db.add(
            Place(
                geoname_id=9999999,
                country_id=india.id,
                name="PointerSoft Technologies Pvt Lmt",
                asciiname="PointerSoft Technologies Pvt Lmt",
                place_type="structure",
                feature_class="S",
                feature_code="BLDG",
                latitude=28.6500,
                longitude=77.2314,
                timezone="Asia/Kolkata",
                population=0,
            )
        )
        await db.commit()

    # /v1/places radial search MUST NOT return PointerSoft
    p_resp = await client.get("/v1/places?lat=28.6519&lng=77.2315&radius_km=30")
    assert p_resp.status_code == 200
    place_names = [row["name"] for row in p_resp.json()["data"]]
    assert "PointerSoft Technologies Pvt Lmt" not in place_names
    assert "Delhi" in place_names

    # /v1/graph/search (30 KM default) returns genuine Delhi landmarks only
    g_resp = await client.get("/v1/graph/search?lat=28.6519&lng=77.2315")
    assert g_resp.status_code == 200
    assert g_resp.json()["radius_km"] == 30.0
    landmark_names = [row["name"] for row in g_resp.json()["data"]]
    assert "Red Fort (Lal Qila)" in landmark_names
    assert "Kalkaji Temple (Manokamna Siddha Peeth)" in landmark_names
    assert "Lotus Temple (Baháʼí House of Worship)" in landmark_names
    assert "Jama Masjid (Masjid-i-Jahan-Numa)" in landmark_names
    assert "Jantar Mantar Astronomical Observatory" in landmark_names
