#!/usr/bin/env bash
set -euo pipefail

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
export DB_HOST="${DB_HOST:-${MYSQLHOST:-127.0.0.1}}"
export DB_PORT="${DB_PORT:-${MYSQLPORT:-3306}}"
export DB_USERNAME="${DB_USERNAME:-${MYSQLUSER:-root}}"
export DB_PASSWORD="${DB_PASSWORD:-${MYSQLPASSWORD:-}}"
export DB_DATABASE="${DB_DATABASE:-${MYSQLDATABASE:-laravel}}"

if [[ -z "${APP_KEY:-}" ]]; then
  echo "APP_KEY belum diatur. Buat sekali dengan php artisan key:generate --show, lalu simpan di Railway Variables." >&2
  exit 1
fi
if [[ -z "${MYSQLHOST:-}" && -z "${DB_HOST:-}" ]]; then
  echo "DB_HOST atau MYSQLHOST belum diatur." >&2
  exit 1
fi

php artisan migrate --force
php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder --force
php artisan config:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
