#!/usr/bin/env sh
set -eu

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R app:app storage bootstrap/cache

if [ "${APP_ENV:-local}" = "production" ] && [ "${APP_OPTIMIZE:-true}" = "true" ]; then
    su-exec app php artisan optimize --no-interaction
fi

exec su-exec app "$@"
