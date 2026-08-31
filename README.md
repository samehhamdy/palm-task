# 🌐 ScraperFlow — Full-Stack Web Scraping & Proxy Management Platform

A distributed, production-ready web scraping system comprising a **Laravel 13 (PHP 8.3)** API backend, a **Next.js 16 (React 19)** frontend, and a **Golang 1.27** proxy management microservice.

---

## 🏗️ Architecture & Project Structure

```
task/
├── README.md                      ← Root instructions (this file)
│
├── proxy-service/                 ← Go Proxy Microservice (:8081)
│   ├── cmd/server/main.go         ← Server entry point & graceful shutdown
│   ├── internal/
│   │   ├── config/config.go       ← Configuration loader
│   │   ├── handler/proxy_handler.go ← REST HTTP endpoints
│   │   ├── model/proxy.go         ← Proxy domain structs & metrics
│   │   └── service/
│   │       ├── proxy_service.go   ← Round-robin mutex rotation & health checks
│   │       └── proxy_service_test.go ← Unit tests
│   ├── bin/proxy-server           ← Compiled binary
│   └── go.mod
│
└── scraper-app/                   ← Full-Stack Application
    ├── backend/                   ← Laravel 13 API (:8000)
    │   ├── app/
    │   │   ├── Http/Controllers/Api/ProductController.php
    │   │   ├── Models/Product.php
    │   │   ├── Repositories/      ← Repository Pattern
    │   │   │   ├── Contracts/ProductRepositoryInterface.php
    │   │   │   └── ProductRepository.php
    │   │   ├── Services/          ← Business Logic Layer
    │   │   │   ├── ScraperService.php     (Guzzle + DomCrawler)
    │   │   │   ├── UserAgentRotator.php   (Rotates headers)
    │   │   │   └── ProxyClientService.php (Connects to Go service)
    │   │   └── Providers/RepositoryServiceProvider.php
    │   ├── database/migrations/
    │   └── routes/api.php
    │
    └── frontend/                  ← Next.js 16 App Router (:3000)
        ├── src/app/
        │   ├── layout.tsx         ← SEO metadata & Inter font
        │   ├── page.tsx           ← Redirects to /products
        │   ├── products/page.tsx  ← /products page with 30s auto-refresh
        │   └── globals.css        ← Vanilla CSS design system (dark mode)
        ├── src/components/        ← Modular UI components
        │   ├── Header.tsx         (Countdown ticker & stats)
        │   ├── ScrapeBar.tsx      (Scrape input & proxy toggle)
        │   ├── ProductCard.tsx    (Product card with image & price)
        │   ├── ProductGrid.tsx    (Responsive grid, search & sort)
        │   └── ProxyStatusCard.tsx(Go microservice telemetry)
        └── src/hooks/useProducts.ts ← 30s polling hook
```

---

## ⚡ Prerequisites

Ensure you have the following installed on your machine:

| Component | Minimum Version | Verified Version |
|---|---|---|
| **Go** | `>= 1.22` | `1.27.0` |
| **PHP** | `>= 8.2` | `8.3.29` |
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

---

## ✨ Features Checklist

- [x] **Laravel 13 Backend**:
  - [x] MySQL `scraper_db` with `products` table (`id`, `title`, `price`, `image_url`, `created_at`).
  - [x] **Repository Pattern**: `ProductRepositoryInterface` and `ProductRepository`.
  - [x] **Service Layer**: `ScraperService`, `UserAgentRotator`, `ProxyClientService`.
  - [x] Guzzle HTTP Client with user-agent rotation and multi-selector DOM crawler.
  - [x] `GET /api/products` and `POST /api/products/scrape`.

- [x] **Go 1.27 Microservice**:
  - [x] Thread-safe round-robin proxy rotation (`sync.RWMutex`).
  - [x] Dynamic health tracking and automatic failure threshold recovery.
  - [x] REST endpoints (`/api/proxy/next`, `/api/proxy/list`, `/api/proxy/report`, `/api/health`).

- [x] **Next.js 16 Frontend**:
  - [x] `/products` page with live API fetch.
  - [x] Responsive CSS Grid with images, titles, formatted prices, and IDs.
  - [x] 30-second auto-refresh with visible countdown timer.
  - [x] Interactive URL scraper with proxy routing toggle.
