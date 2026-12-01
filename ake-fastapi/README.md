# Antarman Knowledge Engine (AKE) v2 — Standalone FastAPI + PostgreSQL 16 + PostGIS

**Zero WordPress. Zero CMS Bloat. \$0.00 Operating Cost.**

Designed as a high-throughput geospatial & cultural knowledge graph API for third-party consumers, **MeraRashifal.com**, **ZodiacBee.com**, **Palm Reading AI**, **Numerology/Vastu**, and **Panchang**.

---

## Why PostgreSQL 16 + `pg_trgm` + PostGIS?

| Workload | MySQL 8 | PostgreSQL 16 + `pg_trgm` + PostGIS |
| :--- | :--- | :--- |
| **Typo-tolerant Autocomplete (11M rows)** | Prefix-only `LIKE 'term%'`; `LIKE '%term%'` does full scan | **`GIN (gin_trgm_ops)`** answers fuzzy/substring/typo queries in `< 8ms` |
| **30 KM Landmark Proximity Search** | Bounding-box scan + per-row Haversine math | **PostGIS `GIST` R-Tree** (`ST_DWithin`) answers in `< 2ms` |
| **Knowledge Graph Metadata Filtering** | Slow JSON text parsing | Native **`JSONB` + `GIN`** indexing |
| **Operating Cost** | \$0.00 | **\$0.00** (100% open-source, self-hosted) |

---

## Key Features

1. **Strict Commercial Blacklist (`app/core/feature_codes.py`):** Drops shops, private offices (`BLDG`), sweet shops (`SHOP`), hotels (`HTL`), and commercial POIs globally during ingestion and queries.
2. **30 KM Landmark Touchpoints:** `/v1/places/lookup`, `/v1/astrology/location`, and `/v1/graph/search` return genuine heritage touchpoints (`temple`, `historical_place`, `monument`, `ghat`, `saint`, `river`, `observatory`) within 30 km.
3. **Full India Zila & Taluka + Global Coverage:** Supports `IN.zip` (all states, zilas/districts, talukas, towns, villages) + `cities15000.zip` (global international cities with IANA timezone & LMT offsets).
4. **Third-Party API Keys (`X-AKE-Key`):** SHA-256 hashed keys, scope enforcement (`read`, `write`, `admin`), and sliding-window per-minute rate limiting.
5. **Interactive Swagger Docs (`/docs`) & Place Explorer (`/explorer`)** included out of the box.

---

## Quick Start (Local Development)

```bash
cd ake-fastapi
pip install -r requirements.txt

# 1. Seed curated Indian Zilas, Talukas, international cities & 30km landmarks (uses SQLite or Postgres via .env)
AKE_DATABASE_URL="sqlite+aiosqlite:///./ake_local.db" python cli.py seed

# 2. Run API server
AKE_DATABASE_URL="sqlite+aiosqlite:///./ake_local.db" uvicorn app.main:app --reload --port 8000
```

Open in browser:
- Place Explorer: `http://127.0.0.1:8000/explorer`
- Swagger API Docs: `http://127.0.0.1:8000/docs`
- Varanasi Lookup: `http://127.0.0.1:8000/v1/astrology/location?query=Varanasi`
- Meerut Lookup: `http://127.0.0.1:8000/v1/astrology/location?query=Meerut`
- Delhi 30 KM Landmarks: `http://127.0.0.1:8000/v1/graph/search?lat=28.6519&lng=77.2315&radius_km=30`

---

## Production Deployment (Debian 12 VPS)

```bash
git clone https://github.com/merarashifal/feature-knowledge-engine.git /opt/antarman-knowledge-engine
cd /opt/antarman-knowledge-engine/ake-fastapi
sudo bash deploy/install_debian12.sh

# Import Full India (470k+ Zilas/Talukas/Villages) + International Cities
.venv/bin/python cli.py ingest --target all

# Issue API Key for a third-party client
.venv/bin/python cli.py create-key --app "MeraRashifal.com" --rate-limit 600
```
