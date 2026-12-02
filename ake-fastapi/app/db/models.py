"""SQLAlchemy 2.0 ORM models compatible with PostgreSQL 16 (production) & SQLite (local tests)."""

import uuid
from datetime import datetime, timezone
from typing import Any, Dict, List, Optional

from sqlalchemy import (
    BigInteger,
    Boolean,
    DateTime,
    Float,
    ForeignKey,
    Integer,
    JSON,
    Numeric,
    String,
    Text,
    UniqueConstraint,
)
from sqlalchemy.dialects.postgresql import ARRAY, JSONB, UUID as PG_UUID
from sqlalchemy.orm import DeclarativeBase, Mapped, mapped_column, relationship


def _utcnow() -> datetime:
    return datetime.now(timezone.utc)


def _new_uuid() -> str:
    return str(uuid.uuid4())


JsonType = JSON().with_variant(JSONB(), "postgresql")
EmbeddingType = JSON().with_variant(ARRAY(Float), "postgresql")
UuidType = String(36).with_variant(PG_UUID(as_uuid=False), "postgresql")


class Base(DeclarativeBase):
    pass


class Country(Base):
    __tablename__ = "ake_country"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    uuid: Mapped[str] = mapped_column(UuidType, unique=True, nullable=False, default=_new_uuid)
    iso2: Mapped[str] = mapped_column(String(2), unique=True, nullable=False, index=True)
    iso3: Mapped[Optional[str]] = mapped_column(String(3), nullable=True)
    name: Mapped[str] = mapped_column(String(120), nullable=False, index=True)
    official_name: Mapped[Optional[str]] = mapped_column(String(180), nullable=True)
    capital: Mapped[Optional[str]] = mapped_column(String(120), nullable=True)
    currency: Mapped[Optional[str]] = mapped_column(String(16), nullable=True)
    phone_code: Mapped[Optional[str]] = mapped_column(String(32), nullable=True)
    latitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True)
    longitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True)
    extra_meta: Mapped[Dict[str, Any]] = mapped_column("metadata", JsonType, default=dict, nullable=False)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, onupdate=_utcnow, nullable=False)

    states: Mapped[List["State"]] = relationship(back_populates="country", cascade="all, delete-orphan")


class State(Base):
    __tablename__ = "ake_state"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    uuid: Mapped[str] = mapped_column(UuidType, unique=True, nullable=False, default=_new_uuid)
    country_id: Mapped[int] = mapped_column(ForeignKey("ake_country.id", ondelete="CASCADE"), nullable=False, index=True)
    name: Mapped[str] = mapped_column(String(180), nullable=False, index=True)
    code: Mapped[Optional[str]] = mapped_column(String(32), nullable=True)
    admin1_key: Mapped[Optional[str]] = mapped_column(String(40), unique=True, nullable=True)
    state_type: Mapped[str] = mapped_column(String(50), default="state", nullable=False)
    latitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True)
    longitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True)
    extra_meta: Mapped[Dict[str, Any]] = mapped_column("metadata", JsonType, default=dict, nullable=False)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, onupdate=_utcnow, nullable=False)

    country: Mapped["Country"] = relationship(back_populates="states")
    districts: Mapped[List["District"]] = relationship(back_populates="state", cascade="all, delete-orphan")


class District(Base):
    __tablename__ = "ake_district"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    uuid: Mapped[str] = mapped_column(UuidType, unique=True, nullable=False, default=_new_uuid)
    country_id: Mapped[int] = mapped_column(ForeignKey("ake_country.id", ondelete="CASCADE"), nullable=False, index=True)
    state_id: Mapped[int] = mapped_column(ForeignKey("ake_state.id", ondelete="CASCADE"), nullable=False, index=True)
    name: Mapped[str] = mapped_column(String(180), nullable=False, index=True)
    code: Mapped[Optional[str]] = mapped_column(String(40), nullable=True)
    admin2_key: Mapped[Optional[str]] = mapped_column(String(60), unique=True, nullable=True)
    headquarters: Mapped[Optional[str]] = mapped_column(String(180), nullable=True)
    latitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True)
    longitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True)
    extra_meta: Mapped[Dict[str, Any]] = mapped_column("metadata", JsonType, default=dict, nullable=False)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, onupdate=_utcnow, nullable=False)

    state: Mapped["State"] = relationship(back_populates="districts")


class Place(Base):
    __tablename__ = "ake_place"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    uuid: Mapped[str] = mapped_column(UuidType, unique=True, nullable=False, default=_new_uuid)
    geoname_id: Mapped[Optional[int]] = mapped_column(BigInteger, unique=True, nullable=True, index=True)
    country_id: Mapped[int] = mapped_column(ForeignKey("ake_country.id", ondelete="CASCADE"), nullable=False, index=True)
    state_id: Mapped[Optional[int]] = mapped_column(ForeignKey("ake_state.id", ondelete="SET NULL"), nullable=True, index=True)
    district_id: Mapped[Optional[int]] = mapped_column(ForeignKey("ake_district.id", ondelete="SET NULL"), nullable=True, index=True)
    name: Mapped[str] = mapped_column(String(220), nullable=False, index=True)
    asciiname: Mapped[Optional[str]] = mapped_column(String(220), nullable=True, index=True)
    slug: Mapped[Optional[str]] = mapped_column(String(255), nullable=True, index=True)
    place_type: Mapped[str] = mapped_column(String(100), default="populated_place", nullable=False, index=True)
    feature_class: Mapped[Optional[str]] = mapped_column(String(4), nullable=True)
    feature_code: Mapped[Optional[str]] = mapped_column(String(16), nullable=True)
    latitude: Mapped[float] = mapped_column(Float, nullable=False, index=True)
    longitude: Mapped[float] = mapped_column(Float, nullable=False, index=True)
    elevation: Mapped[Optional[int]] = mapped_column(Integer, nullable=True)
    timezone: Mapped[Optional[str]] = mapped_column(String(64), nullable=True)
    population: Mapped[int] = mapped_column(BigInteger, default=0, nullable=False)
    extra_meta: Mapped[Dict[str, Any]] = mapped_column("metadata", JsonType, default=dict, nullable=False)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, onupdate=_utcnow, nullable=False)

    aliases: Mapped[List["PlaceAlias"]] = relationship(back_populates="place", cascade="all, delete-orphan")


class PlaceAlias(Base):
    __tablename__ = "ake_place_alias"
    __table_args__ = (UniqueConstraint("place_id", "language_code", "alias", name="uq_ake_place_alias"),)

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    place_id: Mapped[int] = mapped_column(ForeignKey("ake_place.id", ondelete="CASCADE"), nullable=False, index=True)
    language_code: Mapped[str] = mapped_column(String(16), default="en", nullable=False)
    alias: Mapped[str] = mapped_column(String(255), nullable=False, index=True)
    is_preferred: Mapped[bool] = mapped_column(Boolean, default=False, nullable=False)
    is_historic: Mapped[bool] = mapped_column(Boolean, default=False, nullable=False)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)

    place: Mapped["Place"] = relationship(back_populates="aliases")


class Entity(Base):
    __tablename__ = "ake_entity"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    uuid: Mapped[str] = mapped_column(UuidType, unique=True, nullable=False, default=_new_uuid)
    entity_type: Mapped[str] = mapped_column(String(50), nullable=False, index=True)
    name: Mapped[str] = mapped_column(String(255), nullable=False, index=True)
    slug: Mapped[str] = mapped_column(String(255), unique=True, nullable=False, index=True)
    place_id: Mapped[Optional[int]] = mapped_column(ForeignKey("ake_place.id", ondelete="SET NULL"), nullable=True, index=True)
    latitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True, index=True)
    longitude: Mapped[Optional[float]] = mapped_column(Float, nullable=True, index=True)
    description: Mapped[Optional[str]] = mapped_column(Text, nullable=True)
    extra_meta: Mapped[Dict[str, Any]] = mapped_column("metadata", JsonType, default=dict, nullable=False)
    ai_attributes: Mapped[Dict[str, Any]] = mapped_column(JsonType, default=dict, nullable=False)
    embedding: Mapped[Optional[List[float]]] = mapped_column(EmbeddingType, nullable=True)
    status: Mapped[str] = mapped_column(String(20), default="published", nullable=False, index=True)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)
    updated_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, onupdate=_utcnow, nullable=False)


class EntityRelation(Base):
    __tablename__ = "ake_entity_relation"
    __table_args__ = (UniqueConstraint("source_entity_id", "target_entity_id", "relation_type", name="uq_ake_relation"),)

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    source_entity_id: Mapped[int] = mapped_column(ForeignKey("ake_entity.id", ondelete="CASCADE"), nullable=False, index=True)
    target_entity_id: Mapped[int] = mapped_column(ForeignKey("ake_entity.id", ondelete="CASCADE"), nullable=False, index=True)
    relation_type: Mapped[str] = mapped_column(String(64), nullable=False, index=True)
    weight: Mapped[float] = mapped_column(Numeric(5, 2), default=1.00, nullable=False)
    extra_meta: Mapped[Dict[str, Any]] = mapped_column("metadata", JsonType, default=dict, nullable=False)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)


class ApiKey(Base):
    __tablename__ = "ake_api_key"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    uuid: Mapped[str] = mapped_column(UuidType, unique=True, nullable=False, default=_new_uuid)
    app_name: Mapped[str] = mapped_column(String(120), nullable=False)
    key_prefix: Mapped[str] = mapped_column(String(16), nullable=False)
    key_hash: Mapped[str] = mapped_column(String(64), unique=True, nullable=False)
    scopes: Mapped[List[str]] = mapped_column(JsonType, default=lambda: ["read"], nullable=False)
    rate_limit_per_min: Mapped[int] = mapped_column(Integer, default=120, nullable=False)
    is_active: Mapped[bool] = mapped_column(Boolean, default=True, nullable=False)
    last_used_at: Mapped[Optional[datetime]] = mapped_column(DateTime(timezone=True), nullable=True)
    created_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)


class IngestionLog(Base):
    __tablename__ = "ake_ingestion_log"

    id: Mapped[int] = mapped_column(BigInteger().with_variant(Integer, "sqlite"), primary_key=True, autoincrement=True)
    dataset_name: Mapped[str] = mapped_column(String(100), nullable=False)
    status: Mapped[str] = mapped_column(String(32), nullable=False)
    records_total: Mapped[int] = mapped_column(BigInteger, default=0, nullable=False)
    entities_count: Mapped[int] = mapped_column(BigInteger, default=0, nullable=False)
    details: Mapped[Dict[str, Any]] = mapped_column(JsonType, default=dict, nullable=False)
    started_at: Mapped[datetime] = mapped_column(DateTime(timezone=True), default=_utcnow, nullable=False)
    completed_at: Mapped[Optional[datetime]] = mapped_column(DateTime(timezone=True), nullable=True)
