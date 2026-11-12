# Antarman Knowledge Engine (AKE)

**Antarman Knowledge Engine (AKE)** is an enterprise-grade, high-throughput WordPress plugin and semantic knowledge graph. It serves as the central geospatial and knowledge repository powering multiple products across the Antarman ecosystem:

- [MeraRashifal.com](https://merarashifal.com) — Geospatial Muhurta and horoscope location calculations
- [ZodiacBee.com](https://zodiacbee.com) — Worldwide birth chart coordinates and timezone alignment
- Palm Reading AI — Cultural and regional demographic modeling
- Numerology & Vastu — Spatial orientation calculations and directional rules
- Panchang & Muhurta — Micro-local sunrise, sunset, and astronomical transit systems
- AI Report Generators — Contextual narrative reports enriched with cultural and temple lore
- Baby Names — Etymological and regional multilingual repository
- Future AI & Machine Learning Services

---

## Technical Specifications

- **Version:** `1.0.0-alpha1`
- **Plugin Slug:** `antarman-knowledge-engine`
- **Plugin Prefix:** `ake_`
- **PHP Namespace:** `AKE`
- **Minimum PHP Version:** PHP 8.1+ (strict typing, typed properties, zero runtime frameworks)
- **Database Engine:** MySQL 8.0+ / MariaDB 10.5+ Compatible
- **Coding Standards:** Strict WordPress Coding Standards (WPCS)
- **Architecture:** Object-Oriented PHP, Prepared SQL, Nonce verification, Capability checks, Batch Processing Queue, REST API Ready.

---

## Directory Architecture

```
knowledge-engine/
├── admin/                           # Admin screens and interface controllers
│   ├── class-admin.php              # Menus, submenus, assets, and AJAX handlers
│   ├── class-dashboard.php          # Telemetry and system health statistics
│   ├── class-settings.php           # Settings API integration
│   ├── class-import.php             # Ingestion pipeline architecture
│   ├── class-export.php             # Export framework architecture
│   └── views/                       # Admin interface view templates
│       ├── dashboard.php
│       ├── settings.php
│       ├── logs.php
│       ├── downloads.php
│       ├── imports.php
│       ├── exports.php
│       ├── tools.php
│       └── about.php
│
├── assets/                          # Static assets
│   ├── css/admin.css                # Responsive dashboard styling
│   ├── js/admin.js                  # AJAX actions and interactions
│   └── images/logo.svg              # Brand vector mark
│
├── includes/                        # Core runtime subsystems
│   ├── class-loader.php             # Autoloader & hook coordinator
│   ├── class-db.php                 # 14-table schema definitions & dbDelta installer
│   ├── class-version.php            # Automated migration controller
│   ├── class-storage.php            # Storage guardian & directory isolation
│   ├── class-logger.php             # RFC-5424 rotating daily file logger
│   ├── class-utils.php              # Cryptographic UUID v4 & system telemetry
│   ├── class-activator.php          # Plugin activation coordinator
│   ├── class-deactivator.php        # Plugin deactivation coordinator
│   ├── class-job.php                # High-level batch job coordinator
│   ├── class-queue.php              # Asynchronous chunk task queue
│   ├── class-region.php             # Geospatial and administrative queries
│   ├── class-category.php           # Entity taxonomy & graph edge linkers
│   └── class-rest.php               # REST API namespace registrar (`ake/v1`)
│
├── storage/                         # Protected filesystem runtime
│   ├── cache/                       # Accelerated transient cache
│   ├── downloads/                   # Staged remote archives (GeoNames)
│   ├── exports/                     # Generated export files
│   └── logs/                        # Daily rotating audit log files
│
├── datasets/                        # Seed and baseline datasets
├── languages/                       # Translation templates (.pot)
├── templates/                       # Reusable view fragments
├── tests/                           # PHPUnit testing suites
├── ARCHITECTURE.md                  # Detailed architectural design documentation
├── DATABASE.md                      # Schema data dictionary and index guide
├── ROADMAP.md                       # Phase 1 through Phase 6 product roadmap
├── CHANGELOG.md                     # Semantic versioning changelog
├── composer.json                    # Development tooling dependencies
├── knowledge-engine.php             # Root plugin bootstrap file
└── uninstall.php                    # Secure uninstallation handler
```

---

## Database Architecture (14 Core Tables)

1. `ake_country` — Global nations, ISO codes, coordinates, and metadata.
2. `ake_state` — First-level administrative regions.
3. `ake_district` — Second-level administrative districts.
4. `ake_place` — Master catalog of cities, towns, and villages (supports 1M+ rows).
5. `ake_place_alias` — Multilingual vernacular scripts (Devanagari, Tamil, etc.).
6. `ake_entity` — Universal Knowledge Graph entities (Temples, Deities, Festivals, Saints, Rivers, etc.).
7. `ake_entity_relation` — Directed, weighted graph relationships.
8. `ake_setting` — Engine configuration registry.
9. `ake_job` — Macro batch jobs.
10. `ake_queue` — Non-blocking micro-task queue.
11. `ake_import_log` — Import audit trail.
12. `ake_export_log` — Export artifact logs.
13. `ake_download_log` — Remote archive downloads.
14. `ake_version_history` — Automated migration execution history.

See [DATABASE.md](DATABASE.md) for full schema details and indexing strategy.

---

## Getting Started

### Installation
1. Clone or place this repository inside your WordPress plugins directory:
   ```bash
   wp-content/plugins/antarman-knowledge-engine/
   ```
2. Activate the plugin via WordPress Admin (`Plugins > Installed Plugins`) or WP-CLI:
   ```bash
   wp plugin activate antarman-knowledge-engine
   ```
3. Upon activation, all 14 tables and protected storage directories are automatically provisioned.
4. Navigate to **Knowledge Engine** in the WordPress Admin sidebar to view the dashboard telemetry.

---

## Development

```bash
# Run PHP syntax linting
composer lint

# Static analysis
composer analyze
```

---

## License

GPL-2.0-or-later. Distributed under the terms of the GNU General Public License.
