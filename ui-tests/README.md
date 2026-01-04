# UI Tests with Playwright

This directory contains end-to-end UI tests for the GOG Shopping application using Playwright and Python.

## Prerequisites

- Python 3.8 or higher
- Node.js (for Playwright browsers)

## Setup

1. **Install Python dependencies:**
   ```bash
   pip install -r requirements.txt
   ```

2. **Install Playwright browsers:**
   ```bash
   playwright install chromium
   ```

## Configuration

Tests use environment variables for configuration:

- `FRONTEND_URL`: Frontend application URL (default: `http://localhost:3000`)
- `BACKEND_URL`: Backend API URL (default: `http://localhost:8080`)

## Running Tests

### Run all tests:
```bash
pytest
```

### Run specific test file:
```bash
pytest tests/test_shop_page.py
```

### Run with verbose output:
```bash
pytest -v
```

### Run with custom URLs:
```bash
FRONTEND_URL=http://localhost:3000 BACKEND_URL=http://localhost:8080 pytest
```

### Run in headed mode (see browser):
```bash
# Edit conftest.py to change headless=False
pytest
```

## Test Structure

- `tests/test_shop_page.py` - Tests for shop page functionality
- `tests/test_cart_functionality.py` - Tests for cart operations
- `tests/test_navigation.py` - Tests for navigation between pages
- `tests/test_admin_page.py` - Tests for admin page

## Test Coverage

### Shop Page Tests
- Page loads correctly
- Products are displayed
- Product cards have all required elements
- Infinite scroll loads more products
- Loading indicators work

### Cart Functionality Tests
- Cart button visibility
- Cart sidebar opens/closes
- Empty cart message
- Add product to cart
- Cart updates automatically
- Cart badge shows item count
- Remove item from cart

### Navigation Tests
- Navigation to admin page
- Navigation back to store
- Logo navigation

### Admin Page Tests
- Admin page loads
- Product list displays
- Create product button exists

## CI/CD Integration

These tests can be integrated into CI/CD pipelines. Example GitHub Actions:

```yaml
- name: Install dependencies
  run: |
    pip install -r ui-tests/requirements.txt
    playwright install chromium

- name: Run UI tests
  run: |
    cd ui-tests
    pytest
  env:
    FRONTEND_URL: http://localhost:3000
    BACKEND_URL: http://localhost:8080
```

## Notes

- Tests run in headless mode by default
- Tests assume the application is already running
- Make sure to start the application before running tests:
  ```bash
  docker-compose up -d
  ```

