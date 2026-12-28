#!/bin/sh
set -e

# The owner that the files get on the server.
[ -z "$PGID" ] || groupmod -o -g "$PGID" www-data
[ -z "$PUID" ] || usermod -o -u "$PUID" www-data

if [ "$DB_CONNECTION" = sqlite ]; then
    mkdir -p "$(dirname "$DB_DATABASE")"
    [ -e "$DB_DATABASE" ] || install -m 600 /dev/null "$DB_DATABASE"
fi

exec app-entrypoint "$@"
