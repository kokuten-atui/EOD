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
docker compose exec app php artisan jwt:secret
docker compose exec app php artisan migrate --seed
```

The app waits for the `mysql` and `redis` healthchecks. On the first start of an empty volume, the MySQL image runs `docker/mysql/initdb.d/01-create-databases.sh`, which creates the application database named by `DB_DATABASE` (default `eod`), the fixed `eod_test` database, and the fixed `eod_e2e` database (used by the browser tests), then grants the development-only user named by `DB_APP_USER` access to all of them. The app connects to `mysql:3306` with `DB_APP_USER` and `DB_APP_PASSWORD`; it never uses the MySQL root account. Init scripts run only when the data volume is empty. These are separate from a pre-existing Laravel `DB_USERNAME`/`DB_PASSWORD` pair so stale settings cannot make the app connect as root.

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
make e2e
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

## Frontend (Svelte SPA) and authentication

The screens (`/login`, `/register`, `/game`) are a Svelte 5 single-page app built with Vite. Laravel serves the same `app.blade.php` for those URLs, and a small history-API router in `src/svelte/lib/router.svelte.ts` picks the screen. The SPA talks to the JSON API in `routes/api.php`.

Authentication uses JWT (`php-open-source-saver/jwt-auth`; `JWT_SECRET` in `.env`, created by `php artisan jwt:secret`). Both tokens are JWTs distinguished by a `typ` claim:

- Access token (`typ=access`, 15 minutes): returned in the JSON body, kept only in JavaScript memory, and sent as `Authorization: Bearer`. The game API (`GET /api/game`, `POST /api/game/{advance,bonus,reroll,bag/use,combine,reset}`) accepts nothing else.
- Refresh token (`typ=refresh`, 14 days): an `HttpOnly`, `SameSite=Strict` cookie named `refresh_token` scoped to `/api/auth` (`Secure` over https). `POST /api/auth/refresh` (which requires the `X-Requested-With: XMLHttpRequest` header) issues a new pair and blacklists the used refresh token. The SPA calls it on start-up to restore the login and again when it receives a 401.

Auth endpoints: `POST /api/auth/register`, `/login`, `/refresh`, `/logout`. The blacklist uses the default cache store (Redis).

The frontend is built with Vite. Install and build with the `assets` profile (Node.js and pnpm on the host are not required). Browser tests (`make e2e`) and the app outside the Vite dev server need `public/build`, so build first:

```bash
docker compose --profile assets run --rm node sh -c 'pnpm install --frozen-lockfile && pnpm build'
docker compose --profile assets run --rm node pnpm check
docker compose --profile assets up -d
```

`pnpm build` writes `public/build` (git-ignored). `pnpm check` runs `svelte-check`. `docker compose --profile assets up -d` starts the Vite dev server on `VITE_PORT` instead (hot reload; do not keep it running together with a `public/build` you rely on, since `public/hot` takes precedence). PHPUnit does not need the build.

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

## E2E tests (Laravel Dusk)

Browser tests live in `tests/Browser` and run with Laravel Dusk against a Selenium Chromium container. They use their own `app-e2e` service (profile `e2e`), which serves the app with `APP_ENV=testing`, the `eod_e2e` database, and Redis database 2 for sessions. Dusk (inside `app-e2e`) and the Apache the browser talks to both use `eod_e2e`, so the tests can prepare game states directly in the database. `phpunit.dusk.xml` defines the `Browser` suite. Tables are truncated and the master data is re-seeded before each test (`DatabaseTruncation`), so the run can be repeated.

```sh
make e2e
make e2e ARGS="--filter=GameOverAndResetTest"
# without Make
docker compose --profile e2e up -d --wait app-e2e selenium
docker compose --profile e2e exec app-e2e php artisan dusk
```

The first run applies `migrate:fresh` to `eod_e2e`. On failure, screenshots and console logs are written to `tests/Browser/screenshots` and `tests/Browser/console` (git-ignored). Without `--profile e2e`, `docker compose up -d` does not start `app-e2e` or `selenium`.

### Volumes created before `eod_e2e` existed

Init scripts run only on an empty data volume, so an existing `eod-dev-mysql` volume has no `eod_e2e`. Either recreate the volume (destroys all MySQL data: `docker compose down --volumes`), or create the database in place without losing data:

```sh
docker compose exec mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS eod_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON eod_e2e.* TO '"'"'eod_app'"'"'@'"'"'%'"'"';"'
```

If you changed `DB_APP_USER`, use that name instead of `eod_app`.

## CI

`.github/workflows/ci.yml` runs on pull requests and pushes to `main`. It uses the same Compose stack (`.github/actions/setup-stack` builds the app image, starts the services, and runs `composer install`, `key:generate` and `jwt:secret`) and has three jobs: `phpunit` (`php artisan test`), `phpstan`, and `dusk` (the `e2e` profile; screenshots and console logs are uploaded as an artifact on failure). Pint is not part of CI.

## Optional profiles

Profiles are opt-in; the core stack does not start them. Each command also starts the default services:

| Profile | Services | Start |
| --- | --- | --- |
| `mail` | Mailpit SMTP/UI | `docker compose --profile mail up -d` |
| `tools` | phpMyAdmin and Redis Commander 0.9.0 | `docker compose --profile tools up -d` |
| `assets` | Node.js 24.8.0 and pnpm 11.0.0 with Vite (Svelte) | `docker compose --profile assets up -d` |
| `e2e` | `app-e2e` (Apache for browser tests) and Selenium (Chromium) | `make e2e` |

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