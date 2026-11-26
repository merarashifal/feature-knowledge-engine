# Changelog

All notable changes to **Antarman Knowledge Engine (AKE)** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
