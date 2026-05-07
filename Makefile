DC = docker compose
PHP = $(DC) exec php

.DEFAULT_GOAL := help

##@ Docker
docker-up: ## Start all containers
	$(DC) up -d

docker-up-build: ## Build images and start all containers
	$(DC) up -d --build

docker-down: ## Stop and remove containers
	$(DC) down

down-v: ## Stop and remove containers with volumes
	$(DC) down -v

restart: ## Restart all containers
	$(DC) restart

ps: ## Show running containers
	$(DC) ps

logs: ## Follow logs (usage: make logs s=php)
	$(DC) logs -f $(s)

##@ Application
sh: ## Open shell in php container
	$(PHP) sh

composer-install: ## Install composer dependencies
	$(PHP) composer install

composer-update: ## Update composer dependencies
	$(PHP) composer update

##@ Symfony
cc: ## Clear cache
	$(PHP) php bin/console cache:clear

warmup: ## Warm up cache
	$(PHP) php bin/console cache:warmup

console: ## Run symfony console command (usage: make console c="debug:router")
	$(PHP) php bin/console $(c)

##@ Database
db-create: ## Create database
	$(PHP) php bin/console doctrine:database:create --if-not-exists

db-drop: ## Drop database
	$(PHP) php bin/console doctrine:database:drop --force --if-exists

db-migrate: ## Run migrations
	$(PHP) php bin/console doctrine:migrations:migrate --no-interaction

db-rollback: ## Rollback last migration
	$(PHP) php bin/console doctrine:migrations:migrate prev --no-interaction

db-diff: ## Generate migration from entity changes
	$(PHP) php bin/console doctrine:migrations:diff

db-status: ## Show migration status
	$(PHP) php bin/console doctrine:migrations:status

db-reset: db-drop db-create db-migrate ## Drop, recreate and migrate database

worker-logs: ## Follow worker (messenger consumer) logs
	$(DC) logs -f worker

##@ Documentation
openapi-export: ## Export OpenAPI docs to openapi.yaml
	$(PHP) php bin/console nelmio:apidoc:dump --format=yaml > openapi.yaml

##@ Testing
test-db-setup: ## Create and migrate test database
	$(PHP) php bin/console doctrine:database:create --env=test --if-not-exists
	$(PHP) php bin/console doctrine:migrations:migrate --env=test --no-interaction

test: test-db-setup ## Run all tests
	$(PHP) php bin/phpunit

test-unit: ## Run unit tests only
	$(PHP) php bin/phpunit --testsuite='Project Test Suite' --filter='Unit'

test-functional: test-db-setup ## Run functional tests only
	$(PHP) php bin/phpunit --testsuite='Project Test Suite' --filter='Functional'

test-coverage: test-db-setup ## Run tests with HTML coverage report (requires Xdebug)
	$(PHP) php bin/phpunit --coverage-html var/coverage

##@ Code Quality
cs-fix: ## Fix code style (php-cs-fixer)
	$(PHP) vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.dist.php --diff

cs-check: ## Check code style without fixing
	$(PHP) vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.dist.php --dry-run --diff --stop-on-violation

##@ Help
help: ## Show this help
	@awk 'BEGIN {FS = ":.*##"; printf "\nUsage:\n  make \033[36m<target>\033[0m\n"} /^[a-zA-Z_-]+:.*?##/ { printf "  \033[36m%-20s\033[0m %s\n", $$1, $$2 } /^##@/ { printf "\n\033[1m%s\033[0m\n", substr($$0, 5) } ' $(MAKEFILE_LIST)

.PHONY: up up-build down down-v restart ps logs bash \
        sh composer-install composer-update \
        cc warmup console \
        db-create db-drop db-migrate db-rollback db-diff db-status db-reset \
        cs-fix cs-check \
        openapi-export \
        help
