# 🌐 ScraperFlow — Full-Stack Web Scraping & Proxy Management Platform

A distributed, production-ready web scraping system comprising a **Laravel 13 (PHP 8.3)** API backend, a **Next.js 16 (React 19)** frontend, and a **Golang 1.27** proxy management microservice.

---

## 🏗️ Architecture & Project Structure

```
task/
├── README.md                          ← Root instructions (this file)
│
├── proxy-service/                     ← Go Proxy Microservice (:8081)
│   ├── cmd/server/main.go             ← Server entry point & graceful shutdown
│   ├── internal/
│   │   ├── config/config.go           ← Configuration loader
│   │   ├── handler/proxy_handler.go   ← REST HTTP endpoints
│   │   ├── loader/loader.go           ← Proxy JSON config loader
│   │   ├── middleware/
│   │   │   ├── cors.go                ← CORS headers & preflight handling
│   │   │   └── logging.go            ← Request logging middleware
│   │   ├── model/
│   │   │   ├── proxy.go               ← Proxy domain structs & metrics
│   │   │   ├── request.go             ← ReportRequest payload
│   │   │   └── response.go            ← ProxyResponse & HealthResponse
│   │   └── service/
│   │       ├── proxy_service.go       ← Round-robin mutex rotation & health checks
│   │       └── proxy_service_test.go  ← Unit tests & benchmarks
│   ├── go.mod
│   └── PROXY_SERVICE_DOCUMENTATION.md
│
└── scraper-app/                       ← Full-Stack Application
    ├── backend/                       ← Laravel 13 API (:8000)
    │   ├── app/
    │   │   ├── DTOs/
    │   │   │   ├── Proxy.php           ← Proxy lease data transfer object
    │   │   │   └── ScrapedProductDTO.php ← Parsed product DTO
    │   │   ├── Exceptions/
    │   │   │   └── ScraperException.php ← Domain-specific exception
    │   │   ├── Http/
    │   │   │   ├── Controllers/Api/
    │   │   │   │   ├── ProductController.php ← Products CRUD & scraping
    │   │   │   │   └── ProxyController.php   ← Proxy health endpoint
    │   │   │   ├── Requests/
    │   │   │   │   └── StoreScrapeRequest.php ← Scrape request validation
    │   │   │   └── Resources/
    │   │   │       └── ProductResource.php    ← JSON response shaping
    │   │   ├── Models/
    │   │   │   ├── Product.php
    │   │   │   └── User.php
    │   │   ├── Providers/
    │   │   │   ├── AppServiceProvider.php
    │   │   │   ├── ParserServiceProvider.php       ← Wires parser chain
    │   │   │   ├── RepositoryServiceProvider.php   ← Repository bindings
    │   │   │   └── ScraperConfigServiceProvider.php ← Config validation on boot
    │   │   ├── Repositories/           ← Repository Pattern
    │   │   │   ├── Contracts/
    │   │   │   │   └── ProductRepositoryInterface.php
    │   │   │   └── ProductRepository.php
    │   │   └── Services/
    │   │       ├── BrowserHeadersFactory.php    ← Realistic browser headers
    │   │       ├── ProxyClientService.php       ← Connects to Go service
    │   │       ├── ScraperService.php           ← Orchestrates fetch & parse
    │   │       ├── UserAgentRotator.php         ← Rotates user-agent strings
    │   │       └── Scraper/
    │   │           ├── UrlNormalizer.php        ← Strips tracking params
    │   │           ├── Fetchers/
    │   │           │   ├── HttpFetcherInterface.php
    │   │           │   ├── HttpFetcherManager.php ← Chain of Responsibility
    │   │           │   ├── GuzzleFetcher.php
    │   │           │   ├── NodeFetcher.php        ← Node.js subprocess fallback
    │   │           │   └── ProxyGoFetcher.php     ← Routes via Go service
    │   │           └── Parsers/
    │   │               ├── ProductParserInterface.php
    │   │               ├── UniversalCompositeParser.php ← Chain of Responsibility
    │   │               ├── JsonLdParser.php
    │   │               ├── OpenGraphParser.php
    │   │               ├── GenericCssParser.php
    │   │               ├── EmbeddedJsonStateParser.php
    │   │               ├── AmazonPriceExtractor.php
    │   │               └── ParsingUtilities.php
    │   ├── config/
    │   │   └── scraper.php             ← Scraper-specific config
    │   ├── database/migrations/
    │   ├── routes/api.php
    │   ├── scripts/node-fetch.mjs      ← Node.js subprocess fetcher
    │   └── tests/                      ← PHPUnit tests
    │
    └── frontend/                      ← Next.js 16 App Router (:3000)
        ├── src/
        │   ├── app/
        │   │   ├── layout.tsx          ← SEO metadata & Inter font
        │   │   ├── page.tsx            ← Redirects to /products
        │   │   ├── products/page.tsx   ← /products page with 30s auto-refresh
        │   │   └── globals.css         ← Vanilla CSS design system (dark mode)
        │   ├── components/             ← Modular UI components
        │   │   ├── Header.tsx          (Countdown ticker & stats)
        │   │   ├── ScrapeBar.tsx       (Scrape input & proxy toggle)
        │   │   ├── ProductCard.tsx     (Product card with image & price)
        │   │   ├── ProductGrid.tsx     (Responsive grid, search & sort)
        │   │   └── ProxyStatusCard.tsx (Go microservice telemetry)
        │   ├── config/
        │   │   └── presets.ts          ← Pre-configured demo URLs
        │   ├── hooks/
        │   │   ├── useProductsQuery.ts ← 30s polling hook
        │   │   ├── useProxyHealth.ts   ← Go service health polling
        │   │   └── useScrapeActions.ts ← Scrape & seed action states
        │   ├── lib/
        │   │   ├── api.ts              ← Centralized API client
        │   │   ├── format.ts           ← Price/date formatting
        │   │   ├── selectors.ts        ← CSS selector constants
        │   │   └── __tests__/          ← Vitest unit tests
        │   ├── services/
        │   │   └── productService.ts   ← Product API service layer
        │   └── types/
        │       └── product.ts          ← TypeScript type definitions
        └── package.json
```

---

## ⚡ Prerequisites

Ensure you have the following installed on your machine:

| Component | Minimum Version | Verified Version |
|---|---|---|
| **Go** | `>= 1.22` | `1.27.0` |
| **PHP** | `>= 8.3` | `8.3.29` |
| **Composer** | `>= 2.0` | `2.10.2` |
| **Node.js** | `>= 20.0` | `v22.19.0` |
| **npm** | `>= 9.0` | `10.9.3` |
| **MySQL** | `>= 8.0` | `8.3.0` |

---

## 🚀 How to Run All Apps

Open 3 terminal tabs to run the services:

### Tab 1: Start Golang Proxy Microservice (Port `8081`)

```bash
cd proxy-service

# Run tests (optional)
go test ./...

# Build binary
go build -o bin/proxy-server ./cmd/server

# Start server
./bin/proxy-server
```
> Running at: `http://localhost:8081`  
> Health check: `http://localhost:8081/api/health`

---

### Tab 2: Start Laravel Backend API (Port `8000`)

```bash
cd scraper-app/backend

# 1. Install dependencies (if not already installed)
composer install

# 2. Setup MySQL database
mysql -u root -e "CREATE DATABASE IF NOT EXISTS scraper_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Run migrations
php artisan migrate

# 4. Run tests (optional)
php artisan test

# 5. Start server
php artisan serve --host=127.0.0.1 --port=8000
```
> Running at: `http://localhost:8000`  
> API Base: `http://localhost:8000/api/products`

---

### Tab 3: Start Next.js Frontend (Port `3000`)

```bash
cd scraper-app/frontend

# 1. Install npm dependencies (if not already installed)
npm install

# 2. Run dev server
npm run dev -- -p 3000
```
> Open your browser at: **[http://localhost:3000/products](http://localhost:3000/products)**

---

## 🧪 Testing & Verification

### 1. Test Seed Products via API
```bash
# Seed 6 live products from BooksToScrape sandbox
curl -X POST http://127.0.0.1:8000/api/products/seed-demo

# Fetch stored products
curl http://127.0.0.1:8000/api/products
```

### 2. Test Scraping with Custom URL
```bash
curl -X POST http://127.0.0.1:8000/api/products/scrape \
  -H "Content-Type: application/json" \
  -d '{"url":"https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html","use_proxy":true}'
```

### 3. Test Proxy Microservice Rotation
```bash
# Call twice to observe round-robin rotation between proxy nodes
curl http://127.0.0.1:8081/api/proxy/next
curl http://127.0.0.1:8081/api/proxy/next
```

### 4. Test Proxy Health via Laravel
```bash
curl http://127.0.0.1:8000/api/proxy-health
```

---

## 📡 API Endpoints

### Laravel Backend (`:8000`)

| Method | Endpoint | Description | Throttle |
|--------|----------|-------------|----------|
| `GET` | `/api/products` | List all products | — |
| `GET` | `/api/products/{id}` | Get single product by ID | — |
| `POST` | `/api/products/scrape` | Scrape a URL for products | 20 req/min |
| `POST` | `/api/products/seed-demo` | Seed 6 demo products | 5 req/min |
| `GET` | `/api/proxy-health` | Proxy service health check | — |

### Go Proxy Service (`:8081`)

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/proxy/next` | Get next proxy (round-robin) |
| `GET` | `/api/proxy/list` | List all proxies with status |
| `POST` | `/api/proxy/report` | Report proxy success/failure |
| `GET` | `/api/health` | Service health check |

---

## 🏛️ Backend Architecture

### Scraper Pipeline (Chain of Responsibility)

```
URL → UrlNormalizer → HttpFetcherManager → UniversalCompositeParser → ScrapedProductDTO
                          │                         │
                          ▼                         ▼
                   Fetcher Chain:              Parser Chain:
                   1. ProxyGoFetcher           1. JsonLdParser
                   2. GuzzleFetcher            2. OpenGraphParser
                   3. NodeFetcher              3. GenericCssParser
                                                4. EmbeddedJsonStateParser
                                                5. AmazonPriceExtractor
```

### Service Layers

- **Repository Pattern**: `ProductRepositoryInterface` → `ProductRepository`
- **DTOs**: `ScrapedProductDTO`, `Proxy`
- **Validation**: `StoreScrapeRequest` (Form Request)
- **Resources**: `ProductResource` (JSON shaping)
- **Config Validation**: `ScraperConfigServiceProvider` validates timeouts, currency codes, user agents, and parser configs on boot

---

## ✨ Features Checklist

- [x] **Laravel 13 Backend**:
  - [x] MySQL `scraper_db` with `products` table (`id`, `title`, `price`, `currency`, `image_url`, `created_at`).
  - [x] **Repository Pattern**: `ProductRepositoryInterface` and `ProductRepository`.
  - [x] **Service Layer**: `ScraperService`, `UserAgentRotator`, `ProxyClientService`.
  - [x] **Scraper Pipeline**: Chain of Responsibility with 3 fetchers and 5 parsers.
  - [x] **DTOs**: `ScrapedProductDTO`, `Proxy` for type-safe data transfer.
  - [x] **Form Request Validation**: `StoreScrapeRequest` validates URL and proxy toggle.
  - [x] **API Resources**: `ProductResource` shapes JSON responses.
  - [x] **URL Normalizer**: Strips tracking parameters (utm_*, fbclid, gclid, etc.).
  - [x] **Browser Headers Factory**: Builds realistic browser request headers.
  - [x] **Rate Limiting**: 20 req/min on scrape, 5 req/min on seed-demo.
  - [x] **Laravel Sanctum**: Authentication package included.
  - [x] **PHPStan/Larastan**: Static analysis.
  - [x] **Laravel Pint**: Code formatting.
  - [x] PHPUnit tests (Feature + Unit).

- [x] **Go 1.27 Microservice**:
  - [x] Thread-safe round-robin proxy rotation (`sync.RWMutex`).
  - [x] Dynamic health tracking and automatic failure threshold recovery.
  - [x] CORS and logging middleware.
  - [x] JSON config file loader.
  - [x] REST endpoints (`/api/proxy/next`, `/api/proxy/list`, `/api/proxy/report`, `/api/health`).
  - [x] Configurable CORS, request body size limits, and graceful shutdown.
  - [x] Unit tests and benchmarks.

- [x] **Next.js 16 Frontend**:
  - [x] `/products` page with live API fetch.
  - [x] Responsive CSS Grid with images, titles, formatted prices, and IDs.
  - [x] 30-second auto-refresh with visible countdown timer.
  - [x] Interactive URL scraper with proxy routing toggle.
  - [x] **3 Custom Hooks**: `useProductsQuery`, `useProxyHealth`, `useScrapeActions`.
  - [x] **Preset URL Chips**: Pre-configured demo URLs (BooksToScrape, Jumia, Amazon, Noon).
  - [x] **Service Layer**: `productService.ts` for API operations.
  - [x] **TypeScript Types**: `Product`, `ProductsApiResponse`, `ScrapeApiResponse`, etc.
  - [x] **Vitest Unit Tests**: Tests for API client, formatting, and selectors.
