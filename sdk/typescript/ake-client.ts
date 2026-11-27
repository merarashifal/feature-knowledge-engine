/**
 * Antarman Knowledge Engine (AKE) — Official TypeScript / JavaScript Client SDK.
 *
 * Lightweight, zero-dependency client with full type definitions for Node.js 18+,
 * Next.js, React, Vue, Deno, and Bun.
 *
 * Author: Antarman Technologies
 * License: MIT / GPL-2.0-or-later
 */

export interface AkeCoordinates {
  latitude: number;
  longitude: number;
}

export interface AstrologicalBasis {
  longitude_deg: number;
  latitude_deg: number;
  lmt_offset_minutes: number;
  standard_meridian: number;
}

export interface HoroscopeLocation {
  id: number;
  uuid: string;
  name: string;
  ascii_name: string;
  place_type: string;
  coordinates: AkeCoordinates;
  timezone: string;
  elevation_meters: number;
  population: number;
  astrological_basis: AstrologicalBasis;
  hierarchy: {
    country: string;
    iso2: string;
    state: string;
    district: string;
  };
  vernacular_aliases: Record<string, string[]>;
}

export interface GraphNode {
  id: number;
  uuid: string;
  name: string;
  slug: string;
  entity_type: string;
  summary: string;
  latitude?: number;
  longitude?: number;
  metadata?: Record<string, unknown>;
  ai_attributes?: Record<string, unknown>;
}

export interface GraphEdge {
  id: number;
  source_entity_id: number;
  target_entity_id: number;
  relation_type: string;
  weight: number;
}

export interface SubgraphCluster {
  center_id: number;
  nodes: GraphNode[];
  edges: GraphEdge[];
}

export class AkeClient {
  private readonly baseUrl: string;
  private readonly apiKey: string | null;
  private readonly timeout: number;

  constructor(baseUrl: string, apiKey?: string, timeout = 15000) {
    this.baseUrl = baseUrl.replace(/\/+$/, '');
    this.apiKey = apiKey?.trim() || null;
    this.timeout = timeout;
  }

  public static connect(baseUrl: string, apiKey?: string): AkeClient {
    return new AkeClient(baseUrl, apiKey);
  }

  /**
   * Specialized Astrological Location Lookup for Horoscope & Panchang Calculations.
   */
  public async lookupHoroscopeLocation(cityOrTown: string, countryIso = 'IN'): Promise<HoroscopeLocation | null> {
    const res = await this.get<{ data: HoroscopeLocation }>('/wp-json/ake/v1/places/lookup', {
      query: cityOrTown,
      country: countryIso,
    });
    return res?.data || null;
  }

  /**
   * Search places by query and optional radial GPS bounds.
   */
  public async searchPlaces(params: {
    query?: string;
    country?: string;
    lat?: number;
    lng?: number;
    radius_km?: number;
    page?: number;
    per_page?: number;
  } = {}): Promise<unknown> {
    return this.get('/wp-json/ake/v1/places', params);
  }

  /**
   * Retrieve administrative hierarchy tree nodes.
   */
  public async getHierarchy(params: {
    country?: string;
    state?: number;
    district?: number;
    limit?: number;
  } = {}): Promise<unknown> {
    return this.get('/wp-json/ake/v1/hierarchy', params);
  }

  /**
   * Search Knowledge Graph entities.
   */
  public async getEntities(params: {
    type?: string;
    search?: string;
    page?: number;
    per_page?: number;
  } = {}): Promise<unknown> {
    return this.get('/wp-json/ake/v1/entities', params);
  }

  /**
   * Extract connected BFS subgraph cluster for AI narrative and report context.
   */
  public async getEntitySubgraph(entityId: number | string, depth = 1): Promise<SubgraphCluster> {
    return this.get<SubgraphCluster>(`/wp-json/ake/v1/entities/${encodeURIComponent(entityId)}/graph`, { depth });
  }

  /**
   * Find sacred sites, temples, or features near given coordinates.
   */
  public async findNear(params: {
    lat: number;
    lng: number;
    radius_km?: number;
    type?: string;
    limit?: number;
  }): Promise<unknown> {
    return this.get('/wp-json/ake/v1/graph/search', params);
  }

  /**
   * Natural language semantic vector search across lore and entities.
   */
  public async semanticSearch(params: {
    query: string;
    type?: string;
    limit?: number;
    min_score?: number;
  }): Promise<unknown> {
    return this.post('/wp-json/ake/v1/ai/semantic-search', params);
  }

  /**
   * Synthesize an automated Knowledge Graph AI narrative / report.
   */
  public async getNarrative(
    entityId: string | number,
    style: 'astrological' | 'pilgrimage' | 'cultural' = 'astrological',
    depth = 1
  ): Promise<unknown> {
    return this.get(`/wp-json/ake/v1/ai/narrative/${encodeURIComponent(entityId)}`, { style, depth });
  }

  /**
   * Trigger batch vector embedding indexing on server.
   */
  public async triggerAiIndex(params: {
    chunk_size?: number;
    reindex_all?: boolean;
  } = {}): Promise<unknown> {
    return this.post('/wp-json/ake/v1/ai/index', params);
  }

  public async get<T = unknown>(endpoint: string, query?: Record<string, unknown>): Promise<T> {
    let url = this.baseUrl + endpoint;
    if (query) {
      const q = new URLSearchParams();
      for (const [k, v] of Object.entries(query)) {
        if (v !== undefined && v !== null) {
          q.append(k, String(v));
        }
      }
      const qs = q.toString();
      if (qs) {
        url += '?' + qs;
      }
    }
    return this.request<T>('GET', url);
  }

  public async post<T = unknown>(endpoint: string, payload?: unknown): Promise<T> {
    const url = this.baseUrl + endpoint;
    return this.request<T>('POST', url, payload);
  }

  private async request<T>(method: string, url: string, payload?: unknown): Promise<T> {
    const headers: Record<string, string> = {
      Accept: 'application/json',
      'User-Agent': 'Antarman-AKE-TS-SDK/1.0',
    };

    if (this.apiKey) {
      headers['Authorization'] = `Bearer ${this.apiKey}`;
      headers['X-AKE-Key'] = this.apiKey;
    }

    let body: string | undefined;
    if (payload !== undefined && payload !== null) {
      headers['Content-Type'] = 'application/json';
      body = JSON.stringify(payload);
    }

    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), this.timeout);

    try {
      const res = await fetch(url, {
        method,
        headers,
        body,
        signal: controller.signal,
      });

      const json = await res.json();
      if (!res.ok) {
        throw new Error(json.message || json.code || `HTTP Error ${res.status}`);
      }

      return json as T;
    } finally {
      clearTimeout(timeoutId);
    }
  }
}
