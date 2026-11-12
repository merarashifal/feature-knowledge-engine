# Changelog

All notable changes to **Antarman Knowledge Engine (AKE)** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
