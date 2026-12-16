#!/usr/bin/env bash
set -e

echo "🚀 [Deploy] Running automated database migrations & cache optimization..."
php artisan migrate --force
php artisan filament:upgrade --ansi || true
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

if [ "$#" -gt 0 ]; then
    exec "$@"
elif [ -x /start-container.sh ]; then
    echo "🚀 [Deploy] Starting production server via Railpack FrankenPHP..."
    exec /start-container.sh
elif command -v frankenphp >/dev/null 2>&1 && [ -f /Caddyfile ]; then
    echo "🚀 [Deploy] Starting production server via FrankenPHP..."
    exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
else
    echo "🚀 [Deploy] Starting fallback PHP server on port ${PORT:-3000}..."
    exec php artisan serve --host=0.0.0.0 --port="${PORT:-3000}" --no-reload
fi
