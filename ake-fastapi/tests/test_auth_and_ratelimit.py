"""Tests for Third-Party API Keys, Scopes & Sliding-Window Rate Limiting."""

import pytest
from httpx import AsyncClient


@pytest.mark.asyncio
async def test_api_key_lifecycle_and_rate_limit(client: AsyncClient) -> None:
    headers = {"X-AKE-Key": "test_master_secret"}

    # 1. Unauthorized without master/admin key
    unauth = await client.post("/v1/admin/keys", json={"app_name": "UnauthorizedApp"})
    assert unauth.status_code == 401

    # 2. Issue third-party key with tight rate limit (10/min)
    created = await client.post(
        "/v1/admin/keys",
        headers=headers,
        json={"app_name": "ZodiacBee.com", "scopes": ["read"], "rate_limit_per_min": 10},
    )
    assert created.status_code == 201
    key_data = created.json()
    raw_key = key_data["api_key"]
    key_id = key_data["id"]
    assert raw_key.startswith("ake_live_")

    # 3. Valid key works for reads
    ok_resp = await client.get("/v1/places/lookup?query=Delhi", headers={"X-AKE-Key": raw_key})
    assert ok_resp.status_code == 200

    # 4. Read-only key cannot access admin key issuance
    forbidden = await client.post(
        "/v1/admin/keys",
        headers={"X-AKE-Key": raw_key},
        json={"app_name": "RogueApp"},
    )
    assert forbidden.status_code == 403

    # 5. Sliding-window rate limit triggers HTTP 429 after 10 calls/min (steps 3 & 4 used 2 slots)
    for _ in range(8):
        ok_n = await client.get("/v1/places/lookup?query=Delhi", headers={"X-AKE-Key": raw_key})
        assert ok_n.status_code == 200
    limited = await client.get("/v1/places/lookup?query=Delhi", headers={"X-AKE-Key": raw_key})
    assert limited.status_code == 429

    # 6. Revoke key and confirm access blocked
    revoked = await client.delete(f"/v1/admin/keys/{key_id}", headers=headers)
    assert revoked.status_code == 200

    blocked = await client.get("/v1/places/lookup?query=Delhi", headers={"X-AKE-Key": raw_key})
    assert blocked.status_code == 403
