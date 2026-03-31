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
    until php -r '
        $connection = getenv("DB_CONNECTION") ?: "mysql";

        if ($connection === "sqlite") {
            exit(0);
        }

        $host = getenv("DB_HOST") ?: "127.0.0.1";
        $port = getenv("DB_PORT") ?: "3306";
        $database = getenv("DB_DATABASE") ?: "";
        $username = getenv("DB_USERNAME") ?: "";
        $password = getenv("DB_PASSWORD") ?: "";

        if ($connection === "pgsql") {
            $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", $host, $port, $database);
        } else {
            $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4", $host, $port, $database);
        }

        try {
            new PDO($dsn, $username, $password, [PDO::ATTR_TIMEOUT => 5]);
            exit(0);
        } catch (Throwable $exception) {
            fwrite(STDERR, $exception->getMessage() . PHP_EOL);
            exit(1);
        }
    ' >/dev/null 2>&1; do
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
