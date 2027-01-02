#!/bin/sh
set -e

cd /var/www/html

# Ensure writable runtime directories and restore bundled GeoIP databases into mounted storage volume
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private/geoip storage/app/geoip bootstrap/cache
if [ -d /usr/local/share/geoip ]; then
    cp -n /usr/local/share/geoip/*.mmdb storage/app/private/geoip/ 2>/dev/null || true
    cp -n /usr/local/share/geoip/*.mmdb storage/app/geoip/ 2>/dev/null || true
fi
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

# Run pending database migrations safely (retry up to 30 times / 90s for full VPS host reboots when Swarm DNS & MySQL are booting)
attempt=1
until php artisan migrate --force; do
    if [ "$attempt" -ge 30 ]; then
        echo "[entrypoint] WARNING: migrate --force failed after 30 attempts; starting services anyway."
        break
    fi
    echo "[entrypoint] Waiting for database (attempt $attempt/30)..."
    attempt=$((attempt + 1))
    sleep 3
done

# Ensure baseline system defaults exist (idempotent; never overwrites existing settings)
php artisan app:ensure-defaults || true

# Refresh production caches (config, routes, views)
php artisan optimize:clear || true
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

exec /usr/bin/supervisord -c /etc/supervisord.conf
