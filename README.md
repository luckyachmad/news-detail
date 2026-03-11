# Yii2 News REST API Endpoint

Build a REST API endpoint (`/api/news/view?slug=judul-berita`) using Yii2 Basic template with PostgreSQL, Query Builder DAO, rate limiting, loose coupling (Repository → Service → Controller), external configuration, and zero hardcoded values.

---

## Table of Contents

- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Configuration](#configuration)
- [Database Setup](#database-setup)
- [Architecture](#architecture)
- [API Endpoint](#api-endpoint)
- [Rate Limiting](#rate-limiting)
- [Project Structure](#project-structure)
- [Unit Testing](#unit-testing)
- [Verification Plan](#verification-plan)

---

## Prerequisites

- **PHP** >= 7.4 (with `pdo_pgsql` and `pdo_sqlite` extensions)
- **Composer** >= 2.0
- **PostgreSQL** >= 9.5
- **Git** (optional, for version control)

---

## Installation

### 1. Clone the project

```bash
git clone <repository-url> news-detail
cd news-detail
```

### 2. Install dependencies

```bash
composer install
```

### 3. Configure environment

```bash
cp .env.example .env
```

Edit `.env` with your PostgreSQL credentials (see [Configuration](#configuration)).

### 4. Run database migration

```bash
php yii migrate --migrationPath=@app/migrations
```

### 5. Start development server

```bash
php yii serve --port=8080
```

### 6. Test the API

```bash
curl http://localhost:8080/api/news/view?slug=judul-berita
```

---

## Configuration

All configuration is externalized via the `.env` file. **No credentials are hardcoded in source code.**

### Environment Variables

```dotenv
# DATABASE CONFIGURATION (PostgreSQL)
DB_DSN=pgsql:host=localhost;port=5432;dbname=news_db
DB_USERNAME=postgres
DB_PASSWORD=qwertyuiop
DB_CHARSET=utf8
DB_TABLE_PREFIX=

# RATE LIMITER CONFIGURATION
RATE_LIMIT_REQUESTS=100     # Max requests per time window
RATE_LIMIT_PERIOD=600       # Time window in seconds (600 = 10 minutes)
```

### Configuration Files

| File | Purpose |
|------|---------|
| `.env` | Environment-specific settings (never committed) |
| `.env.example` | Template for developers (committed to VCS) |
| `config/db.php` | Database connection (reads from `$_ENV`) |
| `config/web.php` | Application config, DI bindings, URL rules |
| `config/params.php` | Centralized parameters (rate limits, table names) |
| `config/console.php` | Console commands config (migrations) |
| `config/constants/ApiMessages.php` | All API response messages (data-driven) |

---

## Database Setup

### Schema

The `news` table is created via migration with the following structure:

| Column       | Type                           | Description                     |
|--------------|--------------------------------|---------------------------------|
| `id`         | `SERIAL PRIMARY KEY`           | Auto-incrementing primary key   |
| `title`      | `VARCHAR(255) NOT NULL`        | News article title              |
| `slug`       | `VARCHAR(255) NOT NULL UNIQUE` | URL-friendly unique identifier  |
| `content`    | `TEXT NOT NULL`                | Full article content            |
| `author`     | `VARCHAR(255) NOT NULL`        | Author name                     |
| `created_at` | `TIMESTAMP DEFAULT NOW()`     | Record creation timestamp       |

### Migration Commands

```bash
# Run migration (create tables)
php yii migrate --migrationPath=@app/migrations

# Revert migration (drop tables)
php yii migrate/down --migrationPath=@app/migrations
```

### Insert Sample Data

```sql
INSERT INTO news (title, slug, content, author)
VALUES ('Judul Berita Test', 'judul-berita-test', 'Isi konten berita.', 'Admin');
```

---

## Architecture

The application follows a **Repository → Service → Controller** pattern with loose coupling via dependency injection.

```
Client Request
    │
    ▼
ApiNewsController (controllers/ApiNewsController.php)
    │  ├── RateLimiterFilter (IP-based, cache-backed)
    │  └── JSON response formatting
    ▼
NewsService (services/NewsService.php)
    │  └── Business logic / input validation
    ▼
NewsRepositoryInterface ◄── NewsRepository (repositories/NewsRepository.php)
    │                           └── yii\db\Query (Query Builder)
    ▼
PostgreSQL (news table)
```

### Design Principles

| Principle | Implementation |
|-----------|---------------|
| **Loose Coupling** | Controller depends on `NewsService`, Service depends on `NewsRepositoryInterface` (not concrete class) |
| **Dependency Injection** | All dependencies injected via Yii2 DI container (`config/web.php`) |
| **No Hardcoding** | All config values from `.env`, messages from `ApiMessages` constants, table names from `params.php` |
| **Data-Driven** | Response messages, rate limits, table names — all externally configurable |
| **Query Builder** | Uses `yii\db\Query` (not ActiveRecord) for data access — explicit SQL control |
| **Interface Segregation** | Repository interface enables easy swapping and mock testing |

### DI Container Bindings (config/web.php)

```php
'container' => [
    'definitions' => [
        'app\repositories\NewsRepositoryInterface' => 'app\repositories\NewsRepository',
    ],
],
```

---

## API Endpoint

### `GET /api/news/view?slug={slug}`

Retrieve a single news article by its URL slug.

#### Query Parameters

| Parameter | Type   | Required | Description                       |
|-----------|--------|----------|-----------------------------------|
| `slug`    | string | Yes      | URL-friendly article identifier   |

#### Response Format

All responses are JSON with `Content-Type: application/json`.

##### ✅ Success (200 OK)

```json
{
    "success": true,
    "data": {
        "id": 1,
        "title": "Judul Berita Test",
        "slug": "judul-berita-test",
        "content": "Isi konten berita.",
        "author": "Admin",
        "created_at": "2026-03-10 00:00:00"
    }
}
```

##### ❌ Not Found (404)

```json
{
    "success": false,
    "message": "News article not found."
}
```

##### ❌ Missing Parameter (422)

```json
{
    "success": false,
    "message": "The \"slug\" query parameter is required."
}
```

##### ❌ Empty Parameter (422)

```json
{
    "success": false,
    "message": "The \"slug\" query parameter must be a non-empty string."
}
```

##### ❌ Rate Limited (429)

```json
{
    "success": false,
    "message": "Too many requests. Please try again later."
}
```

---

## Rate Limiting

The API uses an **IP-based rate limiter** implemented as a custom `ActionFilter`. No authentication required.

### How It Works

1. Tracks requests per client IP using Yii2 cache component
2. Each IP gets `maxRequests` allowed within `perSeconds` time window
3. When limit is exceeded, returns HTTP 429 with retry information

### Configuration

Set via `.env` (loaded into `config/params.php`):

```dotenv
RATE_LIMIT_REQUESTS=100   # Max requests per window
RATE_LIMIT_PERIOD=600     # Window duration in seconds
```

### Response Headers

Every API response includes rate limit information:

| Header                   | Description                              |
|--------------------------|------------------------------------------|
| `X-Rate-Limit-Limit`    | Maximum requests allowed per window      |
| `X-Rate-Limit-Remaining`| Remaining requests in current window     |
| `X-Rate-Limit-Reset`    | Unix timestamp when window resets        |

---

## Project Structure

```
news-detail/
├── config/
│   ├── constants/
│   │   └── ApiMessages.php          # Centralized response messages
│   ├── console.php                  # Console app config
│   ├── db.php                       # Database config (from .env)
│   ├── params.php                   # App parameters (rate limit, table names)
│   └── web.php                      # Web app config, DI bindings, URL rules
├── controllers/
│   ├── ApiNewsController.php        # REST API controller
│   └── SiteController.php           # Error handler fallback
├── filters/
│   └── RateLimiterFilter.php        # IP-based rate limiter
├── migrations/
│   └── m260310_000000_create_news_table.php
├── repositories/
│   ├── NewsRepository.php           # Query Builder implementation
│   └── NewsRepositoryInterface.php  # Repository contract (interface)
├── services/
│   └── NewsService.php              # Business logic layer
├── tests/
│   ├── _support/
│   │   └── TestDatabaseHelper.php   # In-memory SQLite test DB manager
│   ├── unit/
│   │   ├── controllers/
│   │   │   └── NewsControllerTest.php
│   │   ├── filters/
│   │   │   └── RateLimiterFilterTest.php
│   │   ├── repositories/
│   │   │   └── NewsRepositoryTest.php
│   │   └── services/
│   │       └── NewsServiceTest.php
│   └── codeception.yml
├── web/
│   ├── .htaccess                    # Apache rewrite rules
│   └── index.php                    # Web entry point
├── .env                             # Environment config (not committed)
├── .env.example                     # Environment template
├── .gitignore
├── composer.json
├── README.md
└── yii                              # Console entry point
```

---

## Unit Testing

### Test Database Strategy (In-Memory SQLite)

Unit tests use **SQLite `:memory:`** — the PHP equivalent of H2 database in Java. This provides a lightweight, disposable in-memory database for testing only.

#### Test Database Lifecycle

```
setUp()    → Check if schema exists in memory DB
           → If NOT exists → run migration (create tables)
           → If exists → skip migration (reuse schema)
           → Insert test fixtures

tearDown() → Truncate all test data
           → On final test / suite end → DROP all tables (clean up)
```

### Test Suites

#### NewsRepositoryTest (3 tests)

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | `findBySlug` with valid existing slug | Returns array with correct news data |
| 2 | `findBySlug` with non-existent slug | Returns `null` |
| 3 | `findBySlug` with empty string | Returns `null` |

#### NewsServiceTest (4 tests)

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | `getNewsBySlug` with valid slug → repo returns data | Returns news array |
| 2 | `getNewsBySlug` with valid slug → repo returns null | Returns `null` |
| 3 | `getNewsBySlug` with empty slug | Returns `null` (short-circuits) |
| 4 | `getNewsBySlug` with whitespace-only slug | Returns `null` |

#### RateLimiterFilterTest (4 tests)

| # | Test Case | Expected |
|---|-----------|----------|
| 1 | First request within limit | Passes through, sets rate limit headers |
| 2 | Request at exactly the limit | Passes through (boundary) |
| 3 | Request exceeding limit | Throws `TooManyRequestsHttpException` (429) |
| 4 | Requests after window reset | Counter resets, passes through |

#### NewsControllerTest (7 tests)

| # | Test Case | HTTP Status | Response Body |
|---|-----------|-------------|---------------|
| 1 | `GET /api/news/view?slug=valid-slug` (exists) | `200 OK` | `{success: true, data: {…}}` |
| 2 | `GET /api/news/view?slug=non-existent` | `404 Not Found` | `{success: false, message: "…"}` |
| 3 | `GET /api/news/view` (missing slug param) | `422 Unprocessable` | `{success: false, message: "…"}` |
| 4 | `GET /api/news/view?slug=` (empty slug) | `422 Unprocessable` | `{success: false, message: "…"}` |
| 5 | `POST /api/news/view?slug=valid` (wrong method) | `405 Method Not Allowed` | Error response |
| 6 | Rapid requests exceeding rate limit | `429 Too Many Requests` | `{success: false, message: "…"}` |
| 7 | Response contains correct `Content-Type` | `200` | Valid JSON |

### Running Tests

```bash
# Run all unit tests
./vendor/bin/codecept run unit

# Run with coverage report
./vendor/bin/codecept run unit --coverage

# Run specific test suite
./vendor/bin/codecept run unit tests/unit/repositories/NewsRepositoryTest.php
./vendor/bin/codecept run unit tests/unit/services/NewsServiceTest.php
./vendor/bin/codecept run unit tests/unit/filters/RateLimiterFilterTest.php
./vendor/bin/codecept run unit tests/unit/controllers/NewsControllerTest.php
```

---

## Verification Plan

### Step 1: Run Unit Tests (No PostgreSQL needed)

```bash
./vendor/bin/codecept run unit
```

### Step 2: Setup PostgreSQL

```bash
# Create database
createdb -U postgres news_db
```

### Step 3: Configure Environment

```bash
cp .env.example .env
# Edit .env with your credentials
# Default: user=postgres, password=qwertyuiop
```

### Step 4: Run Migration

```bash
php yii migrate --migrationPath=@app/migrations
```

### Step 5: Insert Test Data

```sql
INSERT INTO news (title, slug, content, author)
VALUES ('Judul Berita Test', 'judul-berita-test', 'Isi konten berita.', 'Admin');
```

### Step 6: Start Dev Server

```bash
php yii serve --port=8080
```

### Step 7: Test API Endpoints

```bash
# Success (200)
curl http://localhost:8080/api/news/view?slug=judul-berita-test

# Not Found (404)
curl http://localhost:8080/api/news/view?slug=not-found

# Missing param (422)
curl http://localhost:8080/api/news/view
```

> **Note:** Steps 2–7 require PostgreSQL installed and running locally. Step 1 (unit tests) can run independently using in-memory SQLite.

---

## License

MIT
