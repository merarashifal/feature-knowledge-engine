#!/usr/bin/env python3
"""Antarman Knowledge Engine v2 — Standalone CLI Runner."""

import argparse
import asyncio

from app.core.auth import generate_raw_key
from app.db.models import ApiKey, Base
from app.db.session import get_engine, get_session_factory
from app.services.ingestion_service import (
    DATASET_FILES,
    download_geonames_file,
    ingest_admin1,
    ingest_admin2,
    ingest_countries,
    ingest_places_dump,
)
from app.services.seed_service import seed_baseline_data


async def _init_tables() -> None:
    engine = get_engine()
    async with engine.begin() as conn:
        await conn.run_sync(Base.metadata.create_all)


async def cmd_seed() -> None:
    await _init_tables()
    async with get_session_factory()() as db:
        res = await seed_baseline_data(db)
        print("Seeded baseline dataset:", res)


async def cmd_ingest(target: str) -> None:
    await _init_tables()
    async with get_session_factory()() as db:
        print("Downloading countryInfo, admin1, admin2...")
        c_file = await download_geonames_file(DATASET_FILES["country_info"])
        print("Countries:", await ingest_countries(db, c_file))

        a1_file = await download_geonames_file(DATASET_FILES["admin1"])
        await ingest_admin1(db, a1_file)

        a2_file = await download_geonames_file(DATASET_FILES["admin2"])
        print("Districts/Zilas:", await ingest_admin2(db, a2_file))

        if target in ("india", "all"):
            print("Downloading & ingesting India full dataset (IN.zip)...")
            in_file = await download_geonames_file(DATASET_FILES["india"])
            print("India result:", await ingest_places_dump(db, in_file))

        if target in ("global_cities", "all"):
            print("Downloading & ingesting Global International Cities (cities15000.zip)...")
            gl_file = await download_geonames_file(DATASET_FILES["global_cities"])
            print("Global result:", await ingest_places_dump(db, gl_file))


async def cmd_create_key(app_name: str, rate_limit: int, scopes: list[str]) -> None:
    await _init_tables()
    raw, prefix, hashed = generate_raw_key()
    async with get_session_factory()() as db:
        db.add(
            ApiKey(
                app_name=app_name,
                key_prefix=prefix,
                key_hash=hashed,
                scopes=scopes,
                rate_limit_per_min=rate_limit,
                is_active=True,
            )
        )
        await db.commit()
    print(f"Created API Key for {app_name}:")
    print(f"  X-AKE-Key: {raw}")
    print(f"  Scopes:    {scopes}")
    print(f"  Limit:     {rate_limit}/min")


def main() -> None:
    parser = argparse.ArgumentParser(description="Antarman Knowledge Engine v2 CLI")
    sub = parser.add_subparsers(dest="command", required=True)

    sub.add_parser("seed", help="Seed curated Indian Zilas/Talukas, international cities & 30km landmarks")

    p_ing = sub.add_parser("ingest", help="Download and stream GeoNames datasets into PostgreSQL")
    p_ing.add_argument("--target", choices=["india", "global_cities", "all"], default="all")

    p_key = sub.add_parser("create-key", help="Issue an X-AKE-Key for a third-party app")
    p_key.add_argument("--app", required=True)
    p_key.add_argument("--rate-limit", type=int, default=120)
    p_key.add_argument("--scopes", nargs="+", default=["read"])

    args = parser.parse_args()
    if args.command == "seed":
        asyncio.run(cmd_seed())
    elif args.command == "ingest":
        asyncio.run(cmd_ingest(args.target))
    elif args.command == "create-key":
        asyncio.run(cmd_create_key(args.app, args.rate_limit, args.scopes))


if __name__ == "__main__":
    main()
