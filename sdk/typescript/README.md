# Antarman Knowledge Engine (AKE) — TypeScript / JavaScript SDK

Official zero-dependency TypeScript/JavaScript client library for Node.js 18+, Next.js, Bun, Deno, and modern frontend frameworks.

## Usage

```typescript
import { AkeClient } from './ake-client';

const ake = AkeClient.connect('https://api.antarman.com', 'ake_live_your_key_here');

// 1. Horoscope Location Coordinates & Timezone Lookup
const loc = await ake.lookupHoroscopeLocation('Rameshwaram', 'IN');
if (loc) {
  console.log(`Coordinates: ${loc.coordinates.latitude}, ${loc.coordinates.longitude}`);
  console.log(`Timezone: ${loc.timezone}`);
  console.log(`LMT Offset: ${loc.astrological_basis.lmt_offset_minutes} minutes`);
}

// 2. Fetch Knowledge Graph Cluster for Interactive Visualization
const cluster = await ake.getEntitySubgraph(108, 2);
console.log(`Nodes in cluster: ${cluster.nodes.length}`);
```
