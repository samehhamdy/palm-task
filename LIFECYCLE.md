# ScraperFlow — Full Project Lifecycle

This document explains how every service works, how they communicate, and the complete lifecycle of each component from startup to shutdown.

---

## Table of Contents

1. [Architecture Overview](#1-architecture-overview)
2. [Service Startup Sequence](#2-service-startup-sequence)
3. [Frontend Lifecycle (Next.js)](#3-frontend-lifecycle-nextjs)
4. [Backend Lifecycle (Laravel)](#4-backend-lifecycle-laravel)
5. [Go Proxy Service Lifecycle](#5-go-proxy-service-lifecycle)
6. [Scraping Request Lifecycle](#6-scraping-request-lifecycle)
7. [Data Flow Diagrams](#7-data-flow-diagrams)
8. [Shutdown & Cleanup](#8-shutdown--cleanup)

---

## 1. Architecture Overview

ScraperFlow is a three-service application that scrapes eCommerce product data from websites, stores it in a database, and displays it in a dashboard.

```
┌──────────────────────────┐         ┌──────────────────────────┐         ┌──────────────────────────┐
│      Next.js Frontend    │  HTTP   │     Laravel Backend      │  HTTP   │    Go Proxy Service      │
│        :3000             │ ──────> │        :8000             │ ──────> │        :8081             │
│                          │ <────── │                          │ <────── │                          │
│  • Product Dashboard     │         │  • REST API              │         │  • Proxy Pool Management  │
│  • Scrape Form           │         │  • Web Scraper Engine    │         │  • Round-Robin Rotation   │
│  • Auto-Refresh (30s)    │         │  • Product Storage       │         │  • Health Tracking        │
│  • Proxy Health Monitor  │         │  • URL Normalization     │         │  • Failover Logic         │
└──────────────────────────┘         └────────────┬─────────────┘         └──────────────────────────┘
                                                  │
                                           MySQL   │ :3306
                                                   ▼
                                         ┌──────────────────┐
                                         │   MySQL 8.x      │
                                         │   scraper_db     │
                                         └──────────────────┘
```

### Technology Stack

| Service      | Technology          | Language  | Port |
|-------------|---------------------|-----------|------|
| Frontend    | Next.js 16 (App Router) | TypeScript | 3000 |
| Backend     | Laravel 13          | PHP 8.3   | 8000 |
| Go Service  | Go 1.27 (net/http)  | Go        | 8081 |
| Database    | MySQL 8.x           | SQL       | 3306 |

---

## 2. Service Startup Sequence

All three services must run simultaneously. Start them in this order:

### Step 1: Start MySQL

```bash
# macOS (Homebrew)
brew services start mysql

# Verify
mysql -u root -p -e "SHOW DATABASES;"
```

### Step 2: Start Laravel Backend

```bash
cd scraper-app/backend
php artisan serve --host=127.0.0.1 --port=8000
```

**What happens internally:**
1. PHP reads `.env` for database credentials, app key, and config
2. Laravel boots service providers (Repository, Parser, ScraperConfig)
3. Eloquent connects to MySQL on `127.0.0.1:3306`
4. Binds interfaces to implementations in the IoC container
5. Starts HTTP server on `:8000`

### Step 3: Start Go Proxy Service

```bash
cd proxy-service
go run ./cmd/server
# OR use pre-compiled binary:
./bin/proxy-server
```

**What happens internally:**
1. `config.Load()` reads environment variables (PORT, MAX_FAILURES, timeouts)
2. `ProxyService` initializes with empty proxy pool (or loads from JSON file if `PROXY_CONFIG_FILE` is set)
3. Registers 4 routes on `http.NewServeMux()`
4. Applies CORS and logging middleware
5. Starts HTTP server on `:8081` with read/write/idle timeouts
6. Listens for `SIGINT`/`SIGTERM` for graceful shutdown

### Step 4: Start Next.js Frontend

```bash
cd scraper-app/frontend
npm run dev
```

**What happens internally:**
1. Next.js compiles TypeScript, bundles React components
2. Starts dev server on `:3000`
3. Renders the root layout (Inter font, SEO metadata)
4. On visit to `/`, immediately redirects to `/products`

---

## 3. Frontend Lifecycle (Next.js)

### 3.1 Page Load Sequence

```
User visits http://localhost:3000
        │
        ▼
┌─ layout.tsx ─────────────────────┐
│ • Inter font loaded              │
│ • SEO metadata set               │
│ • Viewport configured            │
└──────────────┬───────────────────┘
               │
               ▼
┌─ page.tsx (/) ──────────────────┐
│ • redirect('/products')          │
└──────────────┬───────────────────┘
               │
               ▼
┌─ products/page.tsx ─────────────┐
│ • 'use client' (CSR mode)       │
│ • Initializes all hooks          │
│ • Renders component tree         │
└──────────────────────────────────┘
```

### 3.2 Component Tree

```
ProductsPage (/products)
├── Header
│   ├── Logo + Brand
│   ├── Product Count Badge
│   ├── Countdown Timer (30s)
│   └── Refresh Button
├── ScrapeBar
│   ├── URL Input Field
│   ├── Proxy Toggle Checkbox
│   ├── Preset URL Chips (4 sites)
│   ├── Seed Demo Button
│   └── Success/Error Alerts
├── ProductGrid
│   ├── Search Filter Input
│   ├── Sort Controls (newest/price)
│   ├── Skeleton Loading States
│   ├── ProductCard[] (grid)
│   │   ├── Product Image (with fallback)
│   │   ├── Product Title
│   │   ├── Formatted Price
│   │   └── Created Date
│   ├── Error State
│   └── Empty State
└── ProxyStatusCard
    ├── Health Status Indicator
    ├── Total/Active Proxy Count
    └── Port Number
```

### 3.3 Custom Hooks Lifecycle

#### `useProductsQuery` — Product Data Fetching

```
Component Mounts
       │
       ▼
  fetchProducts() ────────> GET /api/products
       │                          │
       │                    Backend returns products
       │                          │
       ▼                          ▼
  setProducts(data)         setCount(data.count)
       │
       ▼
  Start 30-second interval ──────────────────────┐
       │                                          │
       │ (every 30s)                              │
       ▼                                          │
  fetchProducts() ──> update state ──> restart ───┘
       │
       ▼
  Cleanup on unmount:
  clearInterval()
```

**Key behaviors:**
- Deduplicates concurrent fetches using `useRef`
- Countdown timer shows seconds until next refresh
- Manual refresh button resets the 30s timer

#### `useScrapeActions` — Scraping & Seeding

```
User clicks "Scrape" or "Seed Demo"
              │
              ▼
    setLoading(true)
    clearError()
              │
              ▼
    scrapeProduct(url, useProxy)  OR  seedDemoProducts()
              │                              │
              │                              ▼
              │                    POST /api/products/seed-demo
              │                              │
              ▼                              │
    POST /api/products/scrape                │
              │                              │
              ▼                              ▼
    Backend processes scrape          Backend seeds 6 demo products
              │                              │
              ▼                              ▼
    refetchProducts() ◄──────────────────────┘
              │
              ▼
    Show success alert
    setLoading(false)
              │
              ▼
    Auto-dismiss alert after 3 seconds
```

#### `useProxyHealth` — Proxy Status Monitoring

```
Component Mounts
       │
       ▼
  fetchProxyHealth() ────> GET /api/proxy-health
       │                          │
       │                    Backend proxies to Go :8081/api/health
       │                          │
       ▼                          ▼
  setHealth(data)          Start 15-second interval
       │                          │
       ▼                          ▼
  Renders ProxyStatusCard   (every 15s) repeat
       │
       ▼
  Cleanup on unmount:
  clearInterval()
```

### 3.4 API Client (`src/lib/api.ts`)

All API calls go through `apiRequest<T>()`:

```
apiRequest<T>(endpoint, options)
       │
       ▼
  Construct full URL: API_BASE + endpoint
  Default: http://127.0.0.1:8000/api/...
       │
       ▼
  fetch(url, options)
       │
       ├── Success (2xx) → Parse JSON → Return typed response
       │
       └── Error (non-2xx) → Parse error body → Throw ApiError
```

---

## 4. Backend Lifecycle (Laravel)

### 4.1 Application Boot Sequence

```
php artisan serve
       │
       ▼
┌─ .env Loading ──────────────────┐
│ • DB_HOST=127.0.0.1:3306        │
│ • DB_DATABASE=scraper_db        │
│ • APP_KEY=base64:...            │
│ • Queue/Cache drivers           │
└──────────────┬──────────────────┘
               │
               ▼
┌─ Service Providers ─────────────┐
│ • AppServiceProvider            │
│ • RepositoryServiceProvider     │
│   └─ Bind ProductRepository     │
│      → Eloquent Implementation  │
│ • ParserServiceProvider         │
│   └─ Bind ProductParser         │
│      → UniversalCompositeParser │
│ • ScraperConfigServiceProvider  │
│   └─ Validate config values     │
└──────────────┬──────────────────┘
               │
               ▼
┌─ IoC Container ─────────────────┐
│ All bindings resolved           │
│ Ready to handle requests        │
└──────────────┬──────────────────┘
               │
               ▼
  HTTP Server listening on :8000
```

### 4.2 API Route Definitions

```
GET  /api/products           → ProductController@index
GET  /api/products/{product} → ProductController@show
POST /api/products/scrape    → ProductController@scrape      (throttle: 20/min)
POST /api/products/seed-demo → ProductController@seedDemo    (throttle: 5/min)
GET  /api/proxy-health       → ProxyController@proxyStatus
```

### 4.3 Request Lifecycle — Product Index

```
GET /api/products
       │
       ▼
┌─ ProductController@index ──────┐
│                                │
│  $products = $this->repo       │
│    ->all()                     │
│                                │
│  return ProductResource        │
│    ::collection($products)     │
│    ->additional(['success'     │
│      => true, 'count' => n])  │
└──────────────┬─────────────────┘
               │
               ▼
┌─ ProductRepository ────────────┐
│ Product::orderByDesc('created_at') │
│ ->get()                        │
└──────────────┬─────────────────┘
               │
               ▼
┌─ MySQL ────────────────────────┐
│ SELECT * FROM products        │
│ ORDER BY created_at DESC      │
└────────────────────────────────┘
```

### 4.4 Request Lifecycle — Product Scrape (Full Pipeline)

```
POST /api/products/scrape
Body: { "url": "https://...", "use_proxy": true }
       │
       ▼
┌─ ProductController@scrape ─────┐
│  Validates URL via StoreRequest │
└──────────────┬─────────────────┘
               │
               ▼
┌─ ScraperService ───────────────┐
│                                │
│  Step 1: Normalize URL         │
│  └─ Strip tracking params      │
│     (utm_*, fbclid, gclid)    │
│                                │
│  Step 2: Fetch HTML            │
│  └─ HttpFetcherManager chain:  │
│     ┌─────────────────────┐    │
│     │ ProxyGoFetcher       │──────> Go Service (if use_proxy=true)
│     │ (first in chain)     │<────── Returns HTML via proxy
│     └─────────────────────┘    │
│     ┌─────────────────────┐    │
│     │ GuzzleFetcher        │──────> Direct HTTP (fallback)
│     │ (if proxy fails)    │<────── Returns HTML
│     └─────────────────────┘    │
│     ┌─────────────────────┐    │
│     │ NodeFetcher          │──────> Node.js subprocess (last resort)
│     │ (if Guzzle fails)   │<────── Returns HTML via stdout
│     └─────────────────────┘    │
│                                │
│  Step 3: Parse Product         │
│  └─ UniversalCompositeParser:  │
│     ┌─────────────────────┐    │
│     │ JsonLdParser         │──────> schema.org/ld+json
│     │ (first priority)     │<────── Returns title, price, image
│     └─────────────────────┘    │
│     ┌─────────────────────┐    │
│     │ OpenGraphParser      │──────> og:title, og:price, og:image
│     │ (second priority)    │<────── Returns extracted fields
│     └─────────────────────┘    │
│     ┌─────────────────────┐    │
│     │ GenericCssParser     │──────> CSS selectors per marketplace
│     │ (fallback)           │<────── Amazon/Jumia/BooksToScrape/generic
│     └─────────────────────┘    │
│                                │
│  Step 4: Build DTO             │
│  └─ ScrapedProductDTO          │
│     { title, price,            │
│       currency, imageUrl }     │
│                                │
│  Step 5: Validate & Store      │
│  └─ ProductRepository          │
│     ->updateOrCreate(          │
│          title: dto.title,     │
│          defaults: dto fields  │
│        )                       │
│                                │
│  Step 6: Report Proxy Status   │
│  └─ ProxyClientService         │
│     ->reportStatus(            │
│          proxyId, success      │
│        )                       │
└──────────────┬─────────────────┘
               │
               ▼
┌─ JSON Response ────────────────┐
│ {                              │
│   "success": true,             │
│   "message": "Product scraped",│
│   "data": { product }          │
│ }                              │
└────────────────────────────────┘
```

### 4.5 Key Backend Services

#### ProxyClientService — Go Service Communication

```
ProxyClientService
       │
       ├── getNextProxy()
       │       │
       │       ▼
       │   GET http://127.0.0.1:8081/api/proxy/next
       │       │
       │       ▼
       │   Returns: { id, address: "protocol://host:port" }
       │
       ├── reportStatus(proxyId, success)
       │       │
       │       ▼
       │   POST http://127.0.0.1:8081/api/proxy/report
       │   Body: { id: proxyId, success: true/false }
       │
       └── getHealth()
               │
               ▼
           GET http://127.0.0.1:8081/api/health
               │
               ▼
           Returns: { status, total_proxies, active_proxies }
```

#### HttpFetcherManager — Chain of Responsibility

```
HttpFetcherManager
       │
       ▼
  Assemble fetcher chain:
  [ProxyGoFetcher] → [GuzzleFetcher] → [NodeFetcher]
       │
       ▼
  For each fetcher:
    1. Check: fetcher.supports(url, options)
    2. If supported:
         a. Try fetcher.fetch(url, options)
         b. On success → return HTML, stop chain
         c. On failure → try next fetcher
    3. If no fetcher works → throw exception
```

#### UniversalCompositeParser — Parser Chain

```
UniversalCompositeParser
       │
       ▼
  Assemble parser chain:
  [JsonLdParser] → [OpenGraphParser] → [GenericCssParser]
       │
       ▼
  For each parser:
    1. Try parser.parse(crawler, html, url)
    2. Merge results into ScrapedProductDTO
    3. If DTO.isValid() → stop (we have enough data)
    4. Otherwise → try next parser
       │
       ▼
  Return final ScrapedProductDTO
  (may be partial if all parsers failed to extract everything)
```

### 4.6 Database Schema

```sql
CREATE TABLE products (
    id         BIGINT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(500) NOT NULL,
    price      DECIMAL(10,2) DEFAULT 0.00,
    currency   VARCHAR(10) DEFAULT 'EGP',
    image_url  TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE INDEX idx_products_title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 5. Go Proxy Service Lifecycle

### 5.1 Startup Sequence

```
go run ./cmd/server
       │
       ▼
┌─ config.Load() ────────────────┐
│ Reads from environment:        │
│ • PORT=8081                    │
│ • MAX_FAILURES=3               │
│ • READ_TIMEOUT=10s             │
│ • WRITE_TIMEOUT=10s            │
│ • IDLE_TIMEOUT=120s            │
│ • SHUTDOWN_TIMEOUT=5s          │
│ • MAX_REQUEST_BODY_BYTES=1MB   │
│ • CORS_ALLOW_ORIGINS=*         │
│ • CORS_ALLOW_METHODS=GET,POST  │
│ • CORS_ALLOW_HEADERS=Content-Type │
└──────────────┬─────────────────┘
               │
               ▼
┌─ ProxyService.Init() ──────────┐
│ • proxyPool = []Proxy{} (empty)│
│ • currentIdx = 0               │
│ • maxFailures = 3              │
│ • mu = sync.RWMutex           │
│                                │
│ Optional: Load proxies from    │
│ JSON file (PROXY_CONFIG_FILE)  │
└──────────────┬─────────────────┘
               │
               ▼
┌─ Route Registration ───────────┐
│ mux.HandleFunc(                │
│   "GET  /api/proxy/next",      │
│   handler.GetNextProxy)        │
│                                │
│ mux.HandleFunc(                │
│   "GET  /api/proxy/list",      │
│   handler.GetAllProxies)       │
│                                │
│ mux.HandleFunc(                │
│   "POST /api/proxy/report",    │
│   handler.ReportStatus)        │
│                                │
│ mux.HandleFunc(                │
│   "GET  /api/health",          │
│   handler.HealthCheck)         │
└──────────────┬─────────────────┘
               │
               ▼
┌─ Middleware Stack ─────────────┐
│ • CORS Middleware              │
│   └─ Adds Access-Control-*     │
│      headers to responses      │
│ • Logging Middleware           │
│   └─ Logs method, path,        │
│      duration for every request│
└──────────────┬─────────────────┘
               │
               │
               ▼
┌─ http.Server.ListenAndServe ───┐
│ • addr = ":8081"              │
│ • ReadTimeout = 10s            │
│ • WriteTimeout = 10s           │
│ • IdleTimeout = 120s           │
└──────────────┬─────────────────┘
               │
               ▼
  Server ready, accepting connections
```

### 5.2 API Endpoint Lifecycles

#### GET /api/proxy/next — Round-Robin Proxy Selection

```
Request: GET /api/proxy/next
       │
       ▼
┌─ GetNextProxy() Handler ───────┐
│                                │
│  1. Call service.GetNextProxy()│
│                                │
│  2. Service acquires RLock     │
│                                │
│  3. Check: pool empty?         │
│     Yes → return 503 error    │
│                                │
│  4. Start from currentIdx      │
│                                │
│  5. Loop:                      │
│     ┌──────────────────────┐   │
│     │ proxy = pool[idx]    │   │
│     │                      │   │
│     │ Is proxy.IsActive?   │   │
│     │   Yes → found!       │   │
│     │   No  → idx++        │   │
│     │          wrap if end │   │
│     │          count++     │   │
│     │          all tried?  │   │
│     │            Yes→503   │   │
│     └──────────────────────┘   │
│                                │
│  6. Acquire write lock         │
│     • currentIdx = (idx + 1)   │
│       % len(pool)              │
│     • proxy.LastUsed = now     │
│                                │
│  7. Return ProxyResponse {     │
│       Proxy: proxy,            │
│       Address: formatted addr  │
│     }                          │
└────────────────────────────────┘
```

#### POST /api/proxy/report — Status Reporting

```
Request: POST /api/proxy/report
Body: { "id": 1, "success": true }
       │
       ▼
┌─ ReportStatus() Handler ───────┐
│                                │
│  1. Parse & validate JSON body │
│                                │
│  2. Call service.ReportProxyStatus() │
│                                │
│  3. Acquire write lock         │
│                                │
│  4. Find proxy by ID           │
│     Not found → return 404    │
│                                │
│  5. If success == true:        │
│     • proxy.FailCount = 0     │
│     • proxy.IsActive = true   │
│     • proxy.SuccessCount++    │
│                                │
│     If success == false:       │
│     • proxy.FailCount++       │
│     • If FailCount >= MaxFailures (3): │
│       proxy.IsActive = false  │
│                                │
│  6. Return 200 OK             │
└────────────────────────────────┘
```

#### GET /api/health — Health Check

```
Request: GET /api/health
       │
       ▼
┌─ HealthCheck() Handler ────────┐
│                                │
│  1. Call service.GetStats()    │
│                                │
│  2. Acquire read lock          │
│                                │
│  3. Count proxies:             │
│     • total = len(pool)        │
│     • active = count where     │
│       proxy.IsActive == true   │
│                                │
│  4. Return HealthResponse {    │
│       Status: "healthy",       │
│       TotalProxies: total,     │
│       ActiveProxies: active,   │
│       Timestamp: now.RFC3339   │
│     }                          │
└────────────────────────────────┘
```

#### GET /api/proxy/list — All Proxies

```
Request: GET /api/proxy/list
       │
       ▼
┌─ GetAllProxies() Handler ──────┐
│                                │
│  1. Call service.GetAllProxies()│
│                                │
│  2. Acquire read lock          │
│                                │
│  3. Return shallow copies of   │
│     all proxies in pool        │
│     (defensive copy to prevent │
│      external mutation)        │
└────────────────────────────────┘
```

### 5.3 Thread Safety Model

```
sync.RWMutex
       │
       ├── Read Lock (RLock)
       │   • Used by: GetAllProxies, GetStats
       │   • Multiple goroutines can read simultaneously
       │
       └── Write Lock (Lock)
           • Used by: GetNextProxy, ReportProxyStatus
           • Only one goroutine can write at a time
           • Ensures currentIdx and proxy state are consistent
```

### 5.4 Proxy Health State Machine

```
                    ┌──────────────┐
                    │  ACTIVE      │
                    │ FailCount: 0 │
                    └──────┬───────┘
                           │
              Report(false)│
              FailCount++  │
                           │
                           ▼
                    ┌──────────────┐
                    │  ACTIVE      │
                    │ FailCount: 1 │
                    └──────┬───────┘
                           │
              Report(false)│
              FailCount++  │
                           │
                           ▼
                    ┌──────────────┐
                    │  ACTIVE      │
                    │ FailCount: 2 │
                    └──────┬───────┘
                           │
              Report(false)│
              FailCount++  │
              FailCount>=3 │
                           │
                           ▼
                    ┌──────────────┐
                    │  INACTIVE    │◄── Skipped by GetNextProxy
                    │ FailCount: 3 │
                    └──────┬───────┘
                           │
              Report(true) │
              FailCount=0  │
              IsActive=true│
                           │
                           ▼
                    ┌──────────────┐
                    │  ACTIVE      │
                    │ FailCount: 0 │
                    └──────────────┘
```

---

## 6. Scraping Request Lifecycle

This is the complete end-to-end flow when a user submits a URL to scrape.

### 6.1 Full Request Flow

```
┌─────────────────────────────────────────────────────────────────────┐
│                        USER ACTION                                  │
│  User enters URL in ScrapeBar, toggles proxy, clicks "Scrape"     │
└──────────────────────────────────┬──────────────────────────────────┘
                                   │
                                   ▼
┌─────────────────────────────────────────────────────────────────────┐
│  FRONTEND (Next.js :3000)                                          │
│                                                                     │
│  1. useScrapeActions.hook: scrapeProduct(url, useProxy=true)       │
│  2. POST /api/products/scrape                                      │
│     Body: { "url": "https://...", "use_proxy": true }              │
│  3. Show loading spinner                                            │
└──────────────────────────────────┬──────────────────────────────────┘
                                   │
                                   ▼
┌─────────────────────────────────────────────────────────────────────┐
│  BACKEND (Laravel :8000)                                           │
│                                                                     │
│  4. ProductController@scrape validates input                       │
│  5. ScraperService->scrape(url) begins                            │
│  6. URL normalized (tracking params stripped)                      │
│  7. HttpFetcherManager runs fetcher chain                         │
│     │                                                               │
│     ├─► ProxyGoFetcher.supports() = true (use_proxy=true)         │
│     │                                                               │
│     │  ┌─────────────────────────────────────────────────────────┐ │
│     │  │  GO SERVICE (:8081)                                     │ │
│     │  │                                                         │ │
│     │  │  8. GET /api/proxy/next                                 │ │
│     │  │  9. Round-robin selects proxy (e.g., 203.0.113.10)    │ │
│     │  │ 10. Returns { address: "http://203.0.113.10:8080" }   │ │
│     │  └─────────────────────────────────────────────────────────┘ │
│     │                                                               │
│     │ 11. Guzzle uses proxy to fetch target URL                   │
│     │ 12. Returns HTML content                                     │
│     │                                                               │
│     │  ┌─────────────────────────────────────────────────────────┐ │
│     │  │  GO SERVICE (:8081)                                     │ │
│     │  │                                                         │ │
│     │  │ 13. POST /api/proxy/report                              │ │
│     │  │     Body: { id: 1, success: true }                      │ │
│     │  │ 14. Proxy FailCount reset, SuccessCount++              │ │
│     │  └─────────────────────────────────────────────────────────┘ │
│  15. UniversalCompositeParser parses HTML                         │
│     ├─► JsonLdParser extracts from ld+json                        │
│     ├─► OpenGraphParser extracts from meta tags                   │
│     └─► GenericCssParser extracts from CSS selectors              │
│  16. ScrapedProductDTO built: {title, price, currency, image}     │
│  17. ProductRepository->updateOrCreate() saves to MySQL           │
│  18. Return JSON response to frontend                             │
└──────────────────────────────────┬──────────────────────────────────┘
                                   │
                                   ▼
┌─────────────────────────────────────────────────────────────────────┐
│  FRONTEND (Next.js :3000)                                          │
│                                                                     │
│  19. Show success alert: "Product scraped successfully!"           │
│  20. refetchProducts() triggers immediate data refresh             │
│  21. Auto-dismiss alert after 3 seconds                           │
│  22. Product appears in ProductGrid                                │
└─────────────────────────────────────────────────────────────────────┘
```

### 6.2 Fetcher Chain Fallback Logic

```
HTTP Fetch Attempt 1: ProxyGoFetcher
    │
    ├── use_proxy == true?
    │     No  → skip to next fetcher
    │     Yes → attempt fetch via Go proxy
    │
    ├── Success? → return HTML ✓
    │
    └── Failure? → fall through
           │
           ▼
HTTP Fetch Attempt 2: GuzzleFetcher (always supported)
    │
    ├── Attempt direct HTTP with rotated headers
    │   • Random User-Agent from pool of 10
    │   • Browser-like headers (Sec-CH-UA, Sec-Fetch-*)
    │   • Retry with exponential backoff (2 retries, 300ms backoff)
    │
    ├── Success? → return HTML ✓
    │
    └── Failure? → fall through
           │
           ▼
HTTP Fetch Attempt 3: NodeFetcher (last resort)
    │
    ├── Shell out to: node scripts/node-fetch.mjs
    │   • Passes URL and timeout as arguments
    │   • Reads HTML from stdout
    │   • Reads errors from stderr
    │
    ├── Success? → return HTML ✓
    │
    └── Failure? → throw Exception("All fetchers failed")
```

### 6.3 Parser Chain Merge Logic

```
ScrapedProductDTO (empty)
    │
    ▼
JsonLdParser.parse()
    │
    ├── Finds <script type="application/ld+json">
    ├── Traverses @graph, nested offers, ImageObject
    ├── Extracts: title, price, currency, imageUrl
    │
    └── Merge into DTO
        │
        ▼
    DTO validity check:
    ├── title ✓ AND price ✓ → DONE (return early)
    └── Missing fields → continue
        │
        ▼
OpenGraphParser.parse()
    │
    ├── Reads og:title, og:price:amount, og:image
    ├── Reads Twitter Card tags as fallback
    │
    └── Merge into DTO (fill missing fields only)
        │
        ▼
    DTO validity check:
    ├── All fields valid → DONE
    └── Still missing fields → continue
        │
        ▼
GenericCssParser.parse()
    │
    ├── Selectors configured per marketplace:
    │   • Amazon: .a-price-whole + .a-price-fraction
    │   • Jumia: .-pamount > span
    │   • BooksToScrape: .price_color
    │   • Generic: .price, [data-price], etc.
    │
    └── Merge into DTO (fill remaining gaps)
        │
        ▼
    Final DTO returned (may be partial)
```

---

## 7. Data Flow Diagrams

### 7.1 Product Listing Flow

```
[User] → [Frontend] → [Backend] → [MySQL] → [Backend] → [Frontend] → [User]
         GET /api/products          SELECT * FROM products
```

### 7.2 Product Scraping Flow

```
[User] → [Frontend] → [Backend] → [Go Service] → [External Site]
         POST /api/products/scrape  GET /api/proxy/next
                                    POST /api/proxy/report
         [Backend] → [MySQL] → [Backend] → [Frontend] → [User]
         INSERT/UPDATE products
```

### 7.3 Seed Demo Flow

```
[User clicks "Seed Demo"]
         │
         ▼
[Frontend] → POST /api/products/seed-demo
         │
         ▼
[Backend] ScraperService->scrape() called 6 times
         (one for each demo URL from config/scraper.php)
         │
         ▼
[For each demo URL:]
         ├── Fetch HTML (direct, no proxy)
         ├── Parse product data
         └── Store in MySQL
         │
         ▼
[Frontend] refetchProducts() → shows 6 demo products
```

### 7.4 Auto-Refresh Cycle

```
┌─ 30 second interval ──────────────────────┐
│                                            │
│  [Frontend]                                │
│    │                                       │
│    ├── Countdown: 30 → 29 → 28 → ... → 0  │
│    │                                       │
│    ├── At 0:                               │
│    │   GET /api/products                   │
│    │        │                              │
│    │        ▼                              │
│    │   [Backend] SELECT * FROM products    │
│    │        │                              │
│    │        ▼                              │
│    │   [Frontend] Update product grid      │
│    │                                       │
│    └── Reset countdown to 30               │
│                                            │
└────────────────────────────────────────────┘
```

### 7.5 Proxy Health Monitoring Cycle

```
┌─ 15 second interval ──────────────────────┐
│                                            │
│  [Frontend]                                │
│    │                                       │
│    ├── GET /api/proxy-health               │
│    │        │                              │
│    │        ▼                              │
│    │   [Backend]                           │
│    │     GET /api/health                   │
│    │        │                              │
│    │        ▼                              │
│    │   [Go Service]                        │
│    │     Count: total=5, active=3          │
│    │        │                              │
│    │        ▼                              │
│    │   [Backend] Return health response    │
│    │        │                              │
│    │        ▼                              │
│    │   [Frontend]                          │
│    │     Update ProxyStatusCard            │
│    │     Show: 🟢 3/5 active proxies      │
│    │                                       │
│    └── Repeat in 15s                       │
│                                            │
└────────────────────────────────────────────┘
```

---

## 8. Shutdown & Cleanup

### 8.1 Frontend Shutdown

```
Browser tab closed or page navigated away
       │
       ▼
React cleanup functions run:
  • useProductsQuery: clearInterval (stops auto-refresh)
  • useProxyHealth: clearInterval (stops health polling)
  • Event listeners removed
  • Component tree unmounted
```

### 8.2 Backend Shutdown

```
Ctrl+C in terminal running `php artisan serve`
       │
       ▼
PHP process receives SIGINT
       │
       ▼
Graceful shutdown:
  • Finish current request (if any)
  • Close MySQL connections
  • Release resources
  • Process exits
```

### 8.3 Go Service Shutdown

```
Ctrl+C in terminal running Go service
       │
       ▼
Signal handler catches SIGINT/SIGTERM
       │
       ▼
┌─ Graceful Shutdown ────────────┐
│ 1. Create context with timeout │
│    (SHUTDOWN_TIMEOUT=5s)       │
│                                │
│ 2. Call server.Shutdown(ctx)   │
│    • Stop accepting new conns  │
│    • Wait for in-flight reqs   │
│                                │
│ 3. Release all resources       │
│                                │
│ 4. Process exits cleanly       │
└────────────────────────────────┘
```

---

## Summary

| Component | Lifecycle Phase | Key Actions |
|-----------|----------------|-------------|
| **Next.js Frontend** | Boot | Compile TS, start dev server, redirect to /products |
| | Running | 30s auto-refresh, 15s proxy health poll, user interactions |
| | Shutdown | Clear intervals, unmount components |
| **Laravel Backend** | Boot | Load .env, bind providers, connect MySQL, start HTTP |
| | Running | Handle API requests, scrape URLs, store products, proxy to Go |
| | Shutdown | Finish requests, close DB, exit |
| **Go Proxy Service** | Boot | Load config, init pool, register routes, start HTTP |
| | Running | Round-robin proxy selection, health tracking, failover |
| | Shutdown | Graceful shutdown with 5s timeout |
| **MySQL** | Running | Serve queries, handle concurrent access |
| | Shutdown | Close connections, flush data |
