#!/usr/bin/env sh
set -eu

cd /var/www/html

mkdir -p \
    bootstrap/cache \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

if [ "${WAIT_FOR_DATABASE:-true}" = "true" ]; then
    until php artisan migrate:status --no-ansi >/dev/null 2>&1; do
        echo "Waiting for database connection..."
        sleep 5
    done
fi

php artisan package:discover --ansi >/dev/null

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

if [ "${RUN_OPTIMIZE:-false}" = "true" ]; then
    php artisan optimize:clear --no-ansi >/dev/null 2>&1 || true
    php artisan optimize --no-ansi
fi

exec "$@"
