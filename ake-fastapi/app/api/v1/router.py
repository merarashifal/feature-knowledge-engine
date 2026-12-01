"""Aggregated API v1 Router."""

from fastapi import APIRouter

from app.api.v1 import admin, ai, graph, health, places

api_v1_router = APIRouter(prefix="/v1")
api_v1_router.include_router(health.router)
api_v1_router.include_router(places.router)
api_v1_router.include_router(graph.router)
api_v1_router.include_router(ai.router)
api_v1_router.include_router(admin.router)
