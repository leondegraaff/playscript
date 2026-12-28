#!/bin/sh
set -e

cd /app
mkdir -p storage/app/private storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views

# Without a key of its own the installation makes one and keeps it.
if [ -z "$APP_KEY" ]; then
    if [ ! -s storage/app/key ] && [ "$APP_ROLE" = app ]; then
        php artisan key:generate --show > storage/app/key
    fi

    APP_KEY="$(cat storage/app/key)"
    export APP_KEY
fi

if [ "$APP_ROLE" = app ]; then
    php artisan migrate --force
fi

php artisan optimize
chown -R www-data:www-data storage bootstrap/cache
[ ! -f storage/app/key ] || chmod 600 storage/app/key

# The web server drops its own rights.
if [ "$APP_ROLE" != app ]; then
    exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
fi

exec "$@"
