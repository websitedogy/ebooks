#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

if [ ! -f ".env" ]; then
    echo "Error: $APP_DIR/.env is missing. Copy .env.production to .env and fill credentials first."
    exit 1
fi

if grep -qE '^APP_DEBUG=true' .env; then
    echo "Error: APP_DEBUG=true is not permitted in production .env."
    exit 1
fi

if grep -qE '^APP_KEY=$|^APP_KEY=CHANGE_ME' .env; then
    echo "Error: APP_KEY is unset. Run 'php artisan key:generate --force' first."
    exit 1
fi

if grep -q 'CHANGE_ME_' .env; then
    echo "Error: Placeholder CHANGE_ME_* values remain in .env. Update database/mail credentials before deploying."
    exit 1
fi

echo "==> Installing Composer production dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "==> Installing Node dependencies and building Vite production bundle..."
npm ci
npm run build

echo "==> Removing any stale Vite dev hot file..."
rm -f public/hot

echo "==> Ensuring storage directories and public/storage symlink..."
mkdir -p storage/app/private/publishing storage/app/public storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
php artisan storage:link || true

echo "==> Running database migrations..."
php artisan migrate --force

echo "==> Caching Laravel configuration, routes, events, and views..."
php artisan optimize:clear
php artisan optimize

echo "==> Restarting queue workers..."
php artisan queue:restart || true

echo "==> Production deployment complete."
