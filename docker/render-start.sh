#!/bin/sh
# Single-container entry point for free hosting (Render): migrations, fresh demo data,
# the scheduler in the background, then FrankenPHP serving the app on $PORT.
set -eu
cd /app

: "${APP_KEY:?APP_KEY is not set (php artisan key:generate --show)}"
export XDG_DATA_HOME=/tmp/caddy XDG_CONFIG_HOME=/tmp/caddy

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan migrate --force

# Public demo: start every boot from clean demo data. Free hosts restart the container when it
# wakes from sleep, so visitors always land on a tidy demo. (The command refuses outside demo mode.)
if [ "${CLINICOS_DEMO:-false}" = "true" ]; then
  php artisan clinicos:reset-demo
fi

# Reminders every 5 minutes + the nightly demo reset, while the container is awake.
php artisan schedule:work > /dev/stderr 2>&1 &

exec frankenphp run --config /etc/frankenphp/Caddyfile.render --adapter caddyfile
