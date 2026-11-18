# EOD local development

This repository uses Linux Docker Engine and Docker Compose v2. The application runs in PHP 8.4.13 with Apache, and MySQL 8.4 is the only application and test database (a stand-in for RDS for MySQL), with a single Redis node (a stand-in for ElastiCache). SQLite is not configured. Host PHP, Composer, Node.js, and pnpm are not required.

The Compose project defaults to `eod-dev`; its network and named MySQL volume uses the same prefix. No service sets a fixed `container_name`. All credentials in `.env.example` are local dummy values. Keep `.env` untracked and replace dummy values only with other development-only values.

## First start

On Linux, set `APP_UID` and `APP_GID` in `.env` to the IDs that own the checkout. This keeps Composer, Artisan, and Vite files from becoming root-owned on the bind mount.

```sh
test -f .env || cp .env.example .env
sed -i "s/^APP_UID=.*/APP_UID=$(id -u)/; s/^APP_GID=.*/APP_GID=$(id -g)/" .env
docker compose build app
docker compose up -d
docker compose exec app composer install --no-interaction
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

The app waits for the `mysql` and `redis` healthchecks. On the first start of an empty volume, the MySQL image runs `docker/mysql/initdb.d/01-create-databases.sh`, which creates the application database named by `DB_DATABASE` (default `eod`) and the fixed `eod_test` database, then grants the development-only user named by `DB_APP_USER` access to both. The app connects to `mysql:3306` with `DB_APP_USER` and `DB_APP_PASSWORD`; it never uses the MySQL root account. Init scripts run only when the data volume is empty. These are separate from a pre-existing Laravel `DB_USERNAME`/`DB_PASSWORD` pair so stale settings cannot make the app connect as root.

For a new, empty repository that does not yet contain Laravel, create the Laravel 12 project with a temporary Composer container. Run this before adding the Docker development files:

```sh
docker run --rm \
  --user "$(id -u):$(id -g)" \
  --volume "$PWD:/app" \
  --workdir /app \
  composer:2.8.12 \
  create-project laravel/laravel . '^12.0'
```

After project creation, use the app container for all Composer and Artisan commands as shown above. Composer is pinned to 2.8.12 in both the temporary bootstrap image and the app image.

## Daily commands

With Make installed, `make build`, `make up`, `make down`, `make status`, and `make logs` wrap the common Compose operations. Composer and Artisan commands accept arguments:

```sh
make composer ARGS="require vendor/package"
make artisan ARGS="migrate --seed"
make test
make analyse
make format-php
make check-format-php
make format-sql
```

Make is optional. The equivalent commands are:

```sh
docker compose build app
docker compose up -d
docker compose down
docker compose ps --all
docker compose logs --follow
docker compose exec app composer install --no-interaction
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan test
docker compose exec app phpstan analyse --configuration=phpstan.neon
docker compose exec app vendor/bin/pint
docker compose exec app vendor/bin/pint --test
docker compose --profile assets run --rm node pnpm run format:sql
```

## Test and health checks

PHPUnit is forced to use the MySQL driver, host `mysql`, port `3306`, and the separate `eod_test` database. Cache and sessions use `array` in PHPUnit; the database is never changed to SQLite. Run tests only after the normal stack is up so `eod_test` has been initialized.

```sh
docker compose ps --all
docker compose exec app php artisan --version
docker compose exec app php artisan migrate:status
docker compose exec redis redis-cli ping
docker compose exec app php artisan test
```

Healthy long-running services show `healthy` in `docker compose ps`. `mysql` and `redis` should both show `healthy` before `app` starts.

## Optional profiles

Profiles are opt-in; the core stack does not start them. Each command also starts the default services:

| Profile | Services | Start |
| --- | --- | --- |
| `mail` | Mailpit SMTP/UI | `docker compose --profile mail up -d` |
| `tools` | phpMyAdmin and Redis Commander 0.9.0 | `docker compose --profile tools up -d` |
| `assets` | Node.js 24.8.0 and pnpm 11.0.0 with Vite | `docker compose --profile assets up -d` |

Check profile health with `docker compose ps --all`. Mailpit accepts SMTP on port 1025 and provides its UI on port 8025. The app's default mailer is `log`. To send mail to Mailpit, start the `mail` profile and set `MAIL_MAILER=smtp` in `.env`.

To stop a profile, use the normal `docker compose down` command; it stops the whole Compose project without deleting named volumes.

## Ports

Published ports bind to `127.0.0.1` and can be changed in `.env`.

| Service | Default host port | Environment variable |
| --- | ---: | --- |
| Apache app | 8080 | `APP_PORT` |
| MySQL | 3306 | `MYSQL_PORT` |
| Vite | 5173 | `VITE_PORT` |
| Mailpit SMTP | 1025 | `MAILPIT_SMTP_PORT` |
| Mailpit UI | 8025 | `MAILPIT_WEB_PORT` |
| phpMyAdmin | 8081 | `PHPMYADMIN_PORT` |
| Redis Commander | 8082 | `REDIS_COMMANDER_PORT` |

MySQL and Redis are reachable from Compose services as `mysql:3306` and `redis:6379`; the Redis port is not published to the host.

## Persistence and cleanup

MySQL data uses the named volume `eod-dev-mysql`. Redis, Mailpit, and the web tooling are ephemeral; no volume is configured for them. Treat each `docker-compose down` as a full stop/recreate of ephemeral service state.

Normal shutdown is `docker compose down` and does not remove named volumes. **Destructive data removal:** only when intentionally discarding all MySQL data, stop the stack and explicitly run `docker compose down --volumes`; this permanently deletes the named MySQL volume. This command is not part of normal development or verification.

No Swagger UI is included because this repository currently has no OpenAPI definition.