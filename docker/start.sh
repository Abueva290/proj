#!/bin/sh
set -e

# Render gives the port, the public address and a random key without Laravel's "base64:" prefix.
PORT="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
case "$APP_KEY" in
    "" | base64:*) ;;
    *) export APP_KEY="base64:${APP_KEY}" ;;
esac

php artisan package:discover --ansi
php artisan lemongrass:setup
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
