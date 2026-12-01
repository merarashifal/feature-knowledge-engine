"""Zero-dependency SHA-256 API Key verification & sliding-window rate limiter."""

import hashlib
import secrets
import time
from collections import defaultdict, deque
from datetime import datetime, timezone
from typing import Deque, Optional

from fastapi import Depends, HTTPException, Request, Security, status
from fastapi.security import APIKeyHeader
from sqlalchemy import select
from sqlalchemy.ext.asyncio import AsyncSession

from app.config import get_settings
from app.db.models import ApiKey
from app.db.session import get_db

api_key_header = APIKeyHeader(name="X-AKE-Key", auto_error=False)

# Sliding window buckets keyed by key_hash -> deque of epoch timestamps
_RATE_BUCKETS: dict[str, Deque[float]] = defaultdict(deque)


def generate_raw_key() -> tuple[str, str, str]:
    """Generate (raw_key, key_prefix, sha256_hash)."""
    raw = "ake_live_" + secrets.token_hex(20)
    prefix = raw[:14]
    hashed = hashlib.sha256(raw.encode("utf-8")).hexdigest()
    return raw, prefix, hashed


def hash_api_key(raw_key: str) -> str:
    return hashlib.sha256(raw_key.strip().encode("utf-8")).hexdigest()


def _enforce_rate_limit(bucket_key: str, limit_per_min: int) -> None:
    now = time.monotonic()
    window = _RATE_BUCKETS[bucket_key]
    cutoff = now - 60.0
    while window and window[0] < cutoff:
        window.popleft()
    if len(window) >= limit_per_min:
        raise HTTPException(
            status_code=status.HTTP_429_TOO_MANY_REQUESTS,
            detail=f"Rate limit exceeded ({limit_per_min} requests/minute).",
        )
    window.append(now)


async def verify_api_key(
    request: Request,
    header_key: Optional[str] = Security(api_key_header),
    db: AsyncSession = Depends(get_db),
) -> Optional[ApiKey]:
    """Validate X-AKE-Key when provided or when AKE_REQUIRE_API_KEY=true."""
    settings = get_settings()
    raw_key = header_key or request.query_params.get("api_key")

    if not raw_key:
        if settings.require_api_key:
            raise HTTPException(
                status_code=status.HTTP_401_UNAUTHORIZED,
                detail="Missing X-AKE-Key header.",
            )
        return None

    # Allow master admin key immediately
    if secrets.compare_digest(raw_key, settings.admin_master_key):
        return ApiKey(
            app_name="master_admin",
            key_prefix="ake_master",
            key_hash="master",
            scopes=["read", "write", "admin"],
            rate_limit_per_min=10000,
            is_active=True,
        )

    key_hash = hash_api_key(raw_key)
    stmt = select(ApiKey).where(ApiKey.key_hash == key_hash, ApiKey.is_active.is_(True))
    result = await db.execute(stmt)
    key_record = result.scalar_one_or_none()

    if key_record is None:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Invalid or revoked X-AKE-Key.",
        )

    _enforce_rate_limit(key_hash, key_record.rate_limit_per_min)
    key_record.last_used_at = datetime.now(timezone.utc)
    await db.commit()
    return key_record


async def require_admin_access(
    request: Request,
    header_key: Optional[str] = Security(api_key_header),
    db: AsyncSession = Depends(get_db),
) -> ApiKey:
    """Require valid admin scope or master key for write/key-management endpoints."""
    settings = get_settings()
    raw_key = header_key or request.query_params.get("api_key")
    if not raw_key:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Admin X-AKE-Key required.",
        )

    if secrets.compare_digest(raw_key, settings.admin_master_key):
        return ApiKey(
            app_name="master_admin",
            key_prefix="ake_master",
            key_hash="master",
            scopes=["read", "write", "admin"],
            rate_limit_per_min=10000,
            is_active=True,
        )

    key_record = await verify_api_key(request=request, header_key=raw_key, db=db)
    if key_record is None or "admin" not in (key_record.scopes or []):
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Insufficient permissions: admin scope required.",
        )
    return key_record
