# Antarman Knowledge Engine (AKE) — Database Schema & Data Dictionary

All tables are created using WordPress `dbDelta()` with `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.

Table Prefix: `{$wpdb->prefix}ake_`

---

## 1. Schema Diagram

```mermaid
erDiagram
    ake_country ||--o{ ake_state : "contains"
    ake_state ||--o{ ake_district : "contains"
    ake_district ||--o{ ake_place : "contains"
    ake_place ||--o{ ake_place_alias : "vernacular aliases"
    ake_place ||--o{ ake_entity : "spatial anchor"
    ake_entity ||--o{ ake_entity_relation : "source entity"
    ake_entity ||--o{ ake_entity_relation : "target entity"
    ake_job ||--o{ ake_queue : "batched tasks"
    ake_job ||--o{ ake_import_log : "audit logs"
    ake_job ||--o{ ake_export_log : "audit logs"

    ake_country {
        bigint id PK
        char(36) uuid UK
        varchar(2) iso2 UK
        varchar(3) iso3
        varchar(100) name
        decimal latitude
        decimal longitude
        longtext metadata
    }

    ake_state {
        bigint id PK
        char(36) uuid UK
        bigint country_id FK
        varchar(150) name
        varchar(20) code
    }

    ake_district {
        bigint id PK
        char(36) uuid UK
        bigint state_id FK
        bigint country_id FK
        varchar(150) name
    }

    ake_place {
        bigint id PK
        char(36) uuid UK
        bigint country_id FK
        bigint state_id FK
        bigint district_id FK
        varchar(200) name
        varchar(200) asciiname
        varchar(100) place_type
        decimal latitude
        decimal longitude
        bigint population
        bigint geoname_id
    }

    ake_entity {
        bigint id PK
        char(36) uuid UK
        varchar(50) entity_type
        varchar(255) name
        varchar(255) slug
        bigint place_id FK
        longtext metadata
        longtext ai_attributes
    }

    ake_entity_relation {
        bigint id PK
        bigint source_entity_id FK
        bigint target_entity_id FK
        varchar(50) relation_type
        decimal weight
        longtext metadata
    }
```

---

## 2. Table Specifications

### 2.1 `ake_country`
Master catalog of global nations.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `iso2` `varchar(2) not null` (UK)
- `iso3` `varchar(3) default null` (Index)
- `name` `varchar(100) not null` (Index)
- `official_name` `varchar(150) default null`
- `capital` `varchar(100) default null`
- `currency` `varchar(10) default null`
- `phone_code` `varchar(20) default null`
- `latitude` `decimal(10,8) default null`
- `longitude` `decimal(11,8) default null`
- `metadata` `longtext default null` (JSON)
- `created_at` / `updated_at`

### 2.2 `ake_state`
First-level administrative subdivisions (States, Provinces, Regions).
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `country_id` `bigint(20) unsigned not null` (Index)
- `name` `varchar(150) not null` (Index)
- `code` `varchar(20) default null` (Index)
- `type` `varchar(50) default 'state'`
- `latitude` / `longitude` `decimal`
- `metadata` `longtext default null` (JSON)

### 2.3 `ake_district`
Second-level administrative subdivisions (Districts, Counties, Municipalities).
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `state_id` `bigint(20) unsigned not null` (Index)
- `country_id` `bigint(20) unsigned not null` (Index)
- `name` `varchar(150) not null` (Index)
- `headquarters` `varchar(150) default null`
- `latitude` / `longitude` `decimal`
- `metadata` `longtext default null` (JSON)

### 2.4 `ake_place`
Core geospatial catalog for cities, towns, villages, tehsils, and inhabited places.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `country_id` `bigint(20) unsigned not null`
- `state_id` `bigint(20) unsigned default null`
- `district_id` `bigint(20) unsigned default null`
- `name` `varchar(200) not null`
- `asciiname` `varchar(200) default null`
- `place_type` `varchar(100) not null default 'populated_place'` (Index)
- `latitude` `decimal(10,8) not null`
- `longitude` `decimal(11,8) not null`
- `elevation` `int(11) default null`
- `timezone` `varchar(50) default null`
- `population` `bigint(20) default null`
- `geoname_id` `bigint(20) unsigned default null` (Index)
- `metadata` `longtext default null` (JSON)
- **Key Indexes:**
  - `idx_country_state_district` on `(country_id, state_id, district_id)`
  - `idx_coordinates` on `(latitude, longitude)`
  - Prefix indexes on `name(50)` and `asciiname(50)`

### 2.5 `ake_place_alias`
Vernacular scripts (Devanagari, Tamil, Bengali, Telugu), historic and alternate names.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `place_id` `bigint(20) unsigned not null` (Index)
- `language_code` `varchar(10) not null default 'en'`
- `alias` `varchar(255) not null` (Prefix index `alias(50)`)
- `is_preferred` `tinyint(1) not null default 0`
- `is_historic` `tinyint(1) not null default 0`

### 2.6 `ake_entity`
Universal Knowledge Graph master table.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `entity_type` `varchar(50) not null` (Index: `temple`, `deity`, `festival`, `saint`, `river`, `mountain`, etc.)
- `name` `varchar(255) not null`
- `slug` `varchar(255) not null` (Prefix index `slug(50)`)
- `place_id` `bigint(20) unsigned default null` (Index)
- `description` `longtext default null`
- `metadata` `longtext default null` (JSON)
- `ai_attributes` `longtext default null` (JSON: Embeddings, summary vectors, LLM context)
- `status` `varchar(20) not null default 'published'` (Index)

### 2.7 `ake_entity_relation`
Directed edge table linking arbitrary graph entities.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `source_entity_id` `bigint(20) unsigned not null`
- `target_entity_id` `bigint(20) unsigned not null`
- `relation_type` `varchar(50) not null`
- `weight` `decimal(5,2) not null default 1.00`
- `metadata` `longtext default null` (JSON)
- **Key Indexes:**
  - `idx_source_relation` on `(source_entity_id, relation_type)`
  - `idx_target_relation` on `(target_entity_id, relation_type)`
  - `idx_relation_type` on `(relation_type)`

### 2.8 `ake_setting`
Isolated configuration key-value storage.
- `setting_key` `varchar(100) not null` (PK)
- `setting_value` `longtext not null`
- `autoload` `tinyint(1) not null default 1`

### 2.9 `ake_job`
High-level batch job definitions.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `job_type` `varchar(50) not null` (Index)
- `title` `varchar(255) not null`
- `total_items`, `processed_items`, `failed_items` `bigint(20) unsigned`
- `status` `varchar(20) not null default 'pending'` (Index)
- `initiated_by` `bigint(20) unsigned`
- `started_at` / `finished_at` `datetime`
- `metadata` `longtext default null` (JSON)

### 2.10 `ake_queue`
Asynchronous chunk task executor.
- `id` `bigint(20) unsigned not null auto_increment` (PK)
- `uuid` `char(36) not null` (UK)
- `job_id` `bigint(20) unsigned not null`
- `task_type` `varchar(50) not null`
- `payload` `longtext not null` (JSON)
- `priority` `tinyint(3) unsigned not null default 5` (Index)
- `status` `varchar(20) not null default 'pending'` (Index)
- `attempts`, `max_attempts` `tinyint(3) unsigned`
- `error_message` `text default null`
- `scheduled_at`, `started_at`, `completed_at`

### 2.11 `ake_import_log`
Audit records for import operations.
- `id`, `job_id`, `source`, `batch_number`, `records_processed`, `records_failed`, `details` (JSON), `created_at`.

### 2.12 `ake_export_log`
Generated export artifacts audit.
- `id`, `job_id`, `format`, `file_name`, `file_size`, `record_count`, `checksum`, `created_at`.

### 2.13 `ake_download_log`
Remote asset download tracking.
- `id`, `source_url`, `local_path`, `file_size`, `http_status`, `duration_seconds`, `status`, `created_at`.

### 2.14 `ake_version_history`
Database migration execution ledger.
- `id`, `version`, `db_version`, `migration_script`, `execution_time_ms`, `status`, `executed_at`.
