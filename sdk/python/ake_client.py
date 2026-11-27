"""
Antarman Knowledge Engine (AKE) — Official Python Client SDK.

Zero-dependency Python 3.8+ client library for Python microservices, AI report
generators, Jupyter notebooks, and backend applications.

Author: Antarman Technologies
License: MIT / GPL-2.0-or-later
"""

import json
import urllib.parse
import urllib.request
import urllib.error
from typing import Any, Dict, List, Optional, Union


class AkeClient:
    """Official Python Client for Antarman Knowledge Engine (AKE)."""

    def __init__(self, base_url: str, api_key: Optional[str] = None, timeout: int = 15):
        """
        Initialize AkeClient.

        :param base_url: Base URL of the AKE host (e.g. 'https://api.antarman.com')
        :param api_key: Optional secret API Key (e.g. 'ake_live_...')
        :param timeout: Request timeout in seconds.
        """
        self.base_url = base_url.rstrip("/")
        self.api_key = api_key.strip() if api_key else None
        self.timeout = timeout

    def lookup_horoscope_location(self, city_or_town: str, country_iso: str = "IN") -> Optional[Dict[str, Any]]:
        """
        Specialized Astrological & Panchang Location Lookup.

        Returns coordinates, timezone, elevation, LMT offset, and vernacular aliases.
        """
        res = self.get("/wp-json/ake/v1/places/lookup", {"query": city_or_town, "country": country_iso})
        return res.get("data")

    def search_places(
        self,
        query: str = "",
        country: Optional[str] = None,
        lat: Optional[float] = None,
        lng: Optional[float] = None,
        radius_km: float = 25.0,
        page: int = 1,
        per_page: int = 20,
    ) -> Dict[str, Any]:
        """Search places by text query and optional radial GPS bounds."""
        params: Dict[str, Any] = {"page": page, "per_page": per_page}
        if query:
            params["search"] = query
        if country:
            params["country"] = country
        if lat is not None and lng is not None:
            params["lat"] = lat
            params["lng"] = lng
            params["radius_km"] = radius_km
        return self.get("/wp-json/ake/v1/places", params)

    def get_hierarchy(
        self,
        country: Optional[str] = None,
        state: Optional[int] = None,
        district: Optional[int] = None,
        limit: int = 50,
    ) -> Dict[str, Any]:
        """Retrieve administrative hierarchy tree nodes."""
        params: Dict[str, Any] = {"limit": limit}
        if district:
            params["district"] = district
        elif state:
            params["state"] = state
        elif country:
            params["country"] = country
        return self.get("/wp-json/ake/v1/hierarchy", params)

    def get_entities(
        self,
        entity_type: Optional[str] = None,
        search: Optional[str] = None,
        page: int = 1,
        per_page: int = 20,
    ) -> Dict[str, Any]:
        """Search Knowledge Graph entities (temples, deities, festivals, rivers, mountains)."""
        params: Dict[str, Any] = {"page": page, "per_page": per_page}
        if entity_type:
            params["type"] = entity_type
        if search:
            params["search"] = search
        return self.get("/wp-json/ake/v1/entities", params)

    def get_entity(self, id_or_slug: Union[int, str]) -> Optional[Dict[str, Any]]:
        """Retrieve a single entity profile with its directed graph relations."""
        try:
            return self.get(f"/wp-json/ake/v1/entities/{urllib.parse.quote(str(id_or_slug))}")
        except urllib.error.HTTPError as e:
            if e.code == 404:
                return None
            raise

    def get_entity_subgraph(self, entity_id: Union[int, str], depth: int = 1) -> Dict[str, Any]:
        """Extract connected BFS subgraph cluster (nodes and edges) for AI narrative generation."""
        return self.get(f"/wp-json/ake/v1/entities/{urllib.parse.quote(str(entity_id))}/graph", {"depth": depth})

    def find_near(
        self,
        lat: float,
        lng: float,
        radius_km: float = 50.0,
        entity_type: Optional[str] = None,
        limit: int = 20,
    ) -> Dict[str, Any]:
        """Find sacred sites, temples, or features near given coordinates."""
        params: Dict[str, Any] = {"lat": lat, "lng": lng, "radius_km": radius_km, "limit": limit}
        if entity_type:
            params["type"] = entity_type
        return self.get("/wp-json/ake/v1/graph/search", params)

    def semantic_search(
        self,
        query: str,
        entity_type: Optional[str] = None,
        limit: int = 10,
        min_score: float = 0.05,
    ) -> Dict[str, Any]:
        """Natural language semantic vector search across lore and entities."""
        payload: Dict[str, Any] = {"query": query, "limit": limit, "min_score": min_score}
        if entity_type:
            payload["type"] = entity_type
        return self.post("/wp-json/ake/v1/ai/semantic-search", payload)

    def get_narrative(
        self,
        entity_id: Union[int, str],
        style: str = "astrological",
        depth: int = 1,
    ) -> Dict[str, Any]:
        """Synthesize an automated Knowledge Graph AI narrative / report."""
        return self.get(f"/wp-json/ake/v1/ai/narrative/{urllib.parse.quote(str(entity_id))}", {"style": style, "depth": depth})

    def trigger_ai_index(
        self,
        chunk_size: int = 200,
        reindex_all: bool = False,
    ) -> Dict[str, Any]:
        """Trigger batch vector embedding indexing on server."""
        return self.post("/wp-json/ake/v1/ai/index", {"chunk_size": chunk_size, "reindex_all": reindex_all})

    def get(self, endpoint: str, query: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        """Execute HTTP GET request."""
        url = self.base_url + endpoint
        if query:
            url += "?" + urllib.parse.urlencode(query)
        return self._request("GET", url)

    def post(self, endpoint: str, payload: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        """Execute HTTP POST request."""
        url = self.base_url + endpoint
        return self._request("POST", url, payload)

    def _request(self, method: str, url: str, payload: Optional[Dict[str, Any]] = None) -> Dict[str, Any]:
        """Low-level HTTP request transport using standard library urllib."""
        headers = {
            "Accept": "application/json",
            "User-Agent": "Antarman-AKE-Python-SDK/1.0",
        }
        if self.api_key:
            headers["Authorization"] = f"Bearer {self.api_key}"
            headers["X-AKE-Key"] = self.api_key

        data = None
        if payload is not None:
            data = json.dumps(payload).encode("utf-8")
            headers["Content-Type"] = "application/json"

        req = urllib.request.Request(url, data=data, headers=headers, method=method)

        try:
            with urllib.request.urlopen(req, timeout=self.timeout) as resp:
                raw_body = resp.read().decode("utf-8")
                return json.loads(raw_body)
        except urllib.error.HTTPError as e:
            raw_err = e.read().decode("utf-8")
            try:
                err_data = json.loads(raw_err)
                msg = err_data.get("message") or err_data.get("code") or str(e)
            except Exception:
                msg = raw_err or str(e)
            raise RuntimeError(f"AKE API Error (HTTP {e.code}): {msg}") from e
