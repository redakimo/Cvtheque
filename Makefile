.PHONY: help install start stop restart build fresh migrate seed test lint fix shell logs

DOCKER_COMPOSE = docker compose
PHP = $(DOCKER_COMPOSE) exec app php
ARTISAN = $(PHP) artisan
COMPOSER = $(DOCKER_COMPOSE) exec app composer
NPM = $(DOCKER_COMPOSE) exec app npm

## ─── Help ─────────────────────────────────────────────────────────
help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-25s\033[0m %s\n", $$1, $$2}'

## ─── Installation ─────────────────────────────────────────────────
install: ## Full installation (first run)
	@chmod +x install.sh && ./install.sh

## ─── Docker ───────────────────────────────────────────────────────
start: ## Start all containers
	$(DOCKER_COMPOSE) up -d

stop: ## Stop all containers
	$(DOCKER_COMPOSE) down

restart: ## Restart all containers
	$(DOCKER_COMPOSE) restart

build: ## Build/rebuild containers
	$(DOCKER_COMPOSE) build --no-cache

ps: ## Show running containers
	$(DOCKER_COMPOSE) ps

logs: ## Follow container logs
	$(DOCKER_COMPOSE) logs -f

logs-app: ## Follow app container logs
	$(DOCKER_COMPOSE) logs -f app

## ─── Application ──────────────────────────────────────────────────
migrate: ## Run database migrations
	$(ARTISAN) migrate --force

migrate-fresh: ## Drop all tables and re-run migrations
	$(ARTISAN) migrate:fresh --seed

seed: ## Run database seeders
	$(ARTISAN) db:seed

fresh: ## Fresh install (migrate + seed)
	$(ARTISAN) migrate:fresh --seed

## ─── Cache ────────────────────────────────────────────────────────
cache-clear: ## Clear all caches
	$(ARTISAN) optimize:clear

cache-warm: ## Warm up caches
	$(ARTISAN) optimize

## ─── Elasticsearch ────────────────────────────────────────────────
es-index: ## Create Elasticsearch indices
	$(ARTISAN) elasticsearch:create-indices

es-reindex: ## Reindex all data to Elasticsearch
	$(ARTISAN) elasticsearch:reindex

## ─── Assets ───────────────────────────────────────────────────────
npm-install: ## Install NPM dependencies
	$(NPM) install

npm-build: ## Build frontend assets
	$(NPM) run build

npm-dev: ## Start Vite dev server
	$(NPM) run dev

## ─── Code Quality ─────────────────────────────────────────────────
test: ## Run tests
	$(PHP) vendor/bin/pest --parallel

test-coverage: ## Run tests with coverage
	$(PHP) vendor/bin/pest --coverage --min=80

lint: ## Lint PHP code
	$(PHP) vendor/bin/pint --test

fix: ## Fix PHP code style
	$(PHP) vendor/bin/pint

analyse: ## Static analysis (PHPStan)
	$(PHP) vendor/bin/phpstan analyse

## ─── Development ──────────────────────────────────────────────────
shell: ## Open a shell in the app container
	$(DOCKER_COMPOSE) exec app sh

tinker: ## Open Laravel Tinker
	$(ARTISAN) tinker

ide-helper: ## Generate IDE helper files
	$(ARTISAN) ide-helper:generate
	$(ARTISAN) ide-helper:models --write-mixin
	$(ARTISAN) ide-helper:meta

## ─── MinIO ────────────────────────────────────────────────────────
minio-setup: ## Configure MinIO bucket and policies
	$(DOCKER_COMPOSE) exec app php artisan minio:setup

## ─── Queue ────────────────────────────────────────────────────────
queue-work: ## Start queue worker
	$(ARTISAN) queue:work --sleep=3 --tries=3

queue-clear: ## Clear failed jobs
	$(ARTISAN) queue:clear

## ─── Production ───────────────────────────────────────────────────
deploy: ## Deploy to production
	$(COMPOSER) install --no-dev --optimize-autoloader
	$(ARTISAN) config:cache
	$(ARTISAN) route:cache
	$(ARTISAN) view:cache
	$(ARTISAN) migrate --force
