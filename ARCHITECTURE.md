# Antarman Knowledge Engine (AKE) — Architecture Documentation

---

## 1. System Overview

**Antarman Knowledge Engine (AKE)** is a high-throughput, enterprise-scale knowledge graph and geospatial entity engine built as a native WordPress plugin. It serves as the authoritative, centralized data core powering astronomical computations, spiritual information networks, and AI-driven report generators across the Antarman ecosystem.

```
                              ┌────────────────────────────────────────────────────────┐
                              │                   Antarman Products                    │
                              │  MeraRashifal | ZodiacBee | Palm AI | Reports | Vastu  │
                              └───────────────────────────┬────────────────────────────┘
                                                          │ (Internal PHP API / REST v1)
                                                          ▼
┌──────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│                                     Antarman Knowledge Engine (AKE)                                      │
├────────────────────────────────┬────────────────────────────────────────┬───────────────────────────────┤
│        Ingestion Layer         │           Entity-Graph Core            │        Syndication Layer      │
│  - Remote Fetcher (Downloads)  │  - Master Places Catalog               │  - REST API (ake/v1)          │
│  - Format Parsers (GeoNames)   │  - Multilingual Vernacular Aliases     │  - Stream Exporters (GeoJSON) │
│  - Batch Queue Worker          │  - Universal Entity Graph & Edges      │  - Cache Acceleration Layer   │
└────────────────────────────────┴────────────────────────────────────────┴───────────────────────────────┘
                                                          │
                                                          ▼
                                ┌──────────────────────────────────────────────────┐
                                │           MySQL 8+ / MariaDB Database            │
                                │   14 Indexed Tables | JSON Metadata | UUID v4    │
                                └──────────────────────────────────────────────────┘
```

---

## 2. Core Architectural Principles

### 2.1 Knowledge-First Entity Modeling
Traditional CMS and directory plugins store data in rigid, column-heavy tables (e.g. `temple_opening_time`, `deity_weapon`). This breaks down as new categories are introduced.
AKE solves this by adopting a **hybrid relational-graph model**:
- Physical coordinates and administrative hierarchy are indexed in relational tables (`ake_country`, `ake_state`, `ake_district`, `ake_place`).
- Cultural, spiritual, and contextual nodes reside in `ake_entity`.
- Interconnections reside in `ake_entity_relation` with typed directed edges and weights.
- Unstructured or evolving attributes are stored in JSON `metadata` and `ai_attributes` columns.

### 2.2 Dual-Key Addressing (Performance & Distributed Stability)
- **Primary Keys:** Every record is assigned an unsigned 64-bit `BIGINT AUTO_INCREMENT` (`id`). This ensures maximum index density, clustered index locality, and sub-millisecond `JOIN` performance in MySQL InnoDB.
- **External Keys:** Every record is assigned an RFC 4122 **UUID v4** (`uuid`). This decouples external API consumers, remote sync agents, and future distributed microservices from auto-increment volatility.

### 2.3 Massive-Scale Geospatial Indexing
- The `ake_place` table is designed to scale beyond **1,000,000 places**.
- Multi-column composite indexes (`country_id`, `state_id`, `district_id`) optimize hierarchical browsing.
- Latitude and longitude columns use high-precision decimals (`decimal(10,8)` and `decimal(11,8)`) with composite B-Tree indexes for fast bounding box filtering and Haversine distance computations.

---

## 3. Subsystem Breakdown

### 3.1 Storage Guardian (`includes/class-storage.php`)
Manages filesystem persistence in `storage/`:
- `storage/cache/`: Accelerates parsed geospatial hierarchies and graph traversals.
- `storage/downloads/`: Staging area for remote archives (GeoNames `IN.zip`, etc.).
- `storage/exports/`: Holds exported JSON, GeoJSON, CSV, and SQL dumps.
- `storage/logs/`: Stores daily audit logs.
- **Security:** Injects `.htaccess` (`Require all denied` / `Deny from all`) and `index.php` in every directory to prevent unauthorized HTTP access.

### 3.2 Rotating Logger (`includes/class-logger.php`)
- Writes daily files: `storage/logs/ake-YYYY-MM-DD.log`.
- Log levels: `DEBUG` (100), `INFO` (200), `WARNING` (300), `ERROR` (400).
- Encodes timestamp (UTC), severity level, active memory footprint, message, and JSON context.
- Includes administrative UI for browsing daily logs, tail inspection, and AJAX log clearing.

### 3.3 Database Layer & Migration Manager (`class-db.php`, `class-version.php`)
- Uses WordPress `dbDelta()` for non-destructive, declarative schema deployment.
- Detects schema version mismatches on `admin_init` and executes incremental migrations without downtime.
- Records all schema changes in `ake_version_history`.

### 3.4 Queue & Job Architecture (`class-job.php`, `class-queue.php`)
- **`Job`**: Represents macro-level actions (e.g. "Ingest GeoNames India").
- **`Queue`**: Represents micro-tasks (chunks of 1,000 records).
- Worker processes claim tasks using atomic `UPDATE` queries, preventing race conditions.
- Handles failure retries and error logging.

### 3.5 REST API Gateway (`includes/class-rest.php`)
- Registers namespace `ake/v1`.
- Provides root schema discovery endpoint (`/wp-json/ake/v1/`).
- Extension points ready for entity endpoints, spatial search, and queue metrics.

---

## 4. Coding Standards & Security

- **PHP Compatibility:** Strict typing (`declare(strict_types=1);`), PHP 8.1+ native syntax.
- **No Inline SQL:** All database operations utilize `$wpdb->prepare()`.
- **Security Protocols:**
  - Nonce verification on all admin submissions and AJAX calls (`check_ajax_referer`).
  - Strict capability checks (`current_user_can('manage_options')`).
  - Output escaping with `esc_html()`, `esc_attr()`, `esc_url()`.
  - Input sanitization with `sanitize_text_field()`, `sanitize_key()`, `sanitize_file_name()`.
