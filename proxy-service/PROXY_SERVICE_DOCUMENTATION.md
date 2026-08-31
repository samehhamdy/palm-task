# Go Proxy Management Microservice

## Overview

The **Proxy Management Microservice** is a lightweight, high-performance Go service that manages a pool of HTTP proxy servers for the ScraperFlow web scraping platform. It handles proxy rotation, health tracking, and status reporting via a simple REST API.

### Key Features
- **Round-robin proxy rotation** with automatic inactive proxy skipping
- **Health tracking** with configurable failure thresholds
- **Thread-safe** concurrent access using Go's sync primitives
- **Zero external dependencies** - pure Go standard library
- **In-memory storage** for maximum performance
- **Graceful shutdown** handling

### Technology Stack
- **Language:** Go 1.27
- **HTTP Server:** Go standard library `net/http`
- **Port:** 8081 (configurable)
- **Storage:** In-memory (no database)

---

## How It Works

### Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    ScraperFlow Platform                      │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────┐     │
│  │   Next.js   │    │   Laravel   │    │     Go      │     │
│  │  Frontend   │◄──►│   Backend   │◄──►│   Proxy     │     │
│  │  (Port 3000)│    │  (Port 8000)│    │   Service   │     │
│  └─────────────┘    └─────────────┘    │  (Port 8081)│     │
│                                         └──────┬──────┘     │
│                                                │            │
│                                         ┌──────▼──────┐     │
│                                         │   Proxy     │     │
│                                         │    Pool     │     │
│                                         │  (In-Memory)│     │
│                                         └─────────────┘     │
└─────────────────────────────────────────────────────────────┘
```

### Component Breakdown

| Component | File | Purpose |
|-----------|------|---------|
| **Config** | `internal/config/config.go` | Loads and validates environment variables |
| **Loader** | `internal/loader/loader.go` | Loads proxies from JSON config file |
| **Model** | `internal/model/proxy.go` | Domain struct and validation |
| | `internal/model/request.go` | Request payload structs |
| | `internal/model/response.go` | Response payload structs |
| **Service** | `internal/service/proxy_service.go` | Core business logic (rotation, health tracking) |
| **Handler** | `internal/handler/proxy_handler.go` | HTTP request handlers (REST API) |
| **Middleware** | `internal/middleware/cors.go` | CORS header injection |
| | `internal/middleware/logging.go` | Request logging |
| **Main** | `cmd/server/main.go` | Application bootstrap and server setup |

### Data Flow

1. **Laravel Backend** calls `GET /api/proxy/next` to get the next available proxy
2. **Laravel Backend** uses the proxy to perform a web scrape
3. **Laravel Backend** calls `POST /api/proxy/report` to report success/failure
4. **Go Service** updates proxy health status based on the report
5. **Go Service** automatically deactivates proxies that exceed failure threshold
6. **Frontend** displays proxy health status via Laravel API

---

## Service Lifecycle

### 1. Startup Phase

```
┌─────────────────────────────────────────────────────────────┐
│                     STARTUP SEQUENCE                         │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  1. Load Configuration                                       │
│     ├─ Read PORT environment variable (default: 8081)       │
│     └─ Read MAX_FAILURES environment variable (default: 3)  │
│                                                              │
│  2. Load Proxies from File                                   │
│     ├─ Read PROXY_CONFIG_FILE environment variable           │
│     └─ Parse JSON file into proxy pool                       │
│                                                              │
│  3. Create Service Layer                                     │
│     ├─ Initialize round-robin index to 0                    │
│     └─ Set up thread-safe mutex locks                       │
│                                                              │
│  4. Setup HTTP Server                                        │
│     ├─ Register API routes                                  │
│     ├─ Apply middleware (CORS, Logging)                     │
│     └─ Configure timeouts (Read: 10s, Write: 10s)          │
│                                                              │
│  5. Start Listening                                          │
│     ├─ Bind to configured port                              │
│     └─ Log startup message                                  │
│                                                              │
│  6. Setup Graceful Shutdown                                  │
│     ├─ Listen for SIGINT/SIGTERM signals                    │
│     └─ Prepare shutdown handler                             │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### 2. Running Phase

**Normal Operation:**
- Service handles incoming HTTP requests concurrently
- All proxy data stored in memory (no disk I/O)
- Thread-safe access via `sync.RWMutex`
- Automatic health monitoring and proxy rotation

**Request Processing:**
1. Client sends HTTP request
2. Middleware logs request and applies CORS headers
3. Handler validates request and calls service layer
4. Service processes business logic
5. Handler formats JSON response
6. Response sent to client

### 3. Shutdown Phase

```
┌─────────────────────────────────────────────────────────────┐
│                    SHUTDOWN SEQUENCE                         │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  1. Signal Received (SIGINT/SIGTERM)                        │
│     └─ Shutdown handler triggered                           │
│                                                              │
│  2. Create Shutdown Context                                  │
│     └─ 5-second deadline for graceful shutdown              │
│                                                              │
│  3. Stop Accepting New Connections                           │
│     └─ Server stops accepting new HTTP requests             │
│                                                              │
│  4. Wait for In-Flight Requests                              │
│     └─ Complete any currently processing requests           │
│                                                              │
│  5. Cleanup Resources                                        │
│     └─ Close server connections                             │
│                                                              │
│  6. Exit Process                                             │
│     └─ Clean exit with status code 0                        │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## API Reference

### Base URL
```
http://localhost:8081
```

### Endpoints

#### 1. Get Next Proxy
**Endpoint:** `GET /api/proxy/next`

**Description:** Returns the next available proxy in round-robin rotation. Automatically skips inactive proxies.

**Request:**
```bash
curl http://localhost:8081/api/proxy/next
```

**Response (Success):**
```json
{
  "success": true,
  "data": {
    "proxy": {
      "id": "proxy-us-east-1",
      "host": "198.51.100.10",
      "port": 8080,
      "protocol": "http",
      "is_active": true,
      "fail_count": 0,
      "success_count": 15,
      "last_used": "2026-08-30T10:30:00Z",
      "created_at": "2026-08-30T08:00:00Z"
    },
    "address": "http://198.51.100.10:8080"
  }
}
```

**Response (No Active Proxies):**
```json
{
  "success": false,
  "error": "no active proxies available"
}
```

**Status Codes:**
- `200 OK` - Success
- `503 Service Unavailable` - No active proxies

---

#### 2. Get All Proxies
**Endpoint:** `GET /api/proxy/list`

**Description:** Returns all proxies in the pool with their current status.

**Request:**
```bash
curl http://localhost:8081/api/proxy/list
```

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": "proxy-us-east-1",
      "host": "198.51.100.10",
      "port": 8080,
      "protocol": "http",
      "is_active": true,
      "fail_count": 0,
      "success_count": 15,
      "last_used": "2026-08-30T10:30:00Z",
      "created_at": "2026-08-30T08:00:00Z"
    },
    {
      "id": "proxy-us-west-1",
      "host": "198.51.100.11",
      "port": 3128,
      "protocol": "http",
      "is_active": true,
      "fail_count": 1,
      "success_count": 8,
      "last_used": "2026-08-30T10:25:00Z",
      "created_at": "2026-08-30T08:00:00Z"
    }
  ],
  "total": 5
}
```

**Status Codes:**
- `200 OK` - Success

---

#### 3. Report Proxy Status
**Endpoint:** `POST /api/proxy/report`

**Description:** Reports the success or failure of a proxy operation. Updates proxy health status.

**Request:**
```bash
curl -X POST http://localhost:8081/api/proxy/report \
  -H "Content-Type: application/json" \
  -d '{
    "id": "proxy-us-east-1",
    "success": true,
    "message": "Scrape completed successfully"
  }'
```

**Request Body:**
```json
{
  "id": "string",      // Required: Proxy ID
  "success": "boolean", // Required: true for success, false for failure
  "message": "string"   // Optional: Additional message
}
```

**Response (Success):**
```json
{
  "success": true,
  "message": "proxy status recorded successfully"
}
```

**Response (Proxy Not Found):**
```json
{
  "success": false,
  "error": "proxy not found"
}
```

**Status Codes:**
- `200 OK` - Success
- `400 Bad Request` - Invalid request body
- `404 Not Found` - Proxy ID not found
- `413 Payload Too Large` - Request body exceeds limit

---

#### 4. Health Check
**Endpoint:** `GET /api/health`

**Description:** Returns service health status and proxy pool statistics.

**Request:**
```bash
curl http://localhost:8081/api/health
```

**Response:**
```json
{
  "status": "healthy",
  "total_proxies": 5,
  "active_proxies": 4,
  "timestamp": "2026-08-30T10:30:00Z"
}
```

**Health Status Values:**
- `healthy` - At least one proxy is active
- `degraded - no active proxies` - No active proxies available

**Status Codes:**
- `200 OK` - Success

---

## Usage Examples

### Example 1: Complete Scraping Workflow

**Step 1: Get a proxy for scraping**
```bash
# Request next available proxy
curl http://localhost:8081/api/proxy/next

# Response:
# {
#   "success": true,
#   "data": {
#     "proxy": { "id": "proxy-us-east-1", ... },
#     "address": "http://198.51.100.10:8080"
#   }
# }
```

**Step 2: Use proxy for web scraping (in your application)**
```php
// PHP/Laravel example
$proxy = 'http://198.51.100.10:8080';
$url = 'https://example.com';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_PROXY, $proxy);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
```

**Step 3: Report success**
```bash
# Report successful scrape
curl -X POST http://localhost:8081/api/proxy/report \
  -H "Content-Type: application/json" \
  -d '{
    "id": "proxy-us-east-1",
    "success": true,
    "message": "Scraped 150 records"
  }'

# Response:
# {
#   "success": true,
#   "message": "proxy status recorded successfully"
# }
```

---

### Example 2: Handling Proxy Failure

**Step 1: Get a proxy**
```bash
curl http://localhost:8081/api/proxy/next
# Returns proxy-us-west-1
```

**Step 2: Scrape fails**
```bash
# Report failure
curl -X POST http://localhost:8081/api/proxy/report \
  -H "Content-Type: application/json" \
  -d '{
    "id": "proxy-us-west-1",
    "success": false,
    "message": "Connection timeout after 30s"
  }'

# Proxy fail_count increases from 0 to 1
```

**Step 3: Multiple failures trigger deactivation**
```bash
# After 3 consecutive failures (MAX_FAILURES=3)
# Proxy is automatically deactivated

# Check proxy status
curl http://localhost:8081/api/proxy/list

# Response shows proxy-us-west-1 with:
# "is_active": false
# "fail_count": 3
```

**Step 4: Recovery**
```bash
# When proxy becomes available again, report success
curl -X POST http://localhost:8081/api/proxy/report \
  -H "Content-Type: application/json" \
  -d '{
    "id": "proxy-us-west-1",
    "success": true,
    "message": "Connection restored"
  }'

# Proxy is reactivated:
# "is_active": true
# "fail_count": 0
```

---

### Example 3: Monitoring Health

**Check overall health:**
```bash
curl http://localhost:8081/api/health

# Response:
# {
#   "status": "healthy",
#   "total_proxies": 5,
#   "active_proxies": 4,
#   "timestamp": "2026-08-30T10:30:00Z"
# }
```

**Monitor proxy usage:**
```bash
# Get detailed proxy list
curl http://localhost:8081/api/proxy/list | jq

# Useful for dashboards showing:
# - Which proxies are most used
# - Success/failure rates
# - Last usage timestamps
```

---

## Configuration

### Environment Variables

| Variable | Type | Default | Validation | Description |
|----------|------|---------|------------|-------------|
| `PORT` | string | `"8081"` | Must be integer 1-65535 | Server listen port |
| `MAX_FAILURES` | int | `3` | Must be positive integer | Consecutive failures before deactivating proxy |
| `READ_TIMEOUT` | int | `10` | Must be positive integer | HTTP server read timeout (seconds) |
| `WRITE_TIMEOUT` | int | `10` | Must be positive integer | HTTP server write timeout (seconds) |
| `IDLE_TIMEOUT` | int | `120` | Must be positive integer | HTTP server idle timeout (seconds) |
| `SHUTDOWN_TIMEOUT` | int | `5` | Must be positive integer | Graceful shutdown deadline (seconds) |
| `MAX_REQUEST_BODY_BYTES` | int | `1048576` (1MB) | Must be positive integer | Max bytes for POST request body |
| `PROXY_CONFIG_FILE` | string | `""` | Valid file path | Path to JSON file with proxy definitions |
| `CORS_ALLOW_ORIGIN` | string | `"*"` | Any string | CORS allowed origins |
| `CORS_ALLOW_METHODS` | string | `"GET, POST, OPTIONS"` | Any string | CORS allowed methods |
| `CORS_ALLOW_HEADERS` | string | `"Content-Type, Authorization"` | Any string | CORS allowed headers |

### Setting Environment Variables

**Linux/macOS:**
```bash
export PORT=8081
export MAX_FAILURES=3
export PROXY_CONFIG_FILE=./proxies.json
```

**Windows:**
```cmd
set PORT=8081
set MAX_FAILURES=3
set PROXY_CONFIG_FILE=./proxies.json
```

**Docker:**
```bash
docker run -e PORT=8081 -e MAX_FAILURES=3 -e PROXY_CONFIG_FILE=/data/proxies.json proxy-service
```

---

## Proxy Configuration File

The service loads proxies from a JSON file specified by the `PROXY_CONFIG_FILE` environment variable.

### File Format

```json
[
  {
    "id": "proxy-us-east-1",
    "host": "198.51.100.10",
    "port": 8080,
    "protocol": "http",
    "username": "",
    "password": "",
    "is_active": true,
    "fail_count": 0,
    "success_count": 0,
    "last_used": "0001-01-01T00:00:00Z",
    "created_at": "0001-01-01T00:00:00Z"
  },
  {
    "id": "proxy-us-west-1",
    "host": "198.51.100.11",
    "port": 3128,
    "protocol": "http",
    "is_active": true
  }
]
```

### Required Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | string | Unique identifier for the proxy |
| `host` | string | Proxy host or IP address |
| `port` | integer | Proxy port (1-65535) |

### Optional Fields

| Field | Type | Default | Description |
|-------|------|---------|-------------|
| `protocol` | string | `"http"` | Protocol: `http`, `https`, or `socks5` |
| `username` | string | `""` | Authentication username |
| `password` | string | `""` | Authentication password (excluded from API responses) |
| `is_active` | bool | `true` | Whether the proxy is active |

---

## Integration

### Laravel Backend Integration

The Laravel backend communicates with this service via HTTP:

```php
// Example Laravel ProxyClientService
class ProxyClientService
{
    private $baseUrl = 'http://localhost:8081';

    public function getNextProxy()
    {
        $response = Http::get($this->baseUrl . '/api/proxy/next');
        return $response->json('data');
    }

    public function reportStatus($proxyId, $success, $message = '')
    {
        return Http::post($this->baseUrl . '/api/proxy/report', [
            'id' => $proxyId,
            'success' => $success,
            'message' => $message,
        ]);
    }

    public function getHealth()
    {
        return Http::get($this->baseUrl . '/api/health');
    }
}
```

### Frontend Integration

The Next.js frontend displays proxy health data:

```javascript
// Example React component
function ProxyDashboard() {
  const [health, setHealth] = useState(null);

  useEffect(() => {
    fetch('/api/proxy/health') // Laravel backend endpoint
      .then(res => res.json())
      .then(data => setHealth(data));
  }, []);

  return (
    <div>
      <h2>Proxy Pool Status</h2>
      <p>Status: {health?.status}</p>
      <p>Active: {health?.active_proxies} / {health?.total_proxies}</p>
    </div>
  );
}
```

---

## Testing

### Unit Test Coverage

The service includes comprehensive unit tests covering:

- **Round-robin rotation** - Verifies correct proxy cycling
- **Inactive proxy skipping** - Ensures broken proxies are bypassed
- **Failure threshold** - Tests automatic deactivation after MAX_FAILURES
- **Recovery** - Verifies reactivation on successful report
- **Immutability** - Confirms returned proxies are copies (safe to modify)
- **Concurrency** - Tests thread-safe access with 100 concurrent goroutines

### Running Tests

```bash
# Run all tests
go test ./...

# Run with verbose output
go test -v ./internal/service/...

# Run benchmark
go test -bench=BenchmarkGetNextProxy -benchmem ./internal/service/...
```

### Example Test Output

```
=== RUN   TestNewProxyService
--- PASS: TestNewProxyService (0.00s)
=== RUN   TestNewProxyService_EmptyPool
--- PASS: TestNewProxyService_EmptyPool (0.00s)
=== RUN   TestGetNextProxy_RoundRobin
--- PASS: TestGetNextProxy_RoundRobin (0.00s)
=== RUN   TestGetNextProxy_SkipsInactive
--- PASS: TestGetNextProxy_SkipsInactive (0.00s)
=== RUN   TestConcurrentAccess
--- PASS: TestConcurrentAccess (0.05s)
PASS
ok      proxy-service/internal/service    0.125s
```

---

## Performance

### Benchmarks

| Operation | Time | Memory | Allocations |
|-----------|------|--------|-------------|
| `GetNextProxy` (5 proxies) | ~500ns | 128 B | 2 |
| `GetNextProxy` (100 proxies) | ~800ns | 256 B | 2 |
| `ReportProxyStatus` | ~300ns | 64 B | 1 |

### Memory Usage

- **Base footprint:** ~2MB (Go runtime)
- **Per proxy:** ~500 bytes
- **Total for 5 proxies:** ~2.5MB
- **Total for 100 proxies:** ~2.5MB + 50KB = ~2.55MB

---

## Troubleshooting

### Common Issues

**1. Port already in use**
```bash
# Error: listen tcp :8081: bind: address already in use

# Solution: Change port
export PORT=8082
```

**2. No active proxies**
```bash
# Error: no active proxies available

# Solution: Check proxy health
curl http://localhost:8081/api/health
# If all proxies are inactive, check network connectivity
```

**3. Connection refused**
```bash
# Error: Connection refused

# Solution: Verify service is running
curl http://localhost:8081/api/health
# If not running, start the service
./bin/proxy-server
```

**4. Proxy config file not loaded**
```bash
# Warning: Could not read proxy config file

# Solution: Set PROXY_CONFIG_FILE environment variable
export PROXY_CONFIG_FILE=/path/to/proxies.json
# Verify the file exists and contains valid JSON
```

---

## Development

### Project Structure

```
proxy-service/
├── cmd/
│   └── server/
│       └── main.go                    # Entry point (wiring + server start)
├── internal/
│   ├── config/
│   │   └── config.go                  # Configuration loading and validation
│   ├── loader/
│   │   └── loader.go                  # Proxy JSON file loading
│   ├── middleware/
│   │   ├── cors.go                    # CORS header middleware
│   │   └── logging.go                 # Request logging middleware
│   ├── model/
│   │   ├── proxy.go                   # Proxy struct and methods
│   │   ├── request.go                 # Request payload structs
│   │   └── response.go                # Response payload structs
│   ├── handler/
│   │   └── proxy_handler.go           # HTTP request handlers
│   └── service/
│       ├── proxy_service.go           # Business logic
│       └── proxy_service_test.go      # Unit tests
├── bin/
│   └── proxy-server                   # Compiled binary
├── go.mod
└── go.sum
```

### Building

```bash
# Build for current platform
go build -o bin/proxy-server ./cmd/server

# Build for Linux (deployment)
GOOS=linux GOARCH=amd64 go build -o bin/proxy-server ./cmd/server

# Build for macOS
GOOS=darwin GOARCH=arm64 go build -o bin/proxy-server ./cmd/server
```

### Running

```bash
# Run directly
go run ./cmd/server

# Run compiled binary
./bin/proxy-server

# Run in background (Linux/macOS)
nohup ./bin/proxy-server &
```

---

## License

This is part of the ScraperFlow platform. Internal use only.
