# Everything runs in Docker; the host only needs docker + make.
DC  := docker compose
RUN := $(DC) exec app
cmd ?=

.DEFAULT_GOAL := help
.PHONY: help init up down build logs sh artisan composer npm test stan pint fresh

help: ## Show available targets
	@grep -E '^[a-z-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

init: ## First run: .env, build, install deps, app key, migrate + seed
	@test -f .env || (cp .env.example .env && sed -i "s/^UID=.*/UID=$$(id -u)/; s/^GID=.*/GID=$$(id -g)/" .env)
	$(DC) build
	$(DC) up -d
	$(RUN) composer install
	$(RUN) php artisan key:generate
	$(RUN) php artisan migrate --seed --force

up: ## Start all containers
	$(DC) up -d

down: ## Stop all containers
	$(DC) down

build: ## Rebuild images (after Dockerfile, UID/GID or XDEBUG change)
	$(DC) build

logs: ## Follow container logs
	$(DC) logs -f --tail=100

sh: ## Shell in the PHP container
	$(RUN) sh

artisan: ## Run artisan, e.g. make artisan cmd="migrate"
	$(RUN) php artisan $(cmd)

composer: ## Run composer, e.g. make composer cmd="require vendor/package"
	$(RUN) composer $(cmd)

npm: ## Run npm in the node container, e.g. make npm cmd="run build"
	$(DC) exec node npm $(cmd)

test: ## Run the Pest test suite
	$(RUN) php artisan test --compact $(cmd)

stan: ## Run PHPStan (Larastan, level 8)
	$(RUN) vendor/bin/phpstan analyse --memory-limit=1G

pint: ## Fix code style with Pint
	$(RUN) vendor/bin/pint

fresh: ## Drop all tables, migrate and seed
	$(RUN) php artisan migrate:fresh --seed
