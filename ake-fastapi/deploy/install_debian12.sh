#!/usr/bin/env bash
set -euo pipefail

# One-shot Debian 12 VPS installer for Antarman Knowledge Engine v2
# Installs PostgreSQL 16 + PostGIS + pg_trgm + Python 3.11 FastAPI + systemd + Nginx (Zero WordPress)

APP_DIR="/opt/antarman-knowledge-engine"
DB_NAME="antarman_ake"
DB_USER="ake_user"
DB_PASS="${AKE_DB_PASS:-$(openssl rand -hex 16)}"
MASTER_KEY="${AKE_MASTER_KEY:-ake_master_$(openssl rand -hex 16)}"

echo "=== 1. Installing PostgreSQL, PostGIS, Python & Nginx ==="
apt-get update
apt-get install -y postgresql postgresql-contrib postgis python3 python3-venv python3-pip nginx git curl

echo "=== 2. Provisioning PostgreSQL Database & Extensions ==="
sudo -u postgres psql -c "DO \$\$ BEGIN IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = '${DB_USER}') THEN CREATE ROLE ${DB_USER} WITH LOGIN PASSWORD '${DB_PASS}'; END IF; END \$\$;"
sudo -u postgres psql -c "SELECT 1 FROM pg_database WHERE datname = '${DB_NAME}'" | grep -q 1 || sudo -u postgres createdb -O "${DB_USER}" "${DB_NAME}"
sudo -u postgres psql -d "${DB_NAME}" -f "${APP_DIR}/ake-fastapi/sql/001_init_postgres.sql"
sudo -u postgres psql -d "${DB_NAME}" -c "GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO ${DB_USER}; GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO ${DB_USER};"

echo "=== 3. Setting up Python Virtualenv & Dependencies ==="
cd "${APP_DIR}/ake-fastapi"
python3 -m venv .venv
.venv/bin/pip install --upgrade pip
.venv/bin/pip install -r requirements.txt

cat > .env <<EOF
AKE_ENV=production
AKE_DEBUG=false
AKE_HOST=127.0.0.1
AKE_PORT=8000
AKE_DATABASE_URL=postgresql+asyncpg://${DB_USER}:${DB_PASS}@127.0.0.1:5432/${DB_NAME}
AKE_SYNC_DATABASE_URL=postgresql+psycopg://${DB_USER}:${DB_PASS}@127.0.0.1:5432/${DB_NAME}
AKE_REQUIRE_API_KEY=false
AKE_ADMIN_MASTER_KEY=${MASTER_KEY}
AKE_DEFAULT_RADIUS_KM=30.0
EOF

echo "=== 4. Seeding Curated Baseline & 30 KM Landmarks ==="
.venv/bin/python cli.py seed

echo "=== 5. Installing systemd service & Nginx Reverse Proxy ==="
cp deploy/ake-api.service /etc/systemd/system/ake-api.service
systemctl daemon-reload
systemctl enable --now ake-api

cp deploy/nginx-ake.conf /etc/nginx/sites-available/ake-api
ln -sf /etc/nginx/sites-available/ake-api /etc/nginx/sites-enabled/ake-api
nginx -t && systemctl reload nginx

echo "=== Deployment Complete! ==="
echo "Master Admin Key: ${MASTER_KEY}"
echo "Next: run '.venv/bin/python cli.py ingest --target all' to import full India + Global cities."
