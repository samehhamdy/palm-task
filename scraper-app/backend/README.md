# ScraperFlow — Laravel Backend API

A robust RESTful API built with **Laravel 13** and **PHP 8.3** implementing the **Repository Pattern** and **Service Layer** for eCommerce web scraping, user-agent rotation, proxy microservice integration, and MySQL persistence.

---

## 🏛️ Architecture & Design Patterns

The backend follows enterprise clean-code architecture:

- **Repository Pattern**:
  - [`ProductRepositoryInterface`](app/Repositories/Contracts/ProductRepositoryInterface.php): Defines contracts for data access.
  - [`ProductRepository`](app/Repositories/ProductRepository.php): Implements Eloquent ORM operations.
  - [`RepositoryServiceProvider`](app/Providers/RepositoryServiceProvider.php): Binds interface to implementation in the IoC container.

- **Service Layer**:
  - [`ScraperService`](app/Services/ScraperService.php): Orchestrates HTTP requests with **Guzzle**, rotates browser headers, and parses DOM elements using **Symfony DomCrawler**.
  - [`UserAgentRotator`](app/Services/UserAgentRotator.php): Provides randomized modern desktop and mobile user-agent headers.
  - [`ProxyClientService`](app/Services/ProxyClientService.php): Connects to the Go proxy management microservice (`:8081`).

- **Database Model**:
  - [`Product`](app/Models/Product.php): Represents scraped products (`id`, `title`, `price`, `image_url`, `created_at`, `updated_at`).

---

## 🚀 Getting Started

### Prerequisites
- PHP `>= 8.2` (PHP 8.3 recommended)
- Composer `>= 2.0`
- MySQL `>= 8.0`

### 1. Installation
```bash
# Navigate to the backend directory
cd scraper-app/backend

# Install dependencies
composer install
```

### 2. Environment Configuration
Create or update `.env`:
```env
APP_NAME=ScraperFlow
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=scraper_db
DB_USERNAME=root
DB_PASSWORD=

PROXY_SERVICE_URL=http://127.0.0.1:8081
```

### 3. Database Migration
```bash
# Create database in MySQL if not exists
mysql -u root -e "CREATE DATABASE IF NOT EXISTS scraper_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Run migrations
php artisan migrate
```

### 4. Start the Server
```bash
php artisan serve --host=127.0.0.1 --port=8000
```

---

## 📡 API Reference

### 1. Get All Products
- **Endpoint**: `GET /api/products`
- **Response**:
```json
{
  "success": true,
  "count": 6,
  "data": [
    {
      "id": 1,
      "title": "A Light in the Attic",
      "price": "51.77",
      "image_url": "https://books.toscrape.com/media/cache/fe/72/fe72f0532301ec28892ae79a629a293c.jpg",
      "created_at": "2026-08-29T14:50:12.000000Z",
      "updated_at": "2026-08-29T14:50:12.000000Z"
    }
  ]
}
```

### 2. Scrape Product from URL
- **Endpoint**: `POST /api/products/scrape`
- **Body**:
```json
{
  "url": "https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html",
  "use_proxy": false
}
```
- **Response** (`201 Created`):
```json
{
  "success": true,
  "message": "Product scraped and saved successfully",
  "data": {
    "id": 1,
    "title": "A Light in the Attic",
    "price": "51.77",
    "image_url": "https://books.toscrape.com/media/cache/fe/72/fe72f0532301ec28892ae79a629a293c.jpg"
  }
}
```

### 3. Seed Demo eCommerce Products
- **Endpoint**: `POST /api/products/seed-demo`
- **Description**: Scrapes a batch of sandbox eCommerce products from BooksToScrape.

### 4. Check Go Proxy Microservice Health
- **Endpoint**: `GET /api/proxy-health`
- **Response**:
```json
{
  "success": true,
  "proxy_microservice": {
    "status": "healthy",
    "total_proxies": 5,
    "active_proxies": 5,
    "timestamp": "2026-08-29T14:50:11Z"
  }
}
```

---

## 🧪 Testing

Run PHPUnit automated test suite:
```bash
php artisan test
```
