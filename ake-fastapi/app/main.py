"""FastAPI Application Factory for Antarman Knowledge Engine (Zero WordPress)."""

from contextlib import asynccontextmanager
from pathlib import Path

from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import FileResponse, RedirectResponse

from app.api.v1.router import api_v1_router
from app.config import get_settings

STATIC_DIR = Path(__file__).resolve().parent / "static"


@asynccontextmanager
async def lifespan(app: FastAPI):
    settings = get_settings()
    settings.storage_path.mkdir(parents=True, exist_ok=True)
    yield


def create_app() -> FastAPI:
    settings = get_settings()

    app = FastAPI(
        title=settings.app_name,
        version=settings.app_version,
        description=(
            "Standalone, zero-cost Geospatial & Cultural Knowledge Graph API for "
            "MeraRashifal.com, ZodiacBee.com, Palm Reading AI, Panchang, and third-party consumers. "
            "Powered by PostgreSQL 16 + pg_trgm + PostGIS."
        ),
        docs_url="/docs",
        redoc_url="/redoc",
        lifespan=lifespan,
    )

    app.add_middleware(
        CORSMiddleware,
        allow_origins=settings.cors_origins,
        allow_credentials=True,
        allow_methods=["*"],
        allow_headers=["*"],
    )

    app.include_router(api_v1_router)

    @app.get("/", include_in_schema=False)
    async def root():
        return RedirectResponse(url="/explorer")

    @app.get("/explorer", include_in_schema=False)
    @app.get("/explorer/", include_in_schema=False)
    async def explorer_ui():
        return FileResponse(STATIC_DIR / "explorer.html", media_type="text/html")

    return app


app = create_app()
