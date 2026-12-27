#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamic $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Ensure APP_KEY is a valid Laravel 32-byte base64 key (Render generateValue omits 'base64:' prefix)
if [ -n "${APP_KEY:-}" ] && [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
  export APP_KEY="base64:$(printf '%s' "${APP_KEY}" | openssl dgst -sha256 -binary | base64)"
fi

# Optional: decode base64 MySQL CA cert (useful for Aiven MySQL)
if [ -n "${MYSQL_SSL_CA_BASE64:-}" ]; then
  echo "${MYSQL_SSL_CA_BASE64}" | base64 -d > /tmp/mysql-ca.pem
  export MYSQL_ATTR_SSL_CA=/tmp/mysql-ca.pem
fi

# Ensure runtime writable directories
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
  storage/app/media_vault/avatars storage/app/media_vault/banners storage/app/media_vault/cdha storage/app/media_vault/bhyt storage/app/media_vault/cham_cong storage/app/media_vault/general
chown -R www-data:www-data storage bootstrap/cache public/uploads || true

# Clear stale caches & precompile Blade views (do NOT run config:cache or route:cache)
php artisan route:clear || true
php artisan config:clear || true
php artisan view:cache || true

# Run pending migrations safely only when explicitly enabled (default: false to avoid altering imported dumps unexpectedly)
if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
  php artisan migrate --force || true
fi

exec apache2-foreground
