"""Application settings loaded from environment variables or .env."""

from functools import lru_cache
from pathlib import Path
from typing import List

from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    model_config = SettingsConfigDict(
        env_prefix="AKE_",
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
    )

    app_name: str = "Antarman Knowledge Engine API"
    app_version: str = "2.0.0-alpha1"
    env: str = "development"
    debug: bool = False
    host: str = "0.0.0.0"
    port: int = 8000

    # Primary production database: PostgreSQL 16 + PostGIS + pg_trgm
    database_url: str = "postgresql+asyncpg://ake_user:ake_pass@127.0.0.1:5432/antarman_ake"
    sync_database_url: str = "postgresql+psycopg://ake_user:ake_pass@127.0.0.1:5432/antarman_ake"

    # Security & API access
    require_api_key: bool = False
    admin_master_key: str = "ake_master_dev_secret_change_me"
    cors_origins: List[str] = ["*"]
    rate_limit_default: int = 120

    # Spatial & landmark defaults
    default_radius_km: float = 30.0
    storage_dir: str = "./storage"

    @property
    def is_postgres(self) -> bool:
        return self.database_url.startswith("postgresql")

    @property
    def storage_path(self) -> Path:
        path = Path(self.storage_dir)
        path.mkdir(parents=True, exist_ok=True)
        return path


@lru_cache
def get_settings() -> Settings:
    return Settings()
