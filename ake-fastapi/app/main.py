"""FastAPI Application Factory for Antarman Knowledge Engine (Zero WordPress)."""

from contextlib import asynccontextmanager
from pathlib import Path

from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import HTMLResponse, RedirectResponse

from app.api.v1.router import api_v1_router
from app.config import get_settings
from app.core.auth import create_explorer_token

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
            "Powered by PostgreSQL + pg_trgm + PostGIS."
        ),
        docs_url="/docs" if settings.expose_docs else None,
        redoc_url="/redoc" if settings.expose_docs else None,
        openapi_url="/openapi.json" if settings.expose_docs else None,
        lifespan=lifespan,
    )

    app.add_middleware(
        CORSMiddleware,
        allow_origins=settings.cors_origins,
        allow_credentials=False,
        allow_methods=["GET", "POST", "DELETE", "OPTIONS"],
        allow_headers=["Content-Type", "X-AKE-Key", "X-AKE-Explorer"],
    )

    @app.middleware("http")
    async def add_security_headers(request: Request, call_next):
        response = await call_next(request)
        response.headers["X-Content-Type-Options"] = "nosniff"
        response.headers["X-Frame-Options"] = "SAMEORIGIN"
        response.headers["Referrer-Policy"] = "strict-origin-when-cross-origin"
        response.headers["Permissions-Policy"] = "geolocation=(), microphone=(), camera=()"
        return response

    app.include_router(api_v1_router)

    @app.get("/", include_in_schema=False)
    async def root():
        return RedirectResponse(url="/explorer")

    @app.get("/explorer", include_in_schema=False)
    @app.get("/explorer/", include_in_schema=False)
    async def explorer_ui():
        html = (STATIC_DIR / "explorer.html").read_text(encoding="utf-8")
        token = create_explorer_token(ttl_seconds=7200)
        html = html.replace("__AKE_EXPLORER_TOKEN__", token)
        return HTMLResponse(
            content=html,
            headers={"Cache-Control": "no-store"},
        )

    return app


app = create_app()
