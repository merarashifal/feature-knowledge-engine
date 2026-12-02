"""Shared pytest fixtures for async FastAPI endpoint testing."""

import os
from pathlib import Path
from typing import AsyncGenerator

import pytest
import pytest_asyncio
from httpx import ASGITransport, AsyncClient

from app.config import get_settings
from app.core.auth import reset_rate_limiters
from app.db.models import Base
from app.db.session import get_engine, get_session_factory, reset_engine
from app.services.seed_service import seed_baseline_data


@pytest_asyncio.fixture(scope="function")
async def client(tmp_path: Path) -> AsyncGenerator[AsyncClient, None]:
    db_file = tmp_path / "test_ake.db"
    os.environ["AKE_DATABASE_URL"] = f"sqlite+aiosqlite:///{db_file.as_posix()}"
    os.environ["AKE_SYNC_DATABASE_URL"] = f"sqlite:///{db_file.as_posix()}"
    os.environ["AKE_REQUIRE_API_KEY"] = "false"
    os.environ["AKE_ADMIN_MASTER_KEY"] = "test_master_secret"

    reset_rate_limiters()
    get_settings.cache_clear()
    reset_engine()

    engine = get_engine()
    async with engine.begin() as conn:
        await conn.run_sync(Base.metadata.create_all)

    async with get_session_factory()() as db:
        await seed_baseline_data(db)

    from app.main import create_app

    app = create_app()
    transport = ASGITransport(app=app)
    async with AsyncClient(transport=transport, base_url="http://testserver") as ac:
        yield ac

    await engine.dispose()
    reset_engine()
    get_settings.cache_clear()
