# Antarman Knowledge Engine (AKE) — Python Client SDK

Official zero-dependency Python 3.8+ client library for Python microservices, AI report generators, Jupyter notebooks, and LangChain/LlamaIndex pipelines.

## Installation

No pip dependencies required! Simply drop `ake_client.py` into your application or package root.

## Usage

```python
from ake_client import AkeClient

client = AkeClient("https://api.antarman.com", api_key="ake_live_your_key_here")

# 1. Horoscope Location Coordinates & Timezone Lookup
location = client.lookup_horoscope_location("Ujjain", "IN")
print(f"Coordinates: {location['coordinates']}")
print(f"Timezone: {location['timezone']}")
print(f"LMT Offset: {location['astrological_basis']['lmt_offset_minutes']} minutes")

# 2. Extract Knowledge Graph Subgraph Cluster for LLM Context Prompting
cluster = client.get_entity_subgraph(location["id"], depth=2)
for node in cluster["nodes"]:
    print(f"- {node['name']} ({node['entity_type']})")

# 3. Find Nearby Temples or Sacred Ghats
nearby = client.find_near(23.1765, 75.7885, radius_km=15.0, entity_type="temple")
```
