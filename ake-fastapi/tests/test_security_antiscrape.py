"""Tests for Anti-Scraping Guards, Signed Explorer Tokens, Required API Keys & Security Headers."""

import os
import re

import pytest
from httpx import AsyncClient

from app.config import get_settings
from app.core.auth import reset_rate_limiters


@pytest.mark.asyncio
async def test_antiscraping_blocks_bulk_harvesting(client: AsyncClient) -> None:
    # Bare /v1/places without search or coordinates is blocked (400)
    bare = await client.get("/v1/places")
    assert bare.status_code == 400

    # Deep pagination beyond page 5 is blocked (400)
    deep = await client.get("/v1/places?search=De&page=6")
    assert deep.status_code == 400

    # Bare /v1/entities without type or search is blocked (400)
    bare_ent = await client.get("/v1/entities")
    assert bare_ent.status_code == 400

    # Valid autocomplete search works and includes security headers
    ok = await client.get("/v1/places?search=Del&country=IN")
    assert ok.status_code == 200
    assert ok.headers["x-content-type-options"] == "nosniff"
    assert ok.headers["x-frame-options"] == "SAMEORIGIN"


@pytest.mark.asyncio
async def test_require_api_key_and_signed_explorer_token(client: AsyncClient) -> None:
    # Flip AKE_REQUIRE_API_KEY=true dynamically
    os.environ["AKE_REQUIRE_API_KEY"] = "true"
    get_settings.cache_clear()
    reset_rate_limiters()

    # 1. Anonymous API request without X-AKE-Key is rejected with 401
    unauth = await client.get("/v1/places/lookup?query=Delhi")
    assert unauth.status_code == 401

    # 2. Tampered Explorer token is rejected with 401
    bad_exp = await client.get(
        "/v1/places/lookup?query=Delhi",
        headers={"X-AKE-Explorer": "9999999999.forgedsignature"},
    )
    assert bad_exp.status_code == 401

    # 3. Loading /explorer injects a valid short-lived signed Explorer token
    page = await client.get("/explorer")
    assert page.status_code == 200
    match = re.search(r"const EXPLORER_TOKEN = '([^']+)';", page.text)
    assert match is not None
    token = match.group(1)
    assert "__AKE_EXPLORER_TOKEN__" not in token

    ok_exp = await client.get(
        "/v1/places/lookup?query=Delhi",
        headers={"X-AKE-Explorer": token},
    )
    assert ok_exp.status_code == 200
    assert ok_exp.json()["data"]["name"] == "Delhi"

    # 4. Health check remains publicly accessible
    health = await client.get("/v1/health")
    assert health.status_code == 200

    os.environ["AKE_REQUIRE_API_KEY"] = "false"
    get_settings.cache_clear()
