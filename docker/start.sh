#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-8080}"

# Auto-map Railway public domain & MySQL variables if Laravel DB_* vars are omitted
if [ -z "${APP_URL:-}" ] && [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
fi

if [ -z "${DB_URL:-}" ] && [ -n "${MYSQL_URL:-}" ]; then
    export DB_URL="${MYSQL_URL}"
fi

if [ -z "${DB_HOST:-}" ] && [ -n "${MYSQLHOST:-}" ]; then
    export DB_HOST="${MYSQLHOST}"
    export DB_PORT="${MYSQLPORT:-3306}"
    export DB_DATABASE="${MYSQLDATABASE:-railway}"
    export DB_USERNAME="${MYSQLUSER:-root}"
    export DB_PASSWORD="${MYSQLPASSWORD:-}"
fi

if [ -z "${DB_CONNECTION:-}" ] && { [ -n "${DB_HOST:-}" ] || [ -n "${DB_URL:-}" ]; }; then
    export DB_CONNECTION="mysql"
fi

echo "[Uyuy Jastip] Configuring Apache on port ${PORT}..."
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

echo "[Uyuy Jastip] Preparing storage & volume directories..."
mkdir -p \
    /app/storage/app/private/payments \
    /app/storage/app/private/refunds \
    /app/storage/app/private/backups \
    /app/storage/app/public/products \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs \
    /app/bootstrap/cache

# Seed bundled default catalog images into storage non-destructively
if [ -d /app/public/images/products ]; then
    cp -n /app/public/images/products/* /app/storage/app/public/products/ 2>/dev/null || true
fi

chown -R www-data:www-data /app/storage /app/bootstrap/cache
chmod -R ug+rwx /app/storage /app/bootstrap/cache

php artisan config:clear >/dev/null 2>&1 || true
php artisan storage:link --force || true

if [ -n "${DB_HOST:-}" ] || [ -n "${DB_URL:-}" ]; then
    echo "[Uyuy Jastip] Waiting for database connection..."
    for attempt in $(seq 1 20); do
        if php -r '
            require "/app/vendor/autoload.php";
            $app = require "/app/bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            Illuminate\Support\Facades\DB::connection()->getPdo();
        ' 2>/dev/null; then
            echo "[Uyuy Jastip] Database connection established."
            break
        fi

        if [ "$attempt" -eq 20 ]; then
            echo "[Uyuy Jastip] ERROR: Could not connect to database after 20 attempts. Check DB_* / MYSQL* variables." >&2
            exit 1
        fi

        sleep 2
    done

    echo "[Uyuy Jastip] Running non-destructive database migrations..."
    php artisan migrate --force

    if [ "${RUN_INITIAL_SEED:-false}" = "true" ]; then
        USER_COUNT="$(php -r '
            require "/app/vendor/autoload.php";
            $app = require "/app/bootstrap/app.php";
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            echo App\Models\User::count();
        ')"

        if [ "${USER_COUNT}" = "0" ]; then
            echo "[Uyuy Jastip] Users table is empty; running initial DatabaseSeeder..."
            ALLOW_DEMO_SEED=true php artisan db:seed --force
        else
            echo "[Uyuy Jastip] Skipping initial seed (database already contains ${USER_COUNT} users)."
        fi
    fi
else
    echo "[Uyuy Jastip] WARNING: DB_HOST / DB_URL not set yet; skipping migrations."
fi

echo "[Uyuy Jastip] Caching Laravel configuration, routes, and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[Uyuy Jastip] Starting Apache..."
exec apache2-foreground
