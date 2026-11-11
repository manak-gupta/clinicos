#!/bin/sh
# Builds Laravel's caches from the runtime environment (config needs the real env vars,
# so this can't happen at image build time), then hands over to the role's command.
set -e

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

exec "$@"
