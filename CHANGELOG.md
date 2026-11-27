# Changelog

All notable changes to **Antarman Knowledge Engine (AKE)** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.0-alpha6] - 2026-11-27

### Added
- **100% Free / Zero-Cost AI & Semantic Search Subsystem (`src/AI/`):**
  - **`EmbeddingProviderInterface` (`src/AI/Contracts/EmbeddingProviderInterface.php`):** Provider-agnostic contract for vector generation.
  - **`LocalTfIdfEmbeddingDriver` (`src/AI/Drivers/LocalTfIdfEmbeddingDriver.php`):** Pure PHP 8.1+ subword/character 3-gram feature-hashing driver with L2 unit normalization. Zero external API calls, zero dependencies, zero operating cost.
  - **`LocalOllamaEmbeddingDriver` (`src/AI/Drivers/LocalOllamaEmbeddingDriver.php`):** Optional driver for self-hosted free neural embedding models (e.g. `nomic-embed-text`, `bge-small`) via local Ollama.
  - **`VectorSearchEngine` (`src/AI/VectorSearchEngine.php`):** Mathematical Cosine Similarity search engine ranking entities directly in MySQL and PHP with zero external vector database dependencies.
  - **`GraphNarrativeEngine` (`src/AI/GraphNarrativeEngine.php`):** Zero-cost Knowledge Graph algorithmic storyteller generating rich astrological, pilgrimage, and cultural narrative reports via BFS cluster traversal.
  - **`SemanticIndexer` (`src/AI/SemanticIndexer.php`):** High-throughput, streaming batch vectorizer storing dense vector arrays into `ake_entity.ai_attributes`.
- **REST API v1 AI Endpoints (`includes/class-rest.php`):**
  - `POST /wp-json/ake/v1/ai/semantic-search` — Natural language semantic vector search.
  - `GET /wp-json/ake/v1/ai/narrative/{id}` — Algorithmic knowledge graph report generator.
  - `POST /wp-json/ake/v1/ai/index` — Batch vector embedding indexer.
- **WordPress Admin AI Center (`admin/views/ai.php`):**
  - Submenu **AI & Semantic Search** with real-time vector coverage telemetry, semantic search tester with similarity score pills, interactive AI narrative synthesizer, and batch vector indexing runner.
- **Standalone CLI AI Commands (`bin/ake`):**
  - `php bin/ake ai:search "<query>" [--limit=10] [--type=temple]`
  - `php bin/ake ai:narrative <entity_id> [--style=astrological|pilgrimage|cultural]`
  - `php bin/ake ai:index [--batch-size=200]`
- **SDK Updates for AI Operations (`sdk/`):**
  - Added `semanticSearch`, `getNarrative`, and `triggerAiIndex` across PHP, Python, and TypeScript SDKs.

---

## [1.0.0-alpha5] - 2026-11-27

### Added
- **Multi-Product API Key Authentication & Rate Limiting Subsystem (`src/Auth/`):**
  - **`ApiKeyManager` (`src/Auth/ApiKeyManager.php`):** Issues cryptographically secure 256-bit API keys with prefixing (`ake_live_...`), SHA-256 hash storage, access tier management (Standard, Pro, Unlimited), and file-backed sliding-window rate limiting.
  - **`ApiKeyMiddleware` (`src/Auth/ApiKeyMiddleware.php`):** Standalone HTTP request authenticator and rate-limiter for headless microservices, Docker containers, and standalone PHP execution.
  - **`Auth` Guard (`includes/class-auth.php`):** Intercepts WordPress REST API authentication (`rest_authentication_errors`), authenticating bearer tokens and verifying permissions for external consumer systems.
  - **Database Migration to Schema v101:** Added `ake_api_key` table with UUID v4, SHA-256 key hash, tier, sliding rate limit, permissions, origin controls, and telemetry counters.
- **Specialized Astrological & Hierarchy Endpoints (`includes/class-rest.php` & `src/Graph/`):**
  - **`HierarchyManager` (`src/Graph/HierarchyManager.php`):** Administrative tree query resolver (Country -> State -> District -> Places).
  - `GET /wp-json/ake/v1/places/lookup` & `/wp-json/ake/v1/astrology/location` — Purpose-built Vedic astrology endpoint returning high-precision GPS coordinates, IANA timezone, elevation, Local Mean Time (LMT) solar baseline offset, administrative hierarchy, and vernacular native script aliases.
  - `GET /wp-json/ake/v1/hierarchy` — Traversal endpoint for geographic administrative trees.
- **Official Client SDKs for Antarman Product Ecosystem (`sdk/`):**
  - **PHP Client SDK (`sdk/php/`):** Zero-dependency PHP 8.1+ client library (`AkeClient`) with fluent methods for MeraRashifal, ZodiacBee, and Palm Reading AI.
  - **Python Client SDK (`sdk/python/`):** Zero-dependency Python 3.8+ library (`ake_client.py`) using standard library for Python microservices and AI report pipelines.
  - **TypeScript Client SDK (`sdk/typescript/`):** Typed TypeScript/JavaScript library (`ake-client.ts`) for Node.js 18+, Next.js, and modern frontend apps.
- **WordPress Admin API Keys & Developer Center (`admin/views/api-keys.php`):**
  - Submenu **API Keys & SDKs** with interactive key generation modal, one-time secret key copy banner, instant revocation, and tabbed quickstart code snippets for all supported languages.
  - AJAX actions: `ake_create_api_key`, `ake_revoke_api_key`.
- **Standalone CLI Key Management (`bin/ake`):**
  - `php bin/ake key:create --name=<name> [--tier=standard] [--limit=60]`
  - `php bin/ake key:list`
  - `php bin/ake key:revoke <key_id>`

---

## [1.0.0-alpha4] - 2026-11-27

### Added
- **Full Dataset Export & Knowledge Syndication Pipeline (`src/Export/`):**
  - **`ExporterInterface` (`src/Export/ExporterInterface.php`):** Clean contract for streaming chunked format drivers.
  - **`GeoJsonExporter` (`src/Export/Drivers/GeoJsonExporter.php`):** RFC 7946 GeoJSON `FeatureCollection` streaming driver with `[longitude, latitude]` projection, properties mapping, and zero memory buildup.
  - **`JsonGraphExporter` (`src/Export/Drivers/JsonGraphExporter.php`):** Structured JSON Knowledge Graph dump streaming driver formatting nodes, metadata, and relations for external microservices and AI pipelines.
  - **`CsvExporter` (`src/Export/Drivers/CsvExporter.php`):** Tabular CSV streaming driver with UTF-8 BOM (`\xEF\xBB\xBF`) ensuring correct rendering of Indic scripts (Devanagari, Tamil, Telugu, etc.) in Excel and Pandas.
  - **`SqlExporter` (`src/Export/Drivers/SqlExporter.php`):** Bulk MySQL `INSERT` data dump driver with column escaping and transaction wrappers for offline database seeding and microservices.
  - **`ExportOrchestrator` (`src/Export/ExportOrchestrator.php`):** Cursor-based (`WHERE id > :last_id LIMIT :chunk`) zero-RAM streaming orchestrator with optional `.zip` compression, SHA-256 integrity checksums, and audit logging into `ake_export_log`.
- **WordPress Admin Export & Syndication Interface (`admin/views/exports.php`):**
  - Interactive export dashboard with live format tiles, target scope selector (`places`, `entities`, `entity_relation`, `country`, `state`, `district`), `.zip` compression checkbox, and real-time generation status alert.
  - Historical generated artifacts table showing file name, format, record count, file size, SHA-256 checksum, date, and secure download actions.
  - AJAX endpoint `ake_generate_export` and secure file streaming handler `admin_post_ake_download_export`.
- **REST API v1 Export Endpoints (`includes/class-rest.php`):**
  - `POST /wp-json/ake/v1/export/{format}` — Headless export trigger returning artifact metadata, record count, checksum, and secure download link.
  - `GET /wp-json/ake/v1/export/list` — Returns list of recent generated export artifacts.
- **Standalone CLI Export Command (`bin/ake`):**
  - `php bin/ake export --format=geojson|json|csv|sql --scope=places|entities|relations [--compress=1|0] [--batch-size=1000]`

---

## [1.0.0-alpha3] - 2026-11-27

### Added
- **Universal Knowledge Graph Domain Engine (`src/Graph/`):**
  - **`EntityManager` (`src/Graph/EntityManager.php`):** Decoupled repository for managing graph nodes (Temples, Deities, Festivals, Saints, Rivers, Mountains, Observatories, Pilgrimages) with dual-key UUID v4, JSON `metadata`, and AI narrative `ai_attributes`.
  - **`RelationManager` (`src/Graph/RelationManager.php`):** Directed, weighted relationship edge coordinator with Breadth-First-Search (BFS) subgraph cluster extraction (`get_subgraph`), designed for instant AI narrative and report context generation.
  - **`GraphSearch` (`src/Graph/GraphSearch.php`):** Radial spatial search finding temples, rivers, and sacred sites within a given radius from GPS or horoscope coordinates via Haversine calculation, plus pilgrimage circuit clustering.
  - **`AliasManager` (`src/Graph/AliasManager.php`):** Vernacular script indexing across Devanagari (Hindi, Sanskrit, Marathi), Tamil, Telugu, Kannada, Malayalam, Bengali, Gujarati, Punjabi, and Odia.
- **REST API v1 Expansion (`includes/class-rest.php`):**
  - `GET /wp-json/ake/v1/entities/{id}/graph` — Subgraph traversal cluster endpoint for external consumers and AI report engines.
  - `POST /wp-json/ake/v1/entities` — Create entities programmatically via REST.
  - `POST /wp-json/ake/v1/relations` — Link two entities with a directed edge (`located_in`, `dedicated_to`, `flows_through`, `celebrates`, etc.).
  - `DELETE /wp-json/ake/v1/relations/{id}` — Edge deletion endpoint.
  - `GET /wp-json/ake/v1/graph/search` — Spatial proximity search endpoint.
- **Standalone CLI Commands in `bin/ake`:**
  - `php bin/ake graph:entities [--type=temple] [--search=...]`
  - `php bin/ake graph:subgraph <entity_id> [--depth=1]`
  - `php bin/ake graph:link --source=X --target=Y --type=<type> [--weight=1.0]`
  - `php bin/ake graph:near --lat=X --lng=Y [--radius=50] [--type=temple]`
- **WordPress Admin UI Knowledge Graph Explorer:**
  - Dedicated admin screen `admin/views/entities.php` under submenu **Entities & Graph**.
  - Entity type filter pills, name search, entity creation modal, relationship linking form, and interactive cluster inspector modal.
  - AJAX actions: `ake_create_entity`, `ake_link_relation`, `ake_get_entity_subgraph`.

---

## [1.0.0-alpha2] - 2026-11-27

### Added
- **Decoupled Hexagonal Core & Multi-Environment Architecture (`src/`):**
  - Standalone contracts layer (`src/Contracts/`): `DatabaseInterface`, `HttpClientInterface`, `StorageInterface`, `LoggerInterface`.
  - Dual database adapters (`src/Adapters/`): `WordPressDatabaseAdapter` (for `$wpdb`) and `PdoDatabaseAdapter` (for headless MySQL 8 / MariaDB execution).
  - Dual HTTP adapters: `WordPressHttpAdapter` (for `wp_remote_*`) and `CurlHttpAdapter` (for high-speed cURL streaming).
  - Enhanced autoloader in `includes/class-loader.php` supporting standard PSR-4 paths in `src/`.
- **Zero-Memory Streaming Parser (`src/GeoNames/TsvStreamParser.php`):**
  - PHP generator-based chunked streaming reader capable of processing multi-gigabyte `.txt` and `.zip` archives with constant low RAM usage.
- **GeoNames Remote Asset Downloader (`src/GeoNames/GeoNamesDownloader.php`):**
  - Chunked file streaming downloader with audit logs recorded in `ake_download_log`.
  - One-click fetching of `countryInfo.txt`, `admin1CodesASCII.txt`, `admin2Codes.txt`, `IN.zip`, and custom country codes.
- **Multi-Phase GeoNames Ingestion Pipeline (`src/GeoNames/GeoNamesImporter.php`):**
  - Sequential ingestion: Countries -> States -> Districts -> Places -> Vernacular Alternate Names.
  - High-performance batch upsert engine (`INSERT ... ON DUPLICATE KEY UPDATE`) operating in 500-2000 row chunks.
  - Feature Code mapper (`src/GeoNames/FeatureCodeMapper.php`) translating GeoNames feature codes (`PPL`, `TPL`, `STM`, `HLL`, `OBS`, `GHAT`) into place types and auto-projecting sacred/cultural nodes into the Universal Knowledge Graph (`ake_entity`).
- **Standalone CLI Executable Binary (`bin/ake`):**
  - Full-featured CLI runner for headless, Docker, terminal, and microservice ingestion:
    - `php bin/ake stats`
    - `php bin/ake download:geonames --dataset=all`
    - `php bin/ake import:geonames --country=IN --batch-size=1000`
- **REST API v1 Live Endpoints (`includes/class-rest.php`):**
  - `GET /wp-json/ake/v1/places` (paginated text search and Haversine radial distance queries)
  - `GET /wp-json/ake/v1/places/{id}` (single place details + vernacular aliases)
  - `GET /wp-json/ake/v1/entities` (Knowledge Graph entity catalog by type e.g. temple, river, mountain)
  - `GET /wp-json/ake/v1/entities/{id}` (single entity + connected graph relations)
  - `POST /wp-json/ake/v1/import/geonames` (headless ingestion trigger endpoint)
- **Interactive Ingestion Control Room & Remote Staging UI:**
  - Modernized `admin/views/downloads.php` with one-click download buttons, status badges, and custom country support.
  - Modernized `admin/views/imports.php` with multi-stage progress tracking bar, country/batch-size selectors, and live terminal logging.
  - Enhanced `assets/js/admin.js` driving sequential AJAX phase execution without timeout.

---

## [1.0.0-alpha1] - 2026-11-13

### Added
- **Core Bootstrap & Autoloader:**
  - Standard WordPress plugin header, lifecycle hooks, and central `AKE\Engine` singleton (`knowledge-engine.php`).
  - PSR-4 and WordPress naming hybrid autoloader with zero runtime external dependencies (`includes/class-loader.php`).
  - Robust utility class featuring RFC 4122 UUID v4 generation, memory telemetry, and environment diagnostics (`includes/class-utils.php`).
  - Safe uninstaller preventing accidental data destruction (`uninstall.php`).
- **Storage Guardian Subsystem (`includes/class-storage.php`):**
  - Automatic directory tree provisioning: `storage/cache`, `storage/downloads`, `storage/exports`, and `storage/logs`.
  - Security hardening via auto-provisioned `.htaccess` and `index.php` blocking direct HTTP directory traversal.
  - Health audit APIs verifying file counts, disk footprints, and write permissions.
- **Rotating Logger Subsystem (`includes/class-logger.php`):**
  - Daily rotating log files (`ake-YYYY-MM-DD.log`) under `storage/logs/`.
  - RFC 5424 severity tiers: `DEBUG`, `INFO`, `WARNING`, and `ERROR`.
  - Memory footprint stamps and JSON-structured context encoding per log entry.
  - In-memory tail reader and administrative log-clearing facility.
- **Database Architecture & Schema Installer (`includes/class-db.php` & `includes/class-version.php`):**
  - Production-ready schema definitions for **14 core tables** utilizing WordPress `dbDelta()`:
    - `ake_country`, `ake_state`, `ake_district`, `ake_place`, `ake_place_alias`
    - `ake_entity`, `ake_entity_relation`
    - `ake_setting`, `ake_job`, `ake_queue`
    - `ake_import_log`, `ake_export_log`, `ake_download_log`, `ake_version_history`
  - Dual-key indexing: Internal `BIGINT UNSIGNED AUTO_INCREMENT` alongside external stable `CHAR(36) UUID v4`.
  - Composite indexes on geospatial hierarchies and coordinates for sub-millisecond lookups.
  - Automated migration engine with history tracking in `ake_version_history`.
- **Job & Queue Subsystems (`includes/class-job.php`, `includes/class-queue.php`):**
  - High-level job state coordinator (`Job`) tracking progress, item counts, and status transitions.
  - Non-blocking task queue (`Queue`) with priority scheduling and retry counts.
- **Import & Export Framework Stubs (`admin/class-import.php`, `admin/class-export.php`):**
  - `Importer_Interface` and driver registry: GeoNames, CSV, JSON, OpenStreetMap, Government datasets.
  - `Exporter_Interface` and format registry: JSON, CSV, GeoJSON, SQL.
- **Geospatial & Entity Taxonomies (`includes/class-region.php`, `includes/class-category.php`):**
  - Administrative boundary query helpers and Haversine radial distance search.
  - Universal classification taxonomy for Temples, Deities, Festivals, Saints, Rivers, Mountains, Observatories, etc.
  - Typed, weighted entity-relationship graph edge linkers.
- **Admin Dashboard & Navigation Suite (`admin/class-admin.php`, `admin/class-dashboard.php`):**
  - Top-level WordPress Admin Menu: *Knowledge Engine*.
  - Submenus: Dashboard, Downloads, Import, Export, Settings, Logs, Tools, About.
  - Real-time dashboard showing hardware limits, storage directory health, 14-table row/size metrics, queue statistics, and today's log tail.
  - Dedicated Audit Log viewer screen with daily file selector and AJAX log-purging.
  - WordPress Settings API integration (`admin/class-settings.php`, `admin/views/settings.php`).
- **REST API v1 Gateway (`includes/class-rest.php`):**
  - Root namespace registration for `ake/v1`.
  - Namespace discovery schema endpoint.
