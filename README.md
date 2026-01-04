# GOG Shopping API

A REST API for Product Catalog and Shopping Cart management built with Symfony 7.4 and PHP 8.2.

## Features

- **Product Catalog CRUD**: Create, read, update, and delete products with pagination and filtering
- **Product Filtering**: Search products by title and filter by price range (min/max)
- **Shopping Cart**: Manage shopping carts with strict business rules:
  - Maximum 3 distinct products per cart
  - Quantity must be between 1 and 10
  - Automatic total price calculation
  - **Cart Validation**: Automatically removes non-existent products from cart
- **React Frontend**: Modern single-page application with:
  - Infinite scroll for product browsing
  - Real-time cart updates via event-driven architecture
  - Product filtering UI
- **PostgreSQL Database**: Production-ready database with:
  - **Read/Write Separation**: Master-replica replication for scalability
  - **Redis Caching**: Cart reads cached for improved performance
- **Hexagonal Architecture**: Clean separation of concerns with domain, application, infrastructure, and presentation layers
- **CQRS**: Command Query Responsibility Segregation for clear separation of read and write operations
- **Comprehensive Testing**: Unit, integration, functional, BDD (Behat), UI (Playwright), and performance tests

## Tech Stack

- **Framework**: Symfony 7.4 (Minimal API)
- **Language**: PHP 8.2+ (strict types enabled)
- **Architecture**: Hexagonal Architecture (Ports & Adapters) with CQRS
- **Database**: PostgreSQL 16 with Doctrine ORM
  - Master-replica replication for read/write separation
  - Redis for cart caching
- **Testing**: PHPUnit 11, Behat (BDD), Playwright (UI tests), Performance tests
- **Code Quality**: PHPMD (PHP Mess Detector)
- **Containerization**: Docker & Docker Compose
- **Frontend**: React.js with Webpack, React Router for client-side routing

## Prerequisites

- Docker and Docker Compose
- Make (optional, for convenience commands)
- Node.js 20+ (for frontend development, or use Docker)

## Installation & Quick Start

### Full Installation (Recommended)

The `make up` command handles everything automatically:
```bash
make up
```

This will:
1. Start all Docker services (PHP, Nginx, PostgreSQL master/replica, Redis, Frontend)
2. Install PHP dependencies (`composer install`)
3. Run database migrations
4. Install and build frontend dependencies

### Manual Installation

If you prefer to install manually:

1. **Start Docker services**:
   ```bash
   docker-compose up -d
   ```

2. **Install PHP dependencies**:
   ```bash
   docker-compose exec php composer install
   ```

3. **Run database migrations**:
   ```bash
   docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
   ```

4. **Install and build frontend**:
   ```bash
   docker-compose run --rm node npm install
   docker-compose run --rm node npm run build
   ```

### Configuration

**To use different ports**, set environment variables:
```bash
APP_PORT=3000 FRONTEND_PORT=3001 docker-compose up -d
```

Or add them to your `.env` file:
```
APP_PORT=3000
FRONTEND_PORT=3001
```

**Default ports:**
- Backend API: `8080`
- Frontend: `3000`
- PostgreSQL Master: `5432`
- PostgreSQL Replica: `5433`
- Redis: `6379`

### Access the Application

After installation, access the application at:

- **Frontend**: `http://localhost:${FRONTEND_PORT:-3000}` (configurable via `FRONTEND_PORT`)
- **Backend API**: `http://localhost:${APP_PORT:-8080}` (configurable via `APP_PORT`)
- **API v1 Base URL**: `http://localhost:${APP_PORT:-8080}/api/v1`
- **Interactive API Documentation (Swagger UI)**: `http://localhost:${APP_PORT:-8080}/api-docs`
- **OpenAPI Specification**: 
  - YAML: `http://localhost:${APP_PORT:-8080}/api-docs/openapi.yaml`
  - JSON: `http://localhost:${APP_PORT:-8080}/api-docs/openapi.json`

**Note**: The frontend runs as a separate service and automatically proxies API requests to the backend.

### Verify Installation

**Run tests** to verify everything is working:
   ```bash
   make test
   ```
   Or manually:
   ```bash
   docker-compose exec php composer test
   ```

## API Documentation

Complete API documentation is available via:

- **Interactive Documentation (Swagger UI)**: [http://localhost:8080/api-docs](http://localhost:8080/api-docs)
- **OpenAPI Specification**:
  - YAML: [http://localhost:8080/api-docs/openapi.yaml](http://localhost:8080/api-docs/openapi.yaml)
  - JSON: [http://localhost:8080/api-docs/openapi.json](http://localhost:8080/api-docs/openapi.json)

The API uses URL-based versioning (`/api/v1/`) and includes:
- Product CRUD operations with pagination and filtering
- Shopping cart management with business rules
- Maximum 100 items per request limit
- Proper error handling with HTTP status codes

## Documentation

Detailed documentation is available in the `docs/` directory:

- **[Read/Write Database Separation](docs/read-write-separation.md)**: Overview of read/write separation concepts
- **[PostgreSQL Replication Setup](docs/postgresql-replication-setup.md)**: Detailed setup and configuration guide for PostgreSQL master-replica replication

## Key Features & Recent Changes

### Database & Performance
- ✅ **PostgreSQL Migration**: Migrated from SQLite to PostgreSQL 16 for production readiness
- ✅ **Read/Write Separation**: Master-replica replication configured for scalability
- ✅ **Redis Caching**: Cart reads cached in Redis (1 hour TTL) for improved performance
- ✅ **Test Database Isolation**: Separate `app_test` database for complete test isolation

### API Improvements
- ✅ **Request Limits**: Maximum 100 items per request to prevent DoS
- ✅ **Error Handling**: Proper HTTP status codes (409 for duplicates, 422 for validation)
- ✅ **Cart Validation**: Automatically removes non-existent products from cart
- ✅ **PostgreSQL Compatibility**: Fixed GROUP BY queries for PostgreSQL strict mode

### Testing & Quality
- ✅ **Performance Tests**: Automated performance testing with thresholds
- ✅ **Large Scale Fixtures**: Support for loading 10,000+ products for stress testing
- ✅ **Comprehensive Test Suite**: Unit, Integration, Functional, Performance, UI (Playwright), and BDD (Behat) tests

### Frontend
- ✅ **Error Handling**: Graceful handling of invalid cart IDs
- ✅ **Infinite Scroll**: Automatic product loading as user scrolls
- ✅ **Real-time Updates**: Event-driven cart updates

## Testing

### Run All Tests
```bash
make test
```

### Test Types
- **Unit Tests**: Domain rules and business logic
- **Integration Tests**: API endpoint testing
- **Functional Tests**: Full request/response cycle
- **Performance Tests**: API response time verification
- **UI Tests (Playwright)**: End-to-end frontend testing
- **BDD Tests (Behat)**: Behavior-driven development tests

See [Testing Documentation](docs/testing.md) for detailed information (if available).

## Development

### Database Migrations
```bash
make migrate
```

### Load Fixtures
```bash
# Development fixtures (10 products)
make fixtures

# Large scale fixtures (10,000 products)
make fixtures-large
```

### Frontend Development
```bash
# Build frontend
make frontend-build

# Development mode (port 3000)
make frontend-dev
```

### Code Quality
```bash
# Run PHPMD
make lint

# Run Behat BDD tests
make behat

# Run UI tests
make ui-tests
```

### Performance Testing
```bash
make test-performance
```

## Project Structure

```
.
├── src/
│   ├── Product/                    # Product Module (Hexagonal Architecture)
│   │   ├── Domain/                # Product domain entities and business logic
│   │   ├── Application/           # Product use cases (Commands/Queries)
│   │   ├── Infrastructure/         # Product persistence adapters (Doctrine)
│   │   └── Presentation/           # Product API controllers
│   ├── Cart/                      # Cart Module (Hexagonal Architecture)
│   │   ├── Domain/                 # Cart domain entities and business logic
│   │   ├── Application/           # Cart use cases (Commands/Queries)
│   │   ├── Infrastructure/        # Cart persistence adapters (Doctrine, Redis cache)
│   │   └── Presentation/          # Cart API controllers
│   ├── Shared/                     # Shared Module
│   │   ├── Domain/                 # Shared value objects (Money)
│   │   ├── Application/           # Shared interfaces (CommandBus, QueryBus)
│   │   ├── Infrastructure/        # Shared implementations (SimpleCommandBus, SimpleQueryBus)
│   │   └── Presentation/          # Shared controllers (Documentation)
│   ├── Command/                    # Symfony console commands
│   │   └── LoadLargeFixturesCommand.php
│   └── DataFixtures/               # Database fixtures
│       ├── AppFixtures.php         # Development fixtures (10 products)
│       └── LargeGameFixtures.php   # Large scale fixtures (10,000 products)
├── tests/
│   ├── Unit/                       # Unit tests for domain rules
│   │   └── Domain/
│   ├── Functional/                 # Functional tests for API endpoints
│   ├── Integration/               # Integration tests
│   ├── Performance/                # Performance tests for API endpoints
│   └── Behat/                      # BDD tests (Behat)
│       ├── CartContext.php
│       ├── ProductContext.php
│       └── FeatureContext.php
├── ui-tests/                       # Playwright UI tests (Python)
│   ├── tests/                      # Test files
│   ├── conftest.py                 # Pytest configuration
│   └── requirements.txt            # Python dependencies
├── frontend/                       # React frontend application
│   ├── src/
│   │   ├── components/             # React components (Shop, Cart, Admin)
│   │   ├── services/               # API client
│   │   └── utils/                  # Utilities (event system)
│   ├── public/                     # Static assets
│   └── webpack.config.js           # Webpack configuration
├── config/                         # Symfony configuration
│   ├── packages/                   # Package configurations
│   │   ├── doctrine.yaml           # Doctrine ORM configuration
│   │   ├── cache.yaml              # Cache configuration (Redis)
│   │   └── test/                   # Test environment configuration
│   └── routes.yaml                 # Route definitions
├── migrations/                     # Database migrations
├── docker/                         # Docker configuration files
│   ├── nginx/                      # Nginx configuration
│   └── postgresql/                 # PostgreSQL replication scripts
├── docs/                           # Documentation
│   ├── read-write-separation.md
│   └── postgresql-replication-setup.md
├── data/                           # Data files
│   └── games_10k.csv               # Large scale fixtures CSV
├── features/                       # Behat feature files (Gherkin)
│   ├── products.feature
│   └── carts.feature
├── docker-compose.yml              # Docker services configuration
├── Dockerfile                      # PHP application Docker image
├── Makefile                        # Convenience commands
├── phpmd.xml                      # PHPMD configuration
├── phpunit.xml.dist               # PHPUnit configuration
├── openapi.yaml                    # OpenAPI specification
└── load_games.php                  # Bulk fixture loading script
```

## Architecture

The application follows **Hexagonal Architecture (Ports & Adapters)** with **CQRS**:

- **Domain Layer**: Pure business logic (no framework dependencies)
- **Application Layer**: Use cases as Commands (write) and Queries (read)
- **Infrastructure Layer**: External adapters (Doctrine ORM, HTTP)
- **Presentation Layer**: HTTP controllers and API responses

See [Architecture Documentation](docs/architecture.md) for detailed information (if available).

## Environment Variables

- `APP_PORT`: Backend API port (default: 8080)
- `FRONTEND_PORT`: Frontend service port (default: 3000)
- `DATABASE_URL`: PostgreSQL master connection (write)
- `DATABASE_READ_URL`: PostgreSQL replica connection (read)
- `REDIS_URL`: Redis connection URL
- `POSTGRES_USER`: PostgreSQL username (default: app)
- `POSTGRES_PASSWORD`: PostgreSQL password (default: !ChangeMe!)
- `POSTGRES_DB`: PostgreSQL database name (default: app)

## Stopping the Application

```bash
make down
```

Or:
```bash
docker-compose down
```

## License

MIT
