#!/bin/sh
set -e

cd /var/www/html

# Ensure writable runtime directories
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

# Run pending database migrations safely (retry up to 5 times if MySQL is starting)
attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 5 ]; then
        echo "[entrypoint] WARNING: migrate --force failed after 5 attempts; starting services anyway."
        break
    fi
    echo "[entrypoint] Waiting for database (attempt $attempt/5)..."
    attempt=$((attempt + 1))
    sleep 3
done

# Ensure baseline system defaults exist (idempotent; never overwrites existing settings)
php artisan app:ensure-defaults || true

# Refresh caches (skip route:cache due to closure routes in web.php)
php artisan optimize:clear || true
php artisan config:cache || true
php artisan view:cache || true

exec /usr/bin/supervisord -c /etc/supervisord.conf
