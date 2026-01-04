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
	@echo "Application is ready at http://localhost:8080"

down: ## Stop the application
	docker-compose down

test: ## Run PHPUnit tests
	docker-compose exec php composer test

behat: ## Run Behat BDD tests
	docker-compose exec php composer behat

migrate: ## Run database migrations
	docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction

lint: ## Run PHP Mess Detector
	docker-compose exec php composer phpmd

clean: ## Clean up containers and volumes
	docker-compose down -v
	rm -rf var/cache/* var/log/*

