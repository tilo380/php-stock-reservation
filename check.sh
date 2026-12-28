#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
password=$(openssl rand -hex 18)
container=$(docker run --rm -d \
    -e MARIADB_RANDOM_ROOT_PASSWORD=1 \
    -e MARIADB_DATABASE=sample -e MARIADB_USER=sample \
    -e MARIADB_PASSWORD="$password" \
    -p 127.0.0.1::3306 mariadb:10.11)
trap 'docker stop -t 2 "$container" >/dev/null' EXIT
port=$(docker port "$container" 3306/tcp | cut -d: -f2)
export DB_PORT="$port" DB_PASSWORD="$password"
for ((i=0; i<60; i++)); do
    if docker exec "$container" healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then
        php test.php
        php race.php --disposable
        exit 0
    fi
    sleep 1
done
echo 'MariaDB did not become ready in time' >&2
exit 1
