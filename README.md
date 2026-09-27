# EOD local development

This repository uses Linux Docker Engine and Docker Compose v2. The application runs in PHP 8.4.13 with Apache, and TiDB v8.5.4 is the only application and test database. SQLite is not configured. Host PHP, Composer, Node.js, and pnpm are not required.

The Compose project defaults to `eod-dev`; its network and named TiDB volumes use the same prefix. No service sets a fixed `container_name`. All credentials in `.env.example` are local dummy values. Keep `.env` untracked and replace dummy values only with other development-only values.

## First start

On Linux, set `APP_UID` and `APP_GID` in `.env` to the IDs that own the checkout. This keeps Composer, Artisan, Vite, and Fake GCS files from becoming root-owned on the bind mount.

```sh
test -f .env || cp .env.example .env
sed -i "s/^APP_UID=.*/APP_UID=$(id -u)/; s/^APP_GID=.*/APP_GID=$(id -g)/" .env
docker compose build app tidb tiflash
docker compose up -d
docker compose exec app composer install --no-interaction
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

The app waits for TiDB databases and Redis Cluster initialization. The `tidb-init` service creates the application database named by `DB_DATABASE` (default `eod`) and the fixed `eod_test` database, then grants the development-only user named by `DB_APP_USER` access to both. The app connects to `tidb:4000` with `DB_APP_USER` and `DB_APP_PASSWORD`; it never uses the TiDB root account. These are separate from a pre-existing Laravel `DB_USERNAME`/`DB_PASSWORD` pair so stale settings cannot make the app connect as root.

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
docker compose build app tidb tiflash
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

PHPUnit is forced to use the MySQL driver, host `tidb`, port `4000`, and the separate `eod_test` database. Cache and sessions use `array` in PHPUnit; the database is never changed to SQLite. Run tests only after the normal stack is up so `eod_test` has been initialized.

```sh
docker compose ps --all
docker compose exec app php artisan --version
docker compose exec app php artisan migrate:status
docker compose exec redis-1 redis-cli cluster info
docker compose exec redis-1 redis-cli cluster nodes
docker compose exec app php artisan test
```

Healthy long-running services show `healthy` in `docker compose ps`. `tidb-init` and `redis-cluster-init` are one-shot jobs and should show `exited (0)` after successful initialization. TiDB's status endpoint is available at `http://localhost:10080/status`.

## Optional profiles

Profiles are opt-in; the core stack does not start them. Each command also starts the default services:

| Profile | Services | Start |
| --- | --- | --- |
| `kafka` | Kafka 4.1.0 in single-node KRaft mode and Kafka UI | `docker compose --profile kafka up -d` |
| `cloud` | Google Pub/Sub emulator and Fake GCS | `docker compose --profile cloud up -d` |
| `mail` | Mailpit SMTP/UI and a SendGrid `/v3/mail/send` API mock | `docker compose --profile mail up -d` |
| `tools` | phpMyAdmin and Redis Commander 0.9.0 | `docker compose --profile tools up -d` |
| `assets` | Node.js 24.8.0 and pnpm 11.0.0 with Vite | `docker compose --profile assets up -d` |

Check profile health with `docker compose ps --all`. For Kafka, run `docker compose exec kafka /opt/kafka/bin/kafka-broker-api-versions.sh --bootstrap-server kafka:9092`. The SendGrid mock accepts `POST /v3/mail/send` and returns HTTP 202; Mailpit accepts SMTP on port 1025 and provides its UI on port 8025. The app's default mailer is SMTP; the SendGrid mock is available to local code configured to call its base URL.

To stop a profile, use the normal `docker compose down` command; it stops the whole Compose project without deleting named volumes.

## Ports

Published ports bind to `127.0.0.1` and can be changed in `.env`.

| Service | Default host port | Environment variable |
| --- | ---: | --- |
| Apache app | 8080 | `APP_PORT` |
| TiDB MySQL protocol | 4000 | `TIDB_PORT` |
| TiDB status | 10080 | `TIDB_STATUS_PORT` |
| Vite | 5173 | `VITE_PORT` |
| Kafka external listener | 9094 | `KAFKA_PORT` |
| Kafka UI | 8083 | `KAFKA_UI_PORT` |
| Pub/Sub emulator | 8085 | `PUBSUB_PORT` |
| Fake GCS | 4443 | `FAKE_GCS_PORT` |
| Mailpit SMTP | 1025 | `MAILPIT_SMTP_PORT` |
| Mailpit UI | 8025 | `MAILPIT_WEB_PORT` |
| phpMyAdmin | 8081 | `PHPMYADMIN_PORT` |
| Redis Commander | 8082 | `REDIS_COMMANDER_PORT` |
| SendGrid API mock | 8086 | `SENDGRID_MOCK_PORT` |

Kafka's internal listener is `kafka:9092`. TiDB, PD, TiKV, and Redis nodes are reachable from Compose services by their service names; their internal ports are not published unless listed above.

## Persistence and cleanup

PD, TiKV, and TiFlash data use the named volumes `eod-dev-tidb-pd`, `eod-dev-tidb-tikv`, and `eod-dev-tidb-tiflash`. Fake GCS objects are stored under `docker-data/gcs` in the repository. Redis, Kafka/KRaft, Mailpit, Pub/Sub, WireMock, and the web tooling are ephemeral; no volume is configured for them. Treat each `docker-compose down` as a full stop/recreate of ephemeral service state.

Normal shutdown is `docker compose down` and does not remove named volumes. **Destructive data removal:** only when intentionally discarding all TiDB data, stop the stack and explicitly run `docker compose down --volumes`; this permanently deletes the named TiDB volumes. Removing Fake GCS data is a separate manual deletion of `docker-data/gcs`. Neither deletion command is part of normal development or verification.

No Swagger UI is included because this repository currently has no OpenAPI definition.