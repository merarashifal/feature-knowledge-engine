# Antarman Knowledge Engine (AKE)

**Antarman Knowledge Engine (AKE)** is an enterprise-grade, high-throughput WordPress plugin and knowledge graph engine. It serves as the authoritative geospatial and knowledge repository powering multiple products across the Antarman ecosystem:

- [MeraRashifal.com](https://merarashifal.com)
- [ZodiacBee.com](https://zodiacbee.com)
- Palm Reading AI
- Numerology
- Panchang & Muhurta Services
- Horoscope APIs
- AI Report Generators
- Baby Names
- Vastu Shastra Engines
- Future AI & Machine Learning Services

---

## Technical Specifications

- **Plugin Name:** Antarman Knowledge Engine
- **Plugin Slug:** `antarman-knowledge-engine`
- **Plugin Prefix:** `ake_`
- **PHP Namespace:** `AKE`
- **PHP Version Requirement:** PHP 8.1+
- **Database Requirement:** MySQL 8.0+ / MariaDB 10.5+
- **Coding Standards:** Strict WordPress Coding Standards (WPCS)
- **Architecture:** Zero-dependency runtime, Object-Oriented PHP, Prepared SQL, Nonce verification, Capability checks, Batch processing queue, REST API ready.

---

## Directory Architecture

```
knowledge-engine/
├── admin/               # Admin menus, dashboard, settings, and UI views
├── assets/              # Static styling, JavaScript, and brand assets
├── datasets/            # Static and downloaded source datasets
├── docs/                # Architecture, database schema, and roadmap guides
├── includes/            # Core framework, storage guardian, logger, queue, DB installer
├── languages/           # Translation and internationalization catalog
├── storage/             # Protected filesystem runtime storage
│   ├── cache/           # Transient and query acceleration cache
│   ├── downloads/       # Staging area for remote datasets (e.g., GeoNames)
│   ├── exports/         # Generated exports (JSON, CSV, GeoJSON, SQL)
│   └── logs/            # Daily rotating RFC-5424 compliant log files
├── templates/           # Reusable rendering fragments
└── tests/               # Unit and integration test suites
```

---

## License

GPL-2.0-or-later. Distributed under the terms of the GNU General Public License.
