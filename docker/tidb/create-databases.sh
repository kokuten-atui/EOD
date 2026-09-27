#!/bin/sh
set -eu

for name in "$APP_DB_NAME" "$TEST_DB_NAME" "$DB_APP_USER"; do
    case "$name" in
        ''|*[!A-Za-z0-9_]*)
            echo "Database names and usernames may contain only letters, numbers, and underscores." >&2
            exit 1
            ;;
    esac
done

if [ "$APP_DB_NAME" = "$TEST_DB_NAME" ]; then
    echo "The application and test databases must have different names." >&2
    exit 1
fi

case "$DB_APP_PASSWORD" in
    ''|*[!A-Za-z0-9_.-]*)
        echo "DB_APP_PASSWORD may contain only letters, numbers, periods, underscores, and hyphens." >&2
        exit 1
        ;;
esac

until mysql --connect-timeout=2 --host=tidb --port=4000 --user=root --execute='SELECT 1' >/dev/null 2>&1; do
    sleep 2
done

mysql --host=tidb --port=4000 --user=root --execute="CREATE DATABASE IF NOT EXISTS ${APP_DB_NAME}; CREATE DATABASE IF NOT EXISTS ${TEST_DB_NAME}; CREATE USER IF NOT EXISTS '${DB_APP_USER}'@'%' IDENTIFIED BY '${DB_APP_PASSWORD}'; ALTER USER '${DB_APP_USER}'@'%' IDENTIFIED BY '${DB_APP_PASSWORD}'; GRANT ALL PRIVILEGES ON ${APP_DB_NAME}.* TO '${DB_APP_USER}'@'%'; GRANT ALL PRIVILEGES ON ${TEST_DB_NAME}.* TO '${DB_APP_USER}'@'%';"