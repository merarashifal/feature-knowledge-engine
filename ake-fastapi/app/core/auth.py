"""Zero-dependency SHA-256 API Key verification, signed Explorer tokens, per-IP & daily rate limiting."""

import hashlib
import hmac
import secrets
import time
from collections import defaultdict, deque
from datetime import datetime, timezone
from typing import Deque, Optional, Tuple

from fastapi import Depends, HTTPException, Request, Security, status
from fastapi.security import APIKeyHeader
from sqlalchemy import select
from sqlalchemy.ext.asyncio import AsyncSession

from app.config import get_settings
from app.db.models import ApiKey
from app.db.session import get_db

api_key_header = APIKeyHeader(name="X-AKE-Key", auto_error=False)
explorer_token_header = APIKeyHeader(name="X-AKE-Explorer", auto_error=False)

# Sliding window buckets keyed by bucket_id -> deque of epoch timestamps
_RATE_BUCKETS: dict[str, Deque[float]] = defaultdict(deque)
# Daily quota counters keyed by (bucket_id, YYYY-MM-DD) -> request count
_DAILY_USAGE: dict[Tuple[str, str], int] = defaultdict(int)


def generate_raw_key() -> tuple[str, str, str]:
    """Generate (raw_key, key_prefix, sha256_hash)."""
    raw = "ake_live_" + secrets.token_hex(20)
    prefix = raw[:14]
    hashed = hashlib.sha256(raw.encode("utf-8")).hexdigest()
    return raw, prefix, hashed


def hash_api_key(raw_key: str) -> str:
    return hashlib.sha256(raw_key.strip().encode("utf-8")).hexdigest()


def create_explorer_token(ttl_seconds: int = 7200) -> str:
    """Issue a short-lived HMAC-SHA256 token for the browser Place Explorer UI."""
    settings = get_settings()
    exp = int(time.time()) + ttl_seconds
    payload = f"explorer:{exp}"
    sig = hmac.new(
        settings.admin_master_key.encode("utf-8"),
        payload.encode("utf-8"),
        hashlib.sha256,
    ).hexdigest()
    return f"{exp}.{sig}"


def verify_explorer_token(token: str) -> bool:
    """Validate short-lived HMAC-SHA256 Explorer token."""
    if not token or "." not in token:
        return False
    exp_str, sig = token.split(".", 1)
    if not exp_str.isdigit():
        return False
    exp = int(exp_str)
    if exp < int(time.time()):
        return False
    settings = get_settings()
    payload = f"explorer:{exp}"
    expected = hmac.new(
        settings.admin_master_key.encode("utf-8"),
        payload.encode("utf-8"),
        hashlib.sha256,
    ).hexdigest()
    return secrets.compare_digest(sig, expected)


def _get_client_ip(request: Request) -> str:
    forwarded = request.headers.get("X-Forwarded-For")
    if forwarded:
        return forwarded.split(",")[0].strip()
    real_ip = request.headers.get("X-Real-IP")
    if real_ip:
        return real_ip.strip()
    return request.client.host if request.client else "unknown"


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


def _enforce_daily_quota(bucket_key: str, daily_limit: int) -> None:
    today = datetime.now(timezone.utc).strftime("%Y-%m-%d")
    key = (bucket_key, today)
    if _DAILY_USAGE[key] >= daily_limit:
        raise HTTPException(
            status_code=status.HTTP_429_TOO_MANY_REQUESTS,
            detail=f"Daily API quota exceeded ({daily_limit} requests/day).",
        )
    _DAILY_USAGE[key] += 1


def reset_rate_limiters() -> None:
    """Reset in-memory rate-limit and daily-quota buckets (for tests)."""
    _RATE_BUCKETS.clear()
    _DAILY_USAGE.clear()


async def verify_api_key(
    request: Request,
    header_key: Optional[str] = Security(api_key_header),
    explorer_token: Optional[str] = Security(explorer_token_header),
    db: AsyncSession = Depends(get_db),
) -> Optional[ApiKey]:
    """Validate X-AKE-Key (or signed Explorer token) + per-IP & daily quotas."""
    settings = get_settings()
    client_ip = _get_client_ip(request)
    raw_key = header_key or request.query_params.get("api_key")

    # 1. Always enforce global per-IP throttle to deter automated scraping
    _enforce_rate_limit(f"ip:{client_ip}", settings.ip_rate_limit_per_min)

    # 2. Check signed short-lived Explorer browser token if no API key provided
    if not raw_key and explorer_token:
        if verify_explorer_token(explorer_token):
            _enforce_rate_limit(f"exp:{client_ip}", settings.explorer_rate_limit_per_min)
            return ApiKey(
                app_name="explorer_ui",
                key_prefix="explorer",
                key_hash="explorer",
                scopes=["read"],
                rate_limit_per_min=settings.explorer_rate_limit_per_min,
                is_active=True,
            )
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail="Expired or invalid Explorer session token. Refresh /explorer.",
        )

    if not raw_key:
        if settings.require_api_key:
            raise HTTPException(
                status_code=status.HTTP_401_UNAUTHORIZED,
                detail="Missing X-AKE-Key header.",
            )
        return None

    # 3. Master Admin Key bypasses daily caps
    if secrets.compare_digest(raw_key, settings.admin_master_key):
        return ApiKey(
            app_name="master_admin",
            key_prefix="ake_master",
            key_hash="master",
            scopes=["read", "write", "admin"],
            rate_limit_per_min=10000,
            is_active=True,
        )

    # 4. Lookup SHA-256 hashed consumer key
    key_hash = hash_api_key(raw_key)
    stmt = select(ApiKey).where(ApiKey.key_hash == key_hash, ApiKey.is_active.is_(True))
    result = await db.execute(stmt)
    key_record = result.scalar_one_or_none()

    if key_record is None:
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Invalid or revoked X-AKE-Key.",
        )

    _enforce_rate_limit(f"key:{key_hash}", key_record.rate_limit_per_min)
    _enforce_daily_quota(f"key:{key_hash}", settings.daily_quota_default)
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

    key_record = await verify_api_key(request=request, header_key=raw_key, explorer_token=None, db=db)
    if key_record is None or "admin" not in (key_record.scopes or []):
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Insufficient permissions: admin scope required.",
        )
    return key_record
