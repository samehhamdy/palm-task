export interface Product {
  id: number;
  title: string;
  price: number;
  currency?: string | null;
  image_url: string | null;
  created_at: string;
  updated_at?: string;
}

export interface ProductsApiResponse {
  success: boolean;
  count: number;
  data: Product[];
  message?: string;
}

export interface ScrapeApiResponse {
  success: boolean;
  message?: string;
  data?: Product;
  errors?: Record<string, string[]>;
}

export interface SeedDemoApiResponse extends ScrapeApiResponse {
  scraped?: number;
}

export interface ProxyHealthResponse {
  success: boolean;
  proxy_microservice?: {
    status?: string;
    total_proxies?: number;
    active_proxies?: number;
    timestamp?: string;
    error?: string;
  };
}
