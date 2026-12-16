#!/bin/sh
set -e

if [ "$APP_ENV" = "production" ]; then
    php artisan optimize
    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
