"""Tests for Place Autocomplete, Zila/Taluka Hierarchy, International Cities & Timezones."""

import pytest
from httpx import AsyncClient


@pytest.mark.asyncio
async def test_health_and_explorer(client: AsyncClient) -> None:
    r = await client.get("/v1/health")
    assert r.status_code == 200
    assert r.json()["status"] == "ok"
    assert r.json()["operating_cost"] == "$0.00"

    exp = await client.get("/explorer")
    assert exp.status_code == 200
    assert "Antarman Knowledge Engine" in exp.text

    docs = await client.get("/docs")
    assert docs.status_code == 200


@pytest.mark.asyncio
async def test_varanasi_lookup_with_timezone_and_graph(client: AsyncClient) -> None:
    r = await client.get("/v1/astrology/location?query=Varanasi")
    assert r.status_code == 200
    data = r.json()["data"]

    assert data["name"] == "Varanasi"
    assert data["hierarchy"]["state"] == "Uttar Pradesh"
    assert data["hierarchy"]["district"] == "Varanasi"
    assert data["timezone"]["identifier"] == "Asia/Kolkata"
    assert data["timezone"]["offset_seconds"] == 19800
    assert data["timezone"]["gmt_offset"] == "+05:30"
    assert data["astrological_basis"]["standard_meridian"] == 82.5
    assert "काशी" in data["vernacular_aliases"]["hi"]
    assert "temple" in data["knowledge_graph"]
    assert "saint" in data["knowledge_graph"]
    assert "river" in data["knowledge_graph"]


@pytest.mark.asyncio
async def test_vernacular_alias_lookup(client: AsyncClient) -> None:
    r = await client.get("/v1/places/lookup?query=काशी&country=IN")
    assert r.status_code == 200
    assert r.json()["data"]["name"] == "Varanasi"


@pytest.mark.asyncio
async def test_meerut_and_taluka_lookup(client: AsyncClient) -> None:
    r = await client.get("/v1/astrology/location?query=Meerut")
    assert r.status_code == 200
    data = r.json()["data"]
    assert data["name"] == "Meerut"
    assert data["hierarchy"]["district"] == "Meerut"
    assert any(t["name"].startswith("Augarnath") for t in data["knowledge_graph"]["temple"])

    taluka = await client.get("/v1/astrology/location?query=Mawana")
    assert taluka.status_code == 200
    t_data = taluka.json()["data"]
    assert t_data["place_type"] == "taluka_headquarters"
    assert t_data["hierarchy"]["district"] == "Meerut"


@pytest.mark.asyncio
async def test_international_cities_lookup(client: AsyncClient) -> None:
    london = await client.get("/v1/astrology/location?query=London&country=GB")
    assert london.status_code == 200
    l_data = london.json()["data"]
    assert l_data["timezone"]["identifier"] == "Europe/London"
    assert l_data["hierarchy"]["country"] == "United Kingdom"

    nyc = await client.get("/v1/astrology/location?query=New York City&country=US")
    assert nyc.status_code == 200
    assert nyc.json()["data"]["timezone"]["identifier"] == "America/New_York"


@pytest.mark.asyncio
async def test_hierarchy_navigation(client: AsyncClient) -> None:
    countries = await client.get("/v1/hierarchy")
    assert countries.status_code == 200
    assert countries.json()["level"] == "countries"

    states = await client.get("/v1/hierarchy?country=IN")
    assert states.status_code == 200
    up = next(s for s in states.json()["data"] if s["name"] == "Uttar Pradesh")

    districts = await client.get(f"/v1/hierarchy?state={up['id']}")
    assert districts.status_code == 200
    meerut_dist = next(d for d in districts.json()["data"] if d["name"] == "Meerut")

    places = await client.get(f"/v1/hierarchy?district={meerut_dist['id']}")
    assert places.status_code == 200
    names = {p["name"] for p in places.json()["data"]}
    assert {"Meerut", "Mawana", "Sardhana"}.issubset(names)
