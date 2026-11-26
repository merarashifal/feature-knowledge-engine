# Antarman Knowledge Engine (AKE) — Product Roadmap

---

## Phase 1: Core Framework & Foundation (Current Release: v1.0.0-alpha1)
- [x] Plugin Bootstrap & Singleton Engine
- [x] Dynamic Autoloader & Hook Registrar
- [x] Storage Guardian & Security Hardening (`.htaccess`, `index.php`)
- [x] Rotating Logger Engine (RFC 5424, daily log files, tail reader)
- [x] Complete Database Schema (14 Tables via `dbDelta()`)
- [x] Dual-Key Addressing (Auto-Increment + UUID v4)
- [x] Version Manager & Automated Migration Framework
- [x] Background Job & Queue Architecture
- [x] Import / Export Framework Architecture
- [x] Admin Dashboard Suite & Real-Time Telemetry
- [x] Settings API Framework
- [x] Empty REST API Namespace (`ake/v1`)
- [x] Architectural & Database Documentation

---

## Phase 2: GeoNames & Geospatial Ingestion (Completed in v1.0.0-alpha2)
- [x] Decoupled Hexagonal Core & Multi-Environment Architecture (Pure PHP 8.1+ standalone support)
- [x] GeoNames Remote Downloader (Automated retrieval of `countryInfo.txt`, `admin1CodesASCII.txt`, `admin2Codes.txt`, `IN.zip`, `{ISO}.zip`)
- [x] Zip extraction and streaming parser (Memory-efficient line-by-line streaming reading via PHP Generators)
- [x] Country, State, District, and Place relational mapper with batch upserts
- [x] Vernacular alternate names importer (`alternateNames.zip` / `alternateNamesV2.zip`)
- [x] Knowledge Graph auto-projection from GeoNames Feature Codes (`TPL`, `STM`, `MT`, `OBS`, `GHAT`)
- [x] Standalone CLI binary (`bin/ake`) for headless terminal/Docker ingestion
- [x] REST API v1 endpoints for `/places`, `/places/{id}`, `/entities`, `/entities/{id}`, and `/import/geonames`
- [x] Interactive Ingestion Control Room with real-time multi-stage progress tracking

---

## Phase 3: Universal Knowledge Graph & Entity Management
- [ ] Entity CRUD admin interfaces (Temples, Deities, Festivals, Saints, Rivers, Mountains, etc.)
- [ ] Directed relationship graph builder (linking Temples to Deities, Saints to Yatras)
- [ ] Geospatial anchoring: Associating entities with places or coordinate points
- [ ] Vernacular multilingual aliases management (Devanagari, Tamil, Telugu, Kannada, etc.)
- [ ] Fast search index for prefix, fuzzy, and phonetic name queries

---

## Phase 4: Full Export & Syndication Pipeline
- [ ] GeoJSON streaming exporter for GIS mapping layers
- [ ] Structured JSON Knowledge Graph dump generator
- [ ] CSV / Spreadsheet tabular exporter with filters
- [ ] MySQL raw SQL dump generator for direct database transfers
- [ ] Background export jobs with zip compression and download links

---

## Phase 5: REST API & Ecosystem Integration
- [ ] Public and authenticated REST endpoints:
  - `GET /ake/v1/places` (Geospatial search, bounds, nearby places)
  - `GET /ake/v1/entities` (Catalog search, filter by entity type)
  - `GET /ake/v1/entities/{id}/graph` (Subgraph traversal)
  - `GET /ake/v1/hierarchy` (Country -> State -> District tree)
- [ ] SDK & Helper wrappers for Antarman consumers (*MeraRashifal*, *ZodiacBee*, *Palm Reading AI*, etc.)
- [ ] API Key authentication and rate-limiting options

---

## Phase 6: AI Enrichment & Semantic Search
- [ ] Provider-agnostic AI embedding hook interface (OpenAI, Gemini, Local HuggingFace)
- [ ] Vector attribute storage in `ake_entity.ai_attributes`
- [ ] Semantic vector similarity search extension
- [ ] Automated LLM-based lore summarization and cross-reference discovery
