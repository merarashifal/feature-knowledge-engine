"""Zero-Cost ($0.00) Semantic Vector Embedding & Knowledge Graph Narrative Engine.

Uses pure Python 128-dimensional subword 3-gram feature hashing with L2 normalization
and structural graph templates. Zero external paid APIs or LLM tokens required.
"""

import math
import re
import zlib
from typing import Any, Dict, List, Optional

DIMENSIONS = 128
_TOKEN_RE = re.compile(r"[a-z0-9\u0900-\u097f]+", re.UNICODE)


def embed_text(text: str, dims: int = DIMENSIONS) -> List[float]:
    """Generate L2-normalized 128-dim character 3-gram + unigram feature vector at $0.00 cost."""
    vec = [0.0] * dims
    cleaned = text.lower().strip()
    if not cleaned:
        return vec

    tokens = _TOKEN_RE.findall(cleaned)
    features: List[str] = []
    for tok in tokens:
        features.append(f"w:{tok}")
        if len(tok) >= 3:
            for i in range(len(tok) - 2):
                features.append(f"g:{tok[i:i+3]}")

    for feat in features:
        h = zlib.crc32(feat.encode("utf-8"))
        idx = h % dims
        sign = 1.0 if ((h >> 8) & 1) == 0 else -1.0
        weight = 2.0 if feat.startswith("w:") else 1.0
        vec[idx] += sign * weight

    norm = math.sqrt(sum(v * v for v in vec))
    if norm > 0.0:
        vec = [round(v / norm, 6) for v in vec]
    return vec


def cosine_similarity(vec_a: List[float], vec_b: List[float]) -> float:
    """Compute cosine similarity between two unit vectors."""
    if not vec_a or not vec_b or len(vec_a) != len(vec_b):
        return 0.0
    dot = sum(a * b for a, b in zip(vec_a, vec_b))
    return round(max(-1.0, min(1.0, dot)), 4)


def entity_to_corpus_text(
    name: str,
    entity_type: str,
    description: str,
    metadata: Dict[str, Any],
    ai_attributes: Dict[str, Any],
) -> str:
    """Flatten entity + metadata + astrological attributes into vectorizable corpus string."""
    parts = [name, entity_type, description or ""]
    for src in (metadata, ai_attributes):
        for k, v in (src or {}).items():
            if isinstance(v, list):
                parts.append(f"{k} {' '.join(str(x) for x in v)}")
            elif v is not None:
                parts.append(f"{k} {v}")
    return " ".join(parts)


def synthesize_narrative(
    entity_name: str,
    entity_type: str,
    description: str,
    place_name: Optional[str],
    state_name: Optional[str],
    metadata: Dict[str, Any],
    ai_attributes: Dict[str, Any],
    connected_nodes: List[Dict[str, Any]],
    style: str = "astrological",
) -> str:
    """Zero-cost deterministic report synthesizer from Knowledge Graph nodes."""
    loc = ", ".join(p for p in (place_name, state_name) if p) or "India"
    deity = metadata.get("deity")
    energy = ai_attributes.get("astrological_energy")
    remedy = ai_attributes.get("planetary_remedy")

    lines: List[str] = []
    if style == "astrological":
        lines.append(
            f"{entity_name} is a prominent {entity_type.replace('_', ' ')} located in {loc}."
        )
        if deity:
            lines.append(f"Presiding spiritual force: {deity}.")
        if energy:
            lines.append(f"Celestial & Planetary Resonance: {energy}.")
        if remedy:
            lines.append(f"Astrological Remedy & Significance: {remedy}")
    elif style == "pilgrimage":
        lines.append(
            f"Pilgrimage Guide — {entity_name} ({loc}): {description or 'Sacred heritage sanctuary.'}"
        )
        if metadata.get("tradition"):
            lines.append(f"Sacred Tradition: {metadata['tradition']}.")
    else:
        lines.append(f"{entity_name} ({loc}) — {description or entity_type}.")

    if connected_nodes:
        rel_summary = ", ".join(f"{n['name']} ({n['relation_type']})" for n in connected_nodes[:8])
        lines.append(f"Connected Knowledge Graph Nodes: {rel_summary}.")

    if description and style == "astrological":
        lines.append(description)

    return " ".join(lines)
