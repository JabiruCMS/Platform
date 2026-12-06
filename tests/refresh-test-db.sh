#!/usr/bin/env bash
# Recreates the `<DB_DATABASE>_testing` database as a copy of the dev database, for the feature tests.
# Tests run inside DB transactions, so the copy stays unchanged between runs; re-run this script
# only after migrating the dev DB or when you want fresh data.
#
# Usage (from the project root, on the host): tests/refresh-test-db.sh [source-db]
#
# Reads DB_DATABASE and DB_USERNAME from .env and the MySQL container name from docker-compose.yml.
# Changed in the copy: persistences (Sentinel login tokens) are copied as structure only.
# External services (Mailjet, reCAPTCHA) are configured in .env, not in settings: phpunit.xml blanks them.
set -euo pipefail

env_value() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '"'; }

SRC=${1:-$(env_value DB_DATABASE)}
DST="$(env_value DB_DATABASE)_testing"
APP_DB_USER=$(env_value DB_USERNAME)
MYSQL_CONTAINER=$(grep -E 'container_name:.*mysql' docker-compose.yml | awk '{print $2}')

run() { docker exec -i "$MYSQL_CONTAINER" "$@"; }

echo "Recreating $DST from $SRC ..."
run mysql -uroot -e "DROP DATABASE IF EXISTS \`$DST\`;
    CREATE DATABASE \`$DST\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
    GRANT ALL PRIVILEGES ON \`$DST\`.* TO '$APP_DB_USER'@'%';"

DUMP=(docker exec "$MYSQL_CONTAINER" mysqldump -uroot --single-transaction --skip-lock-tables --no-tablespaces)
{
    "${DUMP[@]}" --ignore-table="$SRC.persistences" "$SRC"
    "${DUMP[@]}" --no-data "$SRC" persistences
} | run mysql -uroot "$DST"

run mysql -uroot -N -e "SELECT CONCAT('$DST: ', COUNT(*), ' tables') FROM information_schema.tables WHERE table_schema = '$DST';"
