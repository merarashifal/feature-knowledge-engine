"""High-throughput GeoNames Streaming Downloader & Importer for PostgreSQL 16.

Supports:
- Country metadata (countryInfo.txt)
- State / Admin1 codes (admin1CodesASCII.txt)
- Zila / District / Admin2 codes (admin2Codes.txt)
- Full India dump (IN.zip — all Cities, Zilas, Talukas, Villages)
- Global International Cities dump (cities15000.zip)
- Multilingual / Devanagari aliases (alternateNamesV2.zip)

Enforces global commercial blacklist (BLDG, HTL, SHOP, etc.) and auto-projects
cultural/spiritual landmarks into ake_entity.
"""

import csv
import io
import zipfile
from datetime import datetime, timezone
from pathlib import Path
from typing import Any, Dict, Iterable, List, Optional

import httpx
from sqlalchemy import select
from sqlalchemy.dialects.postgresql import insert as pg_insert
from sqlalchemy.ext.asyncio import AsyncSession

from app.config import get_settings
from app.core.ai import embed_text, entity_to_corpus_text
from app.core.feature_codes import is_blacklisted, resolve_entity_type, resolve_place_type
from app.db.models import Country, District, Entity, IngestionLog, Place, State

GEONAMES_BASE = "https://download.geonames.org/export/dump/"

DATASET_FILES = {
    "country_info": "countryInfo.txt",
    "admin1": "admin1CodesASCII.txt",
    "admin2": "admin2Codes.txt",
    "india": "IN.zip",
    "global_cities": "cities15000.zip",
}


async def download_geonames_file(filename: str, force: bool = False) -> Path:
    """Stream GeoNames dataset to local storage safely without high RAM footprint."""
    settings = get_settings()
    dl_dir = settings.storage_path / "geonames"
    dl_dir.mkdir(parents=True, exist_ok=True)
    target = dl_dir / filename
    if target.exists() and target.stat().st_size > 0 and not force:
        return target

    url = f"{GEONAMES_BASE}{filename}"
    async with httpx.AsyncClient(timeout=180.0, follow_redirects=True) as client:
        async with client.stream("GET", url) as resp:
            resp.raise_for_status()
            with target.open("wb") as fh:
                async for chunk in resp.aiter_bytes(chunk_size=1024 * 64):
                    fh.write(chunk)
    return target


def _iter_tsv_lines(path: Path) -> Iterable[List[str]]:
    """Yield tab-delimited fields from .txt or .zip archives using constant RAM."""
    if path.suffix.lower() == ".zip":
        with zipfile.ZipFile(path, "r") as zf:
            txt_names = [n for n in zf.namelist() if n.endswith(".txt") and "readme" not in n.lower()]
            if not txt_names:
                return
            with zf.open(txt_names[0], "r") as raw:
                text_stream = io.TextIOWrapper(raw, encoding="utf-8", errors="replace")
                reader = csv.reader(text_stream, delimiter="\t")
                for row in reader:
                    if row and not row[0].startswith("#"):
                        yield row
    else:
        with path.open("r", encoding="utf-8", errors="replace") as fh:
            reader = csv.reader(fh, delimiter="\t")
            for row in reader:
                if row and not row[0].startswith("#"):
                    yield row


async def _upsert_rows(db: AsyncSession, model: Any, rows: List[Dict[str, Any]], conflict_cols: List[str], update_cols: List[str]) -> None:
    if not rows:
        return
    # Deduplicate batch on conflict_cols to prevent Postgres CardinalityViolationError
    deduped: Dict[tuple, Dict[str, Any]] = {}
    for r in rows:
        key = tuple(r.get(c) for c in conflict_cols)
        deduped[key] = r
    clean_rows = list(deduped.values())

    is_pg = db.bind is not None and db.bind.dialect.name == "postgresql"
    if is_pg:
        stmt = pg_insert(model).values(clean_rows)
        set_map = {}
        for col in update_cols:
            db_col = model.__mapper__.columns[col].name if col in model.__mapper__.columns else col
            set_map[db_col] = getattr(stmt.excluded, db_col)
        stmt = stmt.on_conflict_do_update(
            index_elements=conflict_cols,
            set_=set_map,
        )
        await db.execute(stmt)
    else:
        for r in clean_rows:
            db.add(model(**r))
    await db.commit()


async def ingest_countries(db: AsyncSession, file_path: Path) -> int:
    rows = []
    for row in _iter_tsv_lines(file_path):
        if len(row) < 15:
            continue
        iso2, iso3, name = row[0].strip().upper(), row[1].strip().upper(), row[4].strip()
        if not iso2 or not name:
            continue
        rows.append(
            {
                "iso2": iso2,
                "iso3": iso3 or None,
                "name": name,
                "official_name": name,
                "capital": row[5].strip() or None,
                "currency": row[10].strip() or None,
                "phone_code": row[12].strip() or None,
                "extra_meta": {"continent": row[8], "languages": row[15] if len(row) > 15 else ""},
            }
        )
    await _upsert_rows(db, Country, rows, ["iso2"], ["iso3", "name", "capital", "currency", "phone_code", "extra_meta"])
    return len(rows)


async def ingest_admin1(db: AsyncSession, file_path: Path, country_filter: Optional[str] = None) -> int:
    countries = {c.iso2: c.id for c in (await db.execute(select(Country))).scalars().all()}
    rows = []
    total = 0
    for row in _iter_tsv_lines(file_path):
        if len(row) < 3 or "." not in row[0]:
            continue
        admin1_key = row[0].strip()
        iso2, code = admin1_key.split(".", 1)
        iso2 = iso2.upper()
        if country_filter and iso2 != country_filter.upper():
            continue
        cid = countries.get(iso2)
        if not cid:
            continue
        rows.append(
            {
                "country_id": cid,
                "name": row[1].strip()[:180],
                "code": code[:32],
                "admin1_key": admin1_key[:40],
                "state_type": "state",
            }
        )
        total += 1
        if len(rows) >= 1000:
            await _upsert_rows(db, State, rows, ["admin1_key"], ["name", "code"])
            rows.clear()
    await _upsert_rows(db, State, rows, ["admin1_key"], ["name", "code"])
    return total


async def ingest_admin2(db: AsyncSession, file_path: Path, country_filter: Optional[str] = None) -> int:
    """Import Zilas / Districts (admin2) mapped directly to States."""
    countries = {c.iso2: c.id for c in (await db.execute(select(Country))).scalars().all()}
    states = {s.admin1_key: s.id for s in (await db.execute(select(State))).scalars().all() if s.admin1_key}

    rows = []
    total = 0
    for row in _iter_tsv_lines(file_path):
        if len(row) < 3 or row[0].count(".") < 2:
            continue
        admin2_key = row[0].strip()
        parts = admin2_key.split(".")
        iso2, a1, a2 = parts[0].upper(), parts[1], parts[2]
        if country_filter and iso2 != country_filter.upper():
            continue
        cid = countries.get(iso2)
        sid = states.get(f"{iso2}.{a1}")
        if not cid or not sid:
            continue
        rows.append(
            {
                "country_id": cid,
                "state_id": sid,
                "name": row[1].strip()[:180],
                "code": a2[:40],
                "admin2_key": admin2_key[:60],
                "headquarters": row[2].strip()[:180],
            }
        )
        total += 1
        if len(rows) >= 1000:
            await _upsert_rows(db, District, rows, ["admin2_key"], ["name", "headquarters"])
            rows.clear()
    await _upsert_rows(db, District, rows, ["admin2_key"], ["name", "headquarters"])
    return total


async def ingest_places_dump(
    db: AsyncSession,
    file_path: Path,
    batch_size: int = 1000,
) -> Dict[str, int]:
    """Stream GeoNames places dump into PostgreSQL with commercial blacklist & Zila resolution."""
    countries = {c.iso2: c.id for c in (await db.execute(select(Country))).scalars().all()}
    states = {s.admin1_key: s.id for s in (await db.execute(select(State))).scalars().all() if s.admin1_key}
    districts = {d.admin2_key: d.id for d in (await db.execute(select(District))).scalars().all() if d.admin2_key}

    log = IngestionLog(dataset_name=file_path.name, status="running")
    db.add(log)
    await db.commit()

    places_count = 0
    skipped_commercial = 0
    entities_count = 0
    place_batch: List[Dict[str, Any]] = []
    entity_batch: List[Dict[str, Any]] = []

    for row in _iter_tsv_lines(file_path):
        if len(row) < 18:
            continue
        f_class = row[6].strip()
        f_code = row[7].strip()

        if is_blacklisted(f_class, f_code):
            skipped_commercial += 1
            continue

        iso2 = row[8].strip().upper()
        cid = countries.get(iso2)
        if not cid:
            continue

        geoname_id = int(row[0])
        name = row[1].strip()[:220]
        asciiname = row[2].strip()[:220]
        lat = float(row[4])
        lng = float(row[5])
        a1 = row[10].strip()
        a2 = row[11].strip()
        sid = states.get(f"{iso2}.{a1}") if a1 else None
        did = districts.get(f"{iso2}.{a1}.{a2}") if (a1 and a2) else None
        pop = int(row[14]) if row[14].strip().isdigit() else 0
        elev = int(row[15]) if row[15].strip().lstrip("-").isdigit() else None
        tz = row[17].strip() or None
        place_type = resolve_place_type(f_class, f_code, pop)

        place_batch.append(
            {
                "geoname_id": geoname_id,
                "country_id": cid,
                "state_id": sid,
                "district_id": did,
                "name": name,
                "asciiname": asciiname or name,
                "slug": f"{name.lower().replace(' ', '-')[:200]}-{geoname_id}",
                "place_type": place_type,
                "feature_class": f_class[:4],
                "feature_code": f_code[:16],
                "latitude": lat,
                "longitude": lng,
                "elevation": elev,
                "timezone": tz,
                "population": pop,
                "extra_meta": {"dem": row[16] if len(row) > 16 else ""},
            }
        )
        places_count += 1

        entity_type = resolve_entity_type(f_class, f_code)
        if entity_type:
            desc = f"Heritage {entity_type.replace('_', ' ')} at GeoNames #{geoname_id} ({name})"
            meta = {"source": "geonames", "geoname_id": geoname_id, "feature_code": f_code}
            entity_batch.append(
                {
                    "entity_type": entity_type,
                    "name": name[:255],
                    "slug": f"{name.lower().replace(' ', '-')[:200]}-{geoname_id}",
                    "latitude": lat,
                    "longitude": lng,
                    "description": desc,
                    "extra_meta": meta,
                    "ai_attributes": {},
                    "embedding": embed_text(entity_to_corpus_text(name, entity_type, desc, meta, {})),
                    "status": "published",
                }
            )
            entities_count += 1

        if len(place_batch) >= batch_size:
            await _upsert_rows(
                db,
                Place,
                place_batch,
                ["geoname_id"],
                ["name", "asciiname", "place_type", "state_id", "district_id", "latitude", "longitude", "elevation", "timezone", "population"],
            )
            place_batch.clear()

        if len(entity_batch) >= batch_size:
            await _upsert_rows(
                db,
                Entity,
                entity_batch,
                ["slug"],
                ["name", "entity_type", "latitude", "longitude", "description", "embedding"],
            )
            entity_batch.clear()

    await _upsert_rows(
        db,
        Place,
        place_batch,
        ["geoname_id"],
        ["name", "asciiname", "place_type", "state_id", "district_id", "latitude", "longitude", "elevation", "timezone", "population"],
    )
    await _upsert_rows(
        db,
        Entity,
        entity_batch,
        ["slug"],
        ["name", "entity_type", "latitude", "longitude", "description", "embedding"],
    )

    log.status = "completed"
    log.records_total = places_count
    log.entities_count = entities_count
    log.details = {"skipped_commercial": skipped_commercial}
    log.completed_at = datetime.now(timezone.utc)
    await db.commit()

    return {
        "places_imported": places_count,
        "entities_projected": entities_count,
        "skipped_commercial": skipped_commercial,
    }
