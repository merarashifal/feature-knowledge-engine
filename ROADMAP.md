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

## Phase 3: Universal Knowledge Graph & Entity Management (Completed in v1.0.0-alpha3)
- [x] Decoupled Entity Manager with JSON metadata & AI narrative attributes (`src/Graph/EntityManager.php`)
- [x] Directed Relationship Graph Builder with BFS Subgraph Traversal (`src/Graph/RelationManager.php`)
- [x] Geospatial Anchoring & Radial Proximity Search (`src/Graph/GraphSearch.php`)
- [x] Vernacular Multilingual Aliases (Devanagari, Tamil, Telugu, Kannada, Sanskrit, etc.) (`src/Graph/AliasManager.php`)
- [x] Graph Cluster Inspector & Entity Management UI (`admin/views/entities.php`)
- [x] Standalone CLI Knowledge Graph commands (`bin/ake graph:*`)
- [x] REST API v1 Subgraph Traversal (`/entities/{id}/graph`) and Edge Linking endpoints

---

## Phase 4: Full Export & Syndication Pipeline (Completed in v1.0.0-alpha4)
- [x] GeoJSON streaming exporter for GIS mapping layers (`src/Export/Drivers/GeoJsonExporter.php`)
- [x] Structured JSON Knowledge Graph dump generator (`src/Export/Drivers/JsonGraphExporter.php`)
- [x] CSV / Spreadsheet tabular exporter with Indic UTF-8 BOM (`src/Export/Drivers/CsvExporter.php`)
- [x] MySQL raw SQL dump generator for direct database transfers (`src/Export/Drivers/SqlExporter.php`)
- [x] Zero-memory cursor streaming orchestrator with SHA-256 checksums (`src/Export/ExportOrchestrator.php`)
- [x] Automated Zip archive compression and disk management
- [x] Interactive Export Management UI & Historical Artifacts Table (`admin/views/exports.php`)
- [x] Headless CLI Export Command (`bin/ake export`)
- [x] REST API v1 Export Endpoints (`POST /ake/v1/export/{format}`, `GET /ake/v1/export/list`)

---

## Phase 5: REST API & Ecosystem Integration (Completed in v1.0.0-alpha5)
- [x] Public and authenticated REST endpoints:
  - `GET /ake/v1/places` (Geospatial search, bounds, nearby places)
  - `GET /ake/v1/places/lookup` & `GET /ake/v1/astrology/location` (Horoscope coordinates, elevation, timezone, LMT offset)
  - `GET /ake/v1/entities` (Catalog search, filter by entity type)
  - `GET /ake/v1/entities/{id}/graph` (BFS Subgraph cluster traversal)
  - `GET /ake/v1/hierarchy` (Country -> State -> District -> Places relational tree)
- [x] Official SDK client libraries for Antarman consumers (*MeraRashifal*, *ZodiacBee*, *Palm Reading AI*, etc.):
  - PHP Client SDK (`sdk/php/src/AkeClient.php`)
  - Python Client SDK (`sdk/python/ake_client.py`)
  - TypeScript / Next.js SDK (`sdk/typescript/ake-client.ts`)
- [x] Multi-product API Key authentication and sliding-window rate-limiting (`src/Auth/ApiKeyManager.php`, `includes/class-auth.php`)
- [x] Admin API Keys & Developer Center with live code generation (`admin/views/api-keys.php`)
- [x] Headless CLI API Key management commands (`bin/ake key:*`)

---

## Phase 6: AI Enrichment & Semantic Search (Completed in v1.0.0-alpha6)
- [x] Provider-agnostic AI embedding hook interface (`src/AI/Contracts/EmbeddingProviderInterface.php`)
- [x] 100% Free Local Subword TF-IDF embedding driver (`src/AI/Drivers/LocalTfIdfEmbeddingDriver.php`)
- [x] Optional self-hosted Local Ollama driver (`src/AI/Drivers/LocalOllamaEmbeddingDriver.php`)
- [x] Dense vector attribute storage inside `ake_entity.ai_attributes`
- [x] Pure mathematical Cosine Similarity search engine (`src/AI/VectorSearchEngine.php`)
- [x] Zero-cost Knowledge Graph Algorithmic Narrative & Astrological Report Engine (`src/AI/GraphNarrativeEngine.php`)
- [x] Streaming batch vector indexer with telemetry (`src/AI/SemanticIndexer.php`)
- [x] REST API v1 AI endpoints (`/ai/semantic-search`, `/ai/narrative/{id}`, `/ai/index`)
- [x] WordPress Admin AI Hub view with semantic tester and live narrative synthesizer (`admin/views/ai.php`)
- [x] Headless CLI AI commands (`bin/ake ai:*`)
- [x] SDK client methods for AI operations across PHP, Python, and TypeScript
