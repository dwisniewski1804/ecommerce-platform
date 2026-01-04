.PHONY: help up down test migrate lint clean

help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Available targets:'
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  %-15s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

up: ## Start the application
	docker-compose up -d
	@echo "Waiting for services to be ready..."
	@sleep 5
	docker-compose exec php composer install
	docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
	@echo "Building frontend..."
	docker-compose run --rm node npm install
	docker-compose run --rm node npm run build
	@echo "Application is ready at http://localhost:8080"

down: ## Stop the application
	docker-compose down

test: ## Run PHPUnit tests
	docker-compose exec php composer test

test-performance: ## Run performance tests
	docker-compose exec php vendor/bin/phpunit tests/Performance

behat: ## Run Behat BDD tests
	docker-compose exec php composer behat

migrate: ## Run database migrations
	docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction

fixtures: ## Load development fixtures
	docker-compose exec php bin/console doctrine:fixtures:load --no-interaction --append

fixtures-large: ## Load 10,000 games from CSV for performance testing
	docker-compose exec php bin/console app:fixtures:load-large --no-interaction --force

lint: ## Run PHP Mess Detector
	docker-compose exec php composer phpmd

frontend-build: ## Build React frontend
	docker-compose run --rm node sh -c "cd /app && npm install && npm run build"

frontend-dev: ## Start frontend dev server on separate port
	docker-compose up -d frontend

frontend-stop: ## Stop frontend dev server
	docker-compose stop frontend

frontend-install: ## Install frontend dependencies
	docker-compose run --rm node npm install

clean: ## Clean up containers and volumes
	docker-compose down -v
	rm -rf var/cache/* var/log/*
	rm -rf frontend/node_modules public/build

ui-tests: ## Run UI tests with Playwright
	cd ui-tests && pip install -q -r requirements.txt && playwright install chromium && pytest -v

ui-tests-install: ## Install UI test dependencies
	cd ui-tests && pip install -r requirements.txt && playwright install chromium

