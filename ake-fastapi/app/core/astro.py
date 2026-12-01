"""Astronomical, timezone, and Local Mean Time (LMT) computation helpers."""

from datetime import datetime
from typing import Any, Dict, Optional
from zoneinfo import ZoneInfo

try:
    from timezonefinder import TimezoneFinder
    _TF: Optional[TimezoneFinder] = TimezoneFinder()
except Exception:
    _TF = None


COUNTRY_DEFAULT_TZ: dict[str, str] = {
    "IN": "Asia/Kolkata",
    "NP": "Asia/Kathmandu",
    "US": "America/New_York",
    "GB": "Europe/London",
    "AE": "Asia/Dubai",
    "CA": "America/Toronto",
    "AU": "Australia/Sydney",
    "SG": "Asia/Singapore",
    "DE": "Europe/Berlin",
    "FR": "Europe/Paris",
    "JP": "Asia/Tokyo",
}


def resolve_timezone_identifier(
    timezone_str: Optional[str],
    latitude: float,
    longitude: float,
    country_iso2: str = "IN",
) -> str:
    """Resolve reliable IANA timezone identifier for Indian and international cities."""
    if timezone_str and timezone_str.strip():
        return timezone_str.strip()

    if _TF is not None:
        detected = _TF.timezone_at(lng=longitude, lat=latitude)
        if detected:
            return detected

    return COUNTRY_DEFAULT_TZ.get(country_iso2.upper(), "UTC")


def compute_timezone_details(tz_identifier: str) -> Dict[str, Any]:
    """Compute exact numeric offset seconds, hours, and formatted GMT/UTC string."""
    offset_seconds = 19800
    gmt_offset = "+05:30"
    try:
        tz = ZoneInfo(tz_identifier)
        now = datetime.now(tz)
        delta = now.utcoffset()
        if delta is not None:
            offset_seconds = int(delta.total_seconds())
            sign = "+" if offset_seconds >= 0 else "-"
            abs_sec = abs(offset_seconds)
            hours, rem = divmod(abs_sec, 3600)
            minutes = rem // 60
            gmt_offset = f"{sign}{hours:02d}:{minutes:02d}"
    except Exception:
        pass

    return {
        "identifier": tz_identifier,
        "offset_seconds": offset_seconds,
        "offset_hours": round(offset_seconds / 3600.0, 2),
        "gmt_offset": gmt_offset,
    }


def compute_astrological_basis(
    latitude: float,
    longitude: float,
    tz_offset_hours: float,
    country_iso2: str = "IN",
) -> Dict[str, Any]:
    """Calculate astronomical coordinates, Standard Meridian, and Local Mean Time (LMT)."""
    # 4 minutes of time per degree of longitude
    lmt_minutes = round(longitude * 4.0, 2)
    total_sec = int(round(lmt_minutes * 60))
    sign = "+" if total_sec >= 0 else "-"
    abs_sec = abs(total_sec)
    hours, rem = divmod(abs_sec, 3600)
    minutes, seconds = divmod(rem, 60)
    lmt_string = f"{sign}{hours:02d}:{minutes:02d}:{seconds:02d}"

    # IST standard meridian is 82.5 E; general standard meridian = offset_hours * 15 deg
    standard_meridian = 82.5 if country_iso2.upper() == "IN" else round(tz_offset_hours * 15.0, 2)

    return {
        "longitude_deg": round(longitude, 6),
        "latitude_deg": round(latitude, 6),
        "standard_meridian": standard_meridian,
        "lmt_offset_minutes": lmt_minutes,
        "lmt_offset_string": lmt_string,
    }
