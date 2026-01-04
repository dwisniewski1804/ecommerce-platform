# GOG Shopping API

A REST API for Product Catalog and Shopping Cart management built with Symfony 7.4 and PHP 8.2.

## Features

- **Product Catalog CRUD**: Create, read, update, and delete products with pagination and filtering
- **Product Filtering**: Search products by title and filter by price range (min/max)
- **Shopping Cart**: Manage shopping carts with strict business rules:
  - Maximum 3 distinct products per cart
  - Quantity must be between 1 and 10
  - Automatic total price calculation
- **React Frontend**: Modern single-page application with:
  - Infinite scroll for product browsing
  - Real-time cart updates via event-driven architecture
  - Product filtering UI

- **Hexagonal Architecture**: Clean separation of concerns with domain, application, infrastructure, and presentation layers
- **CQRS**: Command Query Responsibility Segregation for clear separation of read and write operations
- **Value Objects**: Type-safe domain modeling with immutable value objects (e.g., `Money`)
- **Type Safety**: Strict types enabled throughout the codebase
- **Comprehensive Testing**: Unit, integration, functional, BDD (Behat), UI (Playwright), and performance tests

## Tech Stack

- **Framework**: Symfony 7.4 (Minimal API)
- **Language**: PHP 8.2+ (strict types enabled)
- **Architecture**: Hexagonal Architecture (Ports & Adapters) with CQRS
- **Database**: SQLite with Doctrine ORM (as infrastructure adapter)
- **Testing**: PHPUnit 11, Behat (BDD), Playwright (UI tests), Performance tests
- **Code Quality**: PHPMD (PHP Mess Detector)
- **Containerization**: Docker & Docker Compose
- **Frontend**: React.js with Webpack, React Router for client-side routing

## Prerequisites

- Docker and Docker Compose
- Make (optional, for convenience commands)
- Node.js 20+ (for frontend development, or use Docker)

## Quick Start

1. **Start the application**:
   ```bash
   make up
   ```
   Or manually:
   ```bash
   docker-compose up -d
   docker-compose exec php composer install
   docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
   ```

   **To use a different port**, set the `APP_PORT` environment variable:
   ```bash
   APP_PORT=3000 docker-compose up -d
   ```
   Or add it to your `.env` file:
   ```
   APP_PORT=3000
   ```

2. **Access the application**:
   - **Frontend (separate service)**: `http://localhost:${FRONTEND_PORT:-3000}` (configurable via `FRONTEND_PORT`)
   - **Backend API**: `http://localhost:${APP_PORT:-8080}` (configurable via `APP_PORT`)
   - **API v1 Base URL**: `http://localhost:${APP_PORT:-8080}/api/v1`
   - **Interactive API Documentation (Swagger UI)**: `http://localhost:${APP_PORT:-8080}/api-docs`
   - **OpenAPI Specification (YAML)**: `http://localhost:${APP_PORT:-8080}/api-docs/openapi.yaml`
   
   **Note**: The frontend runs as a separate service on port 3000 and automatically proxies API requests to the backend. This allows independent scaling in Kubernetes.
   - **OpenAPI Specification (JSON)**: `http://localhost:${APP_PORT:-8080}/api-docs/openapi.json`

3. **Run tests**:
   ```bash
   make test
   ```
   Or manually:
   ```bash
   docker-compose exec php composer test
   ```

## API Documentation

### API Versioning

The API uses URL-based versioning. All endpoints are prefixed with `/api/v1/`:

- **Current Version**: v1
- **Base URL**: `http://localhost:8080/api/v1`

Example: `GET /api/v1/products`

Future versions (e.g., v2) will be available at `/api/v2/` to maintain backward compatibility.

### Products

#### List Products (Paginated with Filters)
```bash
GET /api/v1/products?page=1&limit=20&title=Witcher&minPrice=2000&maxPrice=5000
```

**Query Parameters:**
- `page` (optional): Page number (default: 1)
- `limit` (optional): Items per page (default: 20)
- `title` (optional): Search products by title (partial match, case-insensitive)
- `minPrice` (optional): Minimum price in cents
- `maxPrice` (optional): Maximum price in cents

**Response:**
```json
{
  "items": [
    {
      "id": "uuid",
      "title": "Product Name",
      "price": 1000,
      "createdAt": "2024-01-01T00:00:00+00:00",
      "updatedAt": "2024-01-01T00:00:00+00:00"
    }
  ],
  "pagination": {
    "page": 1,
    "pageSize": 20,
    "totalItems": 10,
    "totalPages": 1,
    "hasMore": false
  }
}
```

#### Create Product
```bash
POST /api/v1/products
Content-Type: application/json

{
  "title": "Product Name",
  "price": 1000
}
```

**Response:** `201 Created`
```json
{
  "id": "uuid",
  "title": "Product Name",
  "price": 1000,
  "createdAt": "2024-01-01T00:00:00+00:00",
  "updatedAt": null
}
```

#### Update Product
```bash
PATCH /api/v1/products/{id}
Content-Type: application/json

{
  "title": "Updated Name",
  "price": 1500
}
```

**Response:** `200 OK`

#### Delete Product
```bash
DELETE /api/v1/products/{id}
```

**Response:** `204 No Content`

### Shopping Cart

#### Create Cart
```bash
POST /api/v1/carts
```

**Response:** `201 Created`
```json
{
  "cartId": "uuid"
}
```

#### Get Cart
```bash
GET /api/v1/carts/{cartId}
```

**Response:** `200 OK`
```json
{
  "cartId": "uuid",
  "items": [
    {
      "productId": "uuid",
      "title": "Product Name",
      "unitPrice": 1000,
      "qty": 2,
      "lineTotal": 2000
    }
  ],
  "totalPrice": 2000
}
```

#### Add Item to Cart
```bash
POST /api/v1/carts/{cartId}/items
Content-Type: application/json

{
  "productId": "uuid",
  "qty": 2
}
```

**Response:** `204 No Content`

**Note:** If the product already exists in the cart, the quantity will be **overwritten** (not incremented). This ensures idempotent behavior.

#### Remove Item from Cart
```bash
DELETE /api/v1/carts/{cartId}/items/{productId}
```

**Response:** `204 No Content`

## Error Responses

All errors follow this format:

```json
{
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable error message"
  }
}
```

### Status Codes

- `400 Bad Request`: General error
- `404 Not Found`: Resource not found
- `409 Conflict`: Duplicate title (products)
- `422 Unprocessable Entity`: Validation error

## Design Decisions

### Architecture

#### Hexagonal Architecture (Ports & Adapters)
- **Domain Layer**: Pure business logic with no framework dependencies
  - Entities: `Product`, `Cart`, `CartItem`
  - Value Objects: `Money` (immutable money representation)
- **Application Layer**: Use cases organized as Commands and Queries (CQRS)
  - Commands: Write operations (Create, Update, Delete)
  - Queries: Read operations (Get, List)
- **Infrastructure Layer**: External concerns (Doctrine ORM, HTTP)
  - Doctrine entities act as persistence adapters
  - Domain entities remain pure and framework-agnostic
- **Presentation Layer**: HTTP controllers and API responses

#### CQRS (Command Query Responsibility Segregation)
- **Commands**: Handle write operations (mutations)
  - `CreateProductCommand`, `UpdateProductCommand`, `DeleteProductCommand`
  - `CreateCartCommand`, `AddItemToCartCommand`, `RemoveItemFromCartCommand`
- **Queries**: Handle read operations
  - `GetProductQuery`, `GetPaginatedProductsQuery`
  - `GetCartQuery`
- **Buses**: Simple command and query buses route requests to appropriate handlers

#### Modular Structure
- **Product Module**: Independent module for product management
  - `src/Product/Domain/` - Product domain logic
  - `src/Product/Application/` - Product use cases (Commands/Queries)
  - `src/Product/Infrastructure/` - Product persistence adapters
  - `src/Product/Presentation/` - Product API controllers
- **Cart Module**: Independent module for cart management
  - `src/Cart/Domain/` - Cart domain logic
  - `src/Cart/Application/` - Cart use cases (Commands/Queries)
  - `src/Cart/Infrastructure/` - Cart persistence adapters
  - `src/Cart/Presentation/` - Cart API controllers
- **Shared Module**: Common infrastructure and domain objects
  - `src/Shared/Domain/` - Shared value objects (Money)
  - `src/Shared/Application/` - Shared interfaces (CommandBus, QueryBus)
  - `src/Shared/Infrastructure/` - Shared implementations (SimpleCommandBus, SimpleQueryBus)

### IDs
- **UUIDs** are used for all entities (products, carts) to ensure uniqueness and scalability

### Money Value Object
- **Immutable Value Object**: `Money` class represents money as integer cents
- **Type Safety**: Prevents invalid money operations and ensures consistency
- **Domain Logic**: Money arithmetic (add, multiply) and comparisons are encapsulated
- Example: `Money::fromCents(1000)` = `$10.00`
- All prices in the domain layer use `Money` objects, converted to/from cents at infrastructure boundaries

### Type Safety
- **Strict Types**: All PHP files use `declare(strict_types=1);`
- Ensures type safety throughout the application
- Prevents implicit type coercion issues

### Cart Persistence
- **Relational tables** (`carts` and `cart_items`) are used for proper normalization and querying
- Doctrine ORM acts as a persistence adapter in the infrastructure layer
- Domain entities (`Cart`, `CartItem`) remain pure and framework-agnostic

### Add Item Behavior
- **Overwrite quantity**: When adding an item that already exists in the cart, the quantity is overwritten (not incremented)
- This ensures idempotent behavior: calling the endpoint multiple times with the same parameters produces the same result

### Pagination & Filtering
- Products are ordered by `createdAt DESC` (newest first)
- Default page size is **20 items per page** (configurable via `limit` parameter)
- Supports filtering by:
  - **Title**: Partial text search (case-insensitive)
  - **Price Range**: Filter by minimum and/or maximum price (in cents)
- Filters can be combined for more precise searches

### API Versioning
- **URL-based versioning**: All endpoints are prefixed with `/api/v1/`
- **Backward compatibility**: Future versions (v2, v3, etc.) will be available at `/api/v2/`, `/api/v3/`, etc.
- **Version strategy**: Breaking changes will result in a new version, while non-breaking changes can be made within the same version

## Project Structure

```
.
├── src/
│   ├── Product/            # Product Module (Hexagonal Architecture)
│   │   ├── Domain/         # Product domain entities and business logic
│   │   │   └── Product.php
│   │   ├── Application/    # Product use cases (CQRS)
│   │   │   ├── Command/    # Write operations (Create, Update, Delete)
│   │   │   └── Query/      # Read operations (Get, List)
│   │   ├── Infrastructure/ # Product infrastructure adapters
│   │   │   └── Persistence/
│   │   │       ├── Doctrine/  # Doctrine entities (persistence adapters)
│   │   │       └── ProductRepository.php
│   │   └── Presentation/   # Product API controllers
│   │       └── ProductController.php
│   ├── Cart/               # Cart Module (Hexagonal Architecture)
│   │   ├── Domain/         # Cart domain entities and business logic
│   │   │   ├── Cart.php
│   │   │   └── CartItem.php
│   │   ├── Application/    # Cart use cases (CQRS)
│   │   │   ├── Command/    # Write operations (Create, AddItem, RemoveItem)
│   │   │   └── Query/      # Read operations (Get)
│   │   ├── Infrastructure/ # Cart infrastructure adapters
│   │   │   └── Persistence/
│   │   │       ├── Doctrine/  # Doctrine entities (persistence adapters)
│   │   │       └── CartRepository.php
│   │   └── Presentation/   # Cart API controllers
│   │       └── CartController.php
│   └── Shared/             # Shared Module
│       ├── Domain/         # Shared value objects
│       │   └── Money.php   # Money value object
│       ├── Application/    # Shared interfaces
│       │   ├── Command/    # CommandBus, Command interfaces
│       │   └── Query/      # QueryBus, Query interfaces
│       └── Infrastructure/ # Shared implementations
│           └── Application/
│               ├── SimpleCommandBus.php
│               └── SimpleQueryBus.php
├── tests/
│   ├── Unit/               # Unit tests for domain rules
│   │   └── Domain/
│   ├── Functional/         # Functional tests for API endpoints
│   ├── Integration/        # Integration tests
│   ├── Performance/        # Performance tests for API endpoints
│   └── Behat/              # BDD tests (Behat)
│       └── features/       # Gherkin feature files
├── ui-tests/               # Playwright UI tests (Python)
│   ├── tests/              # Test files
│   ├── conftest.py         # Pytest configuration
│   └── requirements.txt    # Python dependencies
├── frontend/               # React frontend application
│   ├── src/                # React source code
│   │   ├── components/     # React components
│   │   ├── services/       # API client
│   │   └── utils/          # Utilities (event system)
│   ├── public/             # Static assets
│   └── webpack.config.js   # Webpack configuration
├── migrations/             # Database migrations
├── docker-compose.yml      # Docker configuration
├── phpmd.xml              # PHPMD configuration
└── Makefile               # Convenience commands
```

## Testing

### Unit Tests
Test domain rules and business logic:
- Cannot add more than 3 distinct products
- Quantity must be 1-10
- Total price calculation

### Integration Tests
Test API endpoints:
- Create product + unique title check (409)
- List products pagination (page size = 3)
- Create cart
- Add 3 products OK, 4th returns 422
- Invalid quantity returns 422
- Get cart returns correct totals
- Delete item removes it

Run all tests:
```bash
make test
```

### Code Quality

#### PHP Mess Detector (PHPMD)
Run PHPMD to check for potential code issues:
```bash
make lint
```

Or manually:
```bash
docker-compose exec php composer phpmd
```

PHPMD is configured via `phpmd.xml` with rules appropriate for Symfony and Hexagonal Architecture patterns. The configuration excludes acceptable warnings for:
- Short variable names (common in Symfony: `$id`, `$em`, `$qb`)
- Static access for factory methods (e.g., `Uuid::v4()`, `Money::fromCents()`)

#### Strict Types
All PHP files use `declare(strict_types=1);` to ensure type safety throughout the application.

### BDD Tests (Behat)

Run Behavior-Driven Development tests using Behat:
```bash
make behat
```

Or manually:
```bash
docker-compose exec php composer behat
```

Behat tests are written in Gherkin syntax and test the API from a user perspective:
- **Product features**: Product creation, listing, updating, deletion
- **Cart features**: Cart management, adding items, business rules validation

Feature files are located in `features/` directory.

### UI Tests (Playwright)

End-to-end UI tests using Playwright in Python to verify frontend functionality:

```bash
make ui-tests
```

Or manually:
```bash
cd ui-tests && pytest
```

**Test Coverage:**
- Shop page loading and product display
- Infinite scroll functionality
- Cart operations (add/remove items)
- Navigation between pages
- Admin product management

**Install UI test dependencies:**
```bash
make ui-tests-install
```

UI tests are located in the `ui-tests/` directory and use Playwright to interact with the React frontend.

### Performance Tests

Performance tests verify API response times under various conditions:

```bash
make test-performance
```

Or manually:
```bash
docker-compose exec php vendor/bin/phpunit tests/Performance
```

**Performance Thresholds:**
- List products: < 200ms
- List with filters: < 300ms
- Get single product: < 50ms

**Test Coverage:**
- Basic list performance
- Pagination performance across multiple pages
- Filtering performance (title, price range, combined)
- Large dataset performance (1000+ products)
- Concurrent request handling

Performance tests are located in `tests/Performance/` and help ensure the API remains performant as the dataset grows.

## Development

### Frontend Development

The React frontend is located in the `frontend/` directory and uses Webpack for building.

**Build frontend (for production):**
```bash
make frontend-build
```

Or manually:
```bash
docker-compose run --rm node sh -c "cd /app && npm install && npm run build"
```

**Development mode (separate service on port 3000):**
```bash
make frontend-dev
```

Or manually:
```bash
docker-compose up -d frontend
```

The frontend will be available at `http://localhost:3000` (or the port specified by `FRONTEND_PORT` environment variable).

**To use a different port:**
```bash
FRONTEND_PORT=3001 docker-compose up -d frontend
```

The frontend service runs independently and can be scaled separately in Kubernetes. It automatically proxies API requests to the backend service.

Or manually:
```bash
docker-compose run --rm node npm run dev
```

**Install frontend dependencies:**
```bash
make frontend-install
```

Or manually:
```bash
docker-compose run --rm node npm install
```

The frontend is automatically built when you run `make up`. The built files are output to `public/build/` and served by Symfony.

**Frontend Features:**
- **Infinite Scroll**: Products load automatically as you scroll down (no pagination buttons)
- **Product Filtering**: Filter by title, minimum price, and maximum price
- **Real-time Cart Updates**: Cart badge and sidebar update automatically when items are added/removed via event-driven architecture
- **Client-side Routing**: React Router handles navigation between shop (`/`) and admin (`/admin`) pages
- **Responsive Design**: GOG.com-inspired dark theme with modern UI/UX

### Database Migrations

Run migrations:
```bash
make migrate
```

Or manually:
```bash
docker-compose exec php bin/console doctrine:migrations:migrate
```

### Development Fixtures

Load sample data for development:
```bash
make fixtures
```

Or manually:
```bash
docker-compose exec php bin/console doctrine:fixtures:load --no-interaction
```

This will populate the database with 10 sample products (GOG games) for testing and development purposes.

**Load 10,000 games for performance testing:**
```bash
make fixtures-large
```

Or manually:
```bash
docker-compose exec php bin/console app:fixtures:load-large --no-interaction
```

This loads 10,000 games from `data/games_10k.csv` with randomized prices across different price ranges to test API performance with large-scale datasets. The CSV file is generated automatically and contains unique game titles with prices in cents.

**Generate/Regenerate the CSV file:**
```bash
python3 -c "
import csv, random
# ... (see data/games_10k.csv generation script)
"
```

The fixture reads from the CSV file in batches of 100 to optimize memory usage during loading.

### Stopping the Application

```bash
make down
```

Or:
```bash
docker-compose down
```

## OpenAPI Specification

The complete API specification is available in `openapi.yaml` and can be accessed via:

- **Interactive Documentation (Swagger UI)**: [http://localhost:8080/api-docs](http://localhost:8080/api-docs)
  - Browse all endpoints
  - Test API calls directly from the browser
  - View request/response schemas

- **Raw OpenAPI Spec**:
  - YAML: [http://localhost:8080/api-docs/openapi.yaml](http://localhost:8080/api-docs/openapi.yaml)
  - JSON: [http://localhost:8080/api-docs/openapi.json](http://localhost:8080/api-docs/openapi.json)

The source file is located at `openapi.yaml` in the project root.

## License

MIT

