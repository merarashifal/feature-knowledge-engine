# Antarman Knowledge Engine (AKE) — PHP Client SDK

Official zero-dependency PHP 8.1+ client library for consuming the Antarman Knowledge Graph, Geospatial Hub, and Entity Hierarchy.

## Installation

```bash
composer require antarman/knowledge-engine-sdk
```

Or copy `src/AkeClient.php` directly into your project (zero runtime dependencies, uses native PHP 8.1+ `ext-curl` and `ext-json`).

## Quickstart

```php
use AKE\SDK\AkeClient;

$ake = AkeClient::connect('https://api.antarman.com', 'ake_live_your_api_key_here');

// 1. Horoscope / Panchang Location Lookup (MeraRashifal / ZodiacBee)
$loc = $ake->lookupHoroscopeLocation('Varanasi', 'IN');
echo "Latitude: " . $loc['coordinates']['latitude'];
echo "Longitude: " . $loc['coordinates']['longitude'];
echo "Timezone: " . $loc['timezone'];
echo "LMT Offset: " . $loc['astrological_basis']['lmt_offset_minutes'] . " minutes";

// 2. Proximity Search for Sacred Temples & Ghats
$temples = $ake->findNear(25.3176, 82.9739, radius_km: 10.0, type: 'temple');

// 3. BFS Subgraph Traversal for AI Narrative Generation
$cluster = $ake->getEntitySubgraph($loc['id'], depth: 2);
foreach ($cluster['nodes'] as $node) {
    echo "Related Entity: " . $node['name'] . " (" . $node['entity_type'] . ")\n";
}
```
