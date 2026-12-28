#!/bin/sh
# Not as root, or the web server cannot write to what this leaves behind.
exec setpriv --reuid=www-data --regid=www-data --init-groups php /app/artisan app:create-admin "$@"
