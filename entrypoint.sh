#!/usr/bin/env bash
set -e

echo "🚀 [Deploy] Running automated database migrations & cache optimization..."
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan filament:upgrade --ansi || true

exec "$@"
