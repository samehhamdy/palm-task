'use client';

import { apiRequest } from '../lib/api';
import type {
  Product,
  ProductsApiResponse,
  ProxyHealthResponse,
  ScrapeApiResponse,
  SeedDemoApiResponse,
} from '../types/product';

export async function fetchProducts(): Promise<Product[]> {
  const json = await apiRequest<ProductsApiResponse>('/api/products');
  if (!json.success || !Array.isArray(json.data)) return [];
  return json.data.map((p) => ({
    ...p,
    price: typeof p.price === 'string' ? parseFloat(p.price) || 0 : p.price,
  }));
}

export async function scrapeProduct(
  url: string,
  useProxy: boolean,
): Promise<ScrapeApiResponse> {
  return apiRequest<ScrapeApiResponse>('/api/products/scrape', {
    method: 'POST',
    body: { url, use_proxy: useProxy },
  });
}

export async function seedDemoProducts(): Promise<SeedDemoApiResponse> {
  return apiRequest<SeedDemoApiResponse>('/api/products/seed-demo', {
    method: 'POST',
  });
}

export async function fetchProxyHealth(): Promise<ProxyHealthResponse> {
  return apiRequest<ProxyHealthResponse>('/api/proxy-health');
}
