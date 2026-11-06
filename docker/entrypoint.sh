#!/bin/sh
set -e

# Setup Laravel cron scheduler
echo "* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1" > /etc/crontabs/root

# Ensure Caddy runtime data directories exist
mkdir -p /var/www/html/config /var/www/html/data

# Generate Application Key if not set
if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

# Run Database Migrations safely
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force
fi

# Link Public Storage
if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link || true
fi

# Production Cache Optimization
if [ "$APP_ENV" = "production" ] && [ "${SKIP_OPTIMIZE:-false}" != "true" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
    php artisan event:cache || true
fi

# Ensure default Octane workers count if not provided
export OCTANE_WORKERS="${OCTANE_WORKERS:-4}"

# Ensure correct runtime permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/config /var/www/html/data
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

exec "$@"
