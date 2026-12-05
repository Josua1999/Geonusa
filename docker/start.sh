#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Bind Apache dynamically to Render's injected PORT (defaults to 80 locally)
LISTEN_PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite file exists if running without external Postgres
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
  mkdir -p "$(dirname "${DB_FILE}")"
  touch "${DB_FILE}"
  chown -R www-data:www-data "$(dirname "${DB_FILE}")"
fi

chown -R www-data:www-data storage bootstrap/cache

php artisan storage:link --force >/dev/null 2>&1 || true

# Rebuild Laravel caches with live runtime environment variables
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run schema migrations safely on boot
php artisan migrate --force

# Auto-seed initial GEONUSA dataset once if database has zero WKP rows
WKP_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try { echo \App\Models\Wkp::count(); } catch (\Throwable $e) { echo "-1"; }
' || echo "-1")

if [ "${WKP_COUNT}" = "0" ]; then
  echo "[geonusa] Empty database detected — running initial DatabaseSeeder..."
  php artisan db:seed --force
fi

exec apache2-foreground
