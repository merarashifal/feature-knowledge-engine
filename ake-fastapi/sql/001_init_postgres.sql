-- ============================================================================
-- Antarman Knowledge Engine (AKE) v2.0 — PostgreSQL 16 + PostGIS + pg_trgm
-- Zero WordPress. Engineered for 11M+ GeoNames rows & sub-10ms indexing.
-- ============================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE EXTENSION IF NOT EXISTS postgis;

-- 1. Countries
CREATE TABLE IF NOT EXISTS ake_country (
    id              BIGSERIAL PRIMARY KEY,
    uuid            UUID NOT NULL DEFAULT gen_random_uuid(),
    iso2            VARCHAR(2) NOT NULL,
    iso3            VARCHAR(3),
    name            VARCHAR(120) NOT NULL,
    official_name   VARCHAR(180),
    capital         VARCHAR(120),
    currency        VARCHAR(16),
    phone_code      VARCHAR(32),
    latitude        DOUBLE PRECISION,
    longitude       DOUBLE PRECISION,
    metadata        JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_country_uuid UNIQUE (uuid),
    CONSTRAINT uq_ake_country_iso2 UNIQUE (iso2)
);

CREATE INDEX IF NOT EXISTS idx_ake_country_name_trgm ON ake_country USING GIN (name gin_trgm_ops);

-- 2. States / First-Level Administrative Divisions (admin1)
CREATE TABLE IF NOT EXISTS ake_state (
    id              BIGSERIAL PRIMARY KEY,
    uuid            UUID NOT NULL DEFAULT gen_random_uuid(),
    country_id      BIGINT NOT NULL REFERENCES ake_country(id) ON DELETE CASCADE,
    name            VARCHAR(180) NOT NULL,
    code            VARCHAR(32),
    admin1_key      VARCHAR(40),
    state_type      VARCHAR(50) NOT NULL DEFAULT 'state',
    latitude        DOUBLE PRECISION,
    longitude       DOUBLE PRECISION,
    metadata        JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_state_uuid UNIQUE (uuid),
    CONSTRAINT uq_ake_state_admin1_key UNIQUE (admin1_key)
);

CREATE INDEX IF NOT EXISTS idx_ake_state_country ON ake_state (country_id);
CREATE INDEX IF NOT EXISTS idx_ake_state_name_trgm ON ake_state USING GIN (name gin_trgm_ops);

-- 3. Districts / Zila (admin2)
CREATE TABLE IF NOT EXISTS ake_district (
    id              BIGSERIAL PRIMARY KEY,
    uuid            UUID NOT NULL DEFAULT gen_random_uuid(),
    country_id      BIGINT NOT NULL REFERENCES ake_country(id) ON DELETE CASCADE,
    state_id        BIGINT NOT NULL REFERENCES ake_state(id) ON DELETE CASCADE,
    name            VARCHAR(180) NOT NULL,
    code            VARCHAR(40),
    admin2_key      VARCHAR(60),
    headquarters    VARCHAR(180),
    latitude        DOUBLE PRECISION,
    longitude       DOUBLE PRECISION,
    metadata        JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_district_uuid UNIQUE (uuid),
    CONSTRAINT uq_ake_district_admin2_key UNIQUE (admin2_key)
);

CREATE INDEX IF NOT EXISTS idx_ake_district_state ON ake_district (state_id);
CREATE INDEX IF NOT EXISTS idx_ake_district_country ON ake_district (country_id);
CREATE INDEX IF NOT EXISTS idx_ake_district_name_trgm ON ake_district USING GIN (name gin_trgm_ops);

-- 4. Master Places (Cities, Towns, Talukas/Tehsils, Villages)
CREATE TABLE IF NOT EXISTS ake_place (
    id              BIGSERIAL PRIMARY KEY,
    uuid            UUID NOT NULL DEFAULT gen_random_uuid(),
    geoname_id      BIGINT,
    country_id      BIGINT NOT NULL REFERENCES ake_country(id) ON DELETE CASCADE,
    state_id        BIGINT REFERENCES ake_state(id) ON DELETE SET NULL,
    district_id     BIGINT REFERENCES ake_district(id) ON DELETE SET NULL,
    name            VARCHAR(220) NOT NULL,
    asciiname       VARCHAR(220),
    slug            VARCHAR(255),
    place_type      VARCHAR(100) NOT NULL DEFAULT 'populated_place',
    feature_class   VARCHAR(4),
    feature_code    VARCHAR(16),
    latitude        DOUBLE PRECISION NOT NULL,
    longitude       DOUBLE PRECISION NOT NULL,
    geog            GEOGRAPHY(Point, 4326),
    elevation       INTEGER,
    timezone        VARCHAR(64),
    population      BIGINT NOT NULL DEFAULT 0,
    metadata        JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_place_uuid UNIQUE (uuid),
    CONSTRAINT uq_ake_place_geoname_id UNIQUE (geoname_id)
);

CREATE INDEX IF NOT EXISTS idx_ake_place_hierarchy ON ake_place (country_id, state_id, district_id);
CREATE INDEX IF NOT EXISTS idx_ake_place_type ON ake_place (place_type);
CREATE INDEX IF NOT EXISTS idx_ake_place_pop ON ake_place (population DESC);
CREATE INDEX IF NOT EXISTS idx_ake_place_name_lower ON ake_place (LOWER(name) text_pattern_ops);
CREATE INDEX IF NOT EXISTS idx_ake_place_ascii_lower ON ake_place (LOWER(asciiname) text_pattern_ops);
CREATE INDEX IF NOT EXISTS idx_ake_place_name_trgm ON ake_place USING GIN (name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_ake_place_ascii_trgm ON ake_place USING GIN (asciiname gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_ake_place_geog ON ake_place USING GIST (geog);

-- Trigger to auto-populate PostGIS geography point on insert/update
CREATE OR REPLACE FUNCTION ake_sync_place_geog() RETURNS TRIGGER AS $$
BEGIN
    IF NEW.latitude IS NOT NULL AND NEW.longitude IS NOT NULL THEN
        NEW.geog := ST_SetSRID(ST_MakePoint(NEW.longitude, NEW.latitude), 4326)::geography;
    END IF;
    NEW.updated_at := NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_ake_place_geog ON ake_place;
CREATE TRIGGER trg_ake_place_geog
BEFORE INSERT OR UPDATE ON ake_place
FOR EACH ROW EXECUTE FUNCTION ake_sync_place_geog();

-- 5. Vernacular & Multilingual Place Aliases (Devanagari, Tamil, Historic names)
CREATE TABLE IF NOT EXISTS ake_place_alias (
    id              BIGSERIAL PRIMARY KEY,
    place_id        BIGINT NOT NULL REFERENCES ake_place(id) ON DELETE CASCADE,
    language_code   VARCHAR(16) NOT NULL DEFAULT 'en',
    alias           VARCHAR(255) NOT NULL,
    is_preferred    BOOLEAN NOT NULL DEFAULT FALSE,
    is_historic     BOOLEAN NOT NULL DEFAULT FALSE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_place_alias UNIQUE (place_id, language_code, alias)
);

CREATE INDEX IF NOT EXISTS idx_ake_alias_place ON ake_place_alias (place_id);
CREATE INDEX IF NOT EXISTS idx_ake_alias_trgm ON ake_place_alias USING GIN (alias gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_ake_alias_lower ON ake_place_alias (LOWER(alias) text_pattern_ops);

-- 6. Knowledge Graph Entities (Temples, Historical Places, Monuments, Saints, Ghats, Rivers, Observatories)
CREATE TABLE IF NOT EXISTS ake_entity (
    id              BIGSERIAL PRIMARY KEY,
    uuid            UUID NOT NULL DEFAULT gen_random_uuid(),
    entity_type     VARCHAR(50) NOT NULL,
    name            VARCHAR(255) NOT NULL,
    slug            VARCHAR(255) NOT NULL,
    place_id        BIGINT REFERENCES ake_place(id) ON DELETE SET NULL,
    latitude        DOUBLE PRECISION,
    longitude       DOUBLE PRECISION,
    geog            GEOGRAPHY(Point, 4326),
    description     TEXT,
    metadata        JSONB NOT NULL DEFAULT '{}'::jsonb,
    ai_attributes   JSONB NOT NULL DEFAULT '{}'::jsonb,
    embedding       DOUBLE PRECISION[],
    status          VARCHAR(20) NOT NULL DEFAULT 'published',
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_entity_uuid UNIQUE (uuid),
    CONSTRAINT uq_ake_entity_slug UNIQUE (slug)
);

CREATE INDEX IF NOT EXISTS idx_ake_entity_type ON ake_entity (entity_type);
CREATE INDEX IF NOT EXISTS idx_ake_entity_place ON ake_entity (place_id);
CREATE INDEX IF NOT EXISTS idx_ake_entity_status ON ake_entity (status);
CREATE INDEX IF NOT EXISTS idx_ake_entity_geog ON ake_entity USING GIST (geog);
CREATE INDEX IF NOT EXISTS idx_ake_entity_name_trgm ON ake_entity USING GIN (name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_ake_entity_meta_gin ON ake_entity USING GIN (metadata);

CREATE OR REPLACE FUNCTION ake_sync_entity_geog() RETURNS TRIGGER AS $$
BEGIN
    IF NEW.latitude IS NOT NULL AND NEW.longitude IS NOT NULL THEN
        NEW.geog := ST_SetSRID(ST_MakePoint(NEW.longitude, NEW.latitude), 4326)::geography;
    END IF;
    NEW.updated_at := NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_ake_entity_geog ON ake_entity;
CREATE TRIGGER trg_ake_entity_geog
BEFORE INSERT OR UPDATE ON ake_entity
FOR EACH ROW EXECUTE FUNCTION ake_sync_entity_geog();

-- 7. Knowledge Graph Directed Weighted Relations
CREATE TABLE IF NOT EXISTS ake_entity_relation (
    id                BIGSERIAL PRIMARY KEY,
    source_entity_id  BIGINT NOT NULL REFERENCES ake_entity(id) ON DELETE CASCADE,
    target_entity_id  BIGINT NOT NULL REFERENCES ake_entity(id) ON DELETE CASCADE,
    relation_type     VARCHAR(64) NOT NULL,
    weight            NUMERIC(5,2) NOT NULL DEFAULT 1.00,
    metadata          JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_relation UNIQUE (source_entity_id, target_entity_id, relation_type)
);

CREATE INDEX IF NOT EXISTS idx_ake_rel_source ON ake_entity_relation (source_entity_id, relation_type);
CREATE INDEX IF NOT EXISTS idx_ake_rel_target ON ake_entity_relation (target_entity_id, relation_type);

-- 8. Third-Party Consumer API Keys & Rate Limits
CREATE TABLE IF NOT EXISTS ake_api_key (
    id                  BIGSERIAL PRIMARY KEY,
    uuid                UUID NOT NULL DEFAULT gen_random_uuid(),
    app_name            VARCHAR(120) NOT NULL,
    key_prefix          VARCHAR(16) NOT NULL,
    key_hash            CHAR(64) NOT NULL,
    scopes              JSONB NOT NULL DEFAULT '["read"]'::jsonb,
    rate_limit_per_min  INTEGER NOT NULL DEFAULT 120,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    last_used_at        TIMESTAMPTZ,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_ake_api_key_hash UNIQUE (key_hash)
);

-- 9. Dataset Ingestion Telemetry
CREATE TABLE IF NOT EXISTS ake_ingestion_log (
    id              BIGSERIAL PRIMARY KEY,
    dataset_name    VARCHAR(100) NOT NULL,
    status          VARCHAR(32) NOT NULL,
    records_total   BIGINT NOT NULL DEFAULT 0,
    entities_count  BIGINT NOT NULL DEFAULT 0,
    details         JSONB NOT NULL DEFAULT '{}'::jsonb,
    started_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    completed_at    TIMESTAMPTZ
);
