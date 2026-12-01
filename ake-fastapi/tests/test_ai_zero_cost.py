"""Tests for Zero-Cost Semantic Vector Search & Knowledge Graph Narrative Engine."""

import pytest
from httpx import AsyncClient


@pytest.mark.asyncio
async def test_semantic_search_zero_cost(client: AsyncClient) -> None:
    r = await client.post(
        "/v1/ai/semantic-search",
        json={"query": "Jyotirlinga shrine Lord Shiva Ganga Moksha", "limit": 3},
    )
    assert r.status_code == 200
    body = r.json()
    assert body["operating_cost"] == "$0.00"
    assert len(body["results"]) >= 1
    assert body["results"][0]["slug"] == "kashi-vishwanath-temple"


@pytest.mark.asyncio
async def test_narrative_synthesis_zero_cost(client: AsyncClient) -> None:
    r = await client.get("/v1/ai/narrative/kashi-vishwanath-temple?style=astrological")
    assert r.status_code == 200
    body = r.json()
    assert body["operating_cost"] == "$0.00"
    assert "Varanasi" in body["narrative"]
    assert "Lord Shiva" in body["narrative"]
    assert len(body["connected_nodes"]) >= 1
