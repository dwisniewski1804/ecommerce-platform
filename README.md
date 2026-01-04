# GOG Shopping API

A REST API for Product Catalog and Shopping Cart management built with Symfony 7.4 and PHP 8.2.

## Features

- **Product Catalog CRUD**: Create, read, update, and delete products with pagination
- **Shopping Cart**: Manage shopping carts with strict business rules:
  - Maximum 3 distinct products per cart
  - Quantity must be between 1 and 10
  - Automatic total price calculation
- **Hexagonal Architecture**: Clean separation of concerns with domain, application, infrastructure, and presentation layers
- **CQRS**: Command Query Responsibility Segregation for clear separation of read and write operations
- **Value Objects**: Type-safe domain modeling with immutable value objects (e.g., `Money`)
- **Type Safety**: Strict types enabled throughout the codebase

## Tech Stack

- **Framework**: Symfony 7.4 (Minimal API)
- **Language**: PHP 8.2+ (strict types enabled)
- **Architecture**: Hexagonal Architecture (Ports & Adapters) with CQRS
- **Database**: SQLite with Doctrine ORM (as infrastructure adapter)
- **Testing**: PHPUnit 11, Behat (BDD)
- **Code Quality**: PHPMD (PHP Mess Detector)
- **Containerization**: Docker & Docker Compose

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

#### List Products (Paginated)
```bash
GET /api/v1/products?page=1
```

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
    "pageSize": 3,
    "totalItems": 10,
    "totalPages": 4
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

### Pagination
- Products are ordered by `createdAt DESC` (newest first)
- Page size is fixed at **3 items per page**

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
│   └── Behat/              # BDD tests (Behat)
│       └── features/       # Gherkin feature files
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

