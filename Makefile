COMPOSE ?= docker compose
ARGS ?=
SERVICE ?=

.PHONY: build up down status logs composer artisan test analyse format-php check-format-php format-sql pre-commit

build:
	$(COMPOSE) build app tidb tiflash

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

status:
	$(COMPOSE) ps --all

logs:
	$(COMPOSE) logs --follow $(SERVICE)

composer:
	$(COMPOSE) exec app composer $(ARGS)

artisan:
	$(COMPOSE) exec app php artisan $(ARGS)

test:
	$(COMPOSE) exec app php artisan test

analyse:
	$(COMPOSE) exec app phpstan analyse --configuration=phpstan.neon

format-php:
	$(COMPOSE) exec app vendor/bin/pint

check-format-php:
	$(COMPOSE) exec app vendor/bin/pint --test

format-sql:
	$(COMPOSE) --profile assets run --rm node sh -lc 'pnpm install --no-frozen-lockfile && pnpm run format:sql'

pre-commit: check-format-php analyse test