#!/bin/sh
set -e

cd /app

if [ -z "${APP_KEY}" ]; then
    echo "[entrypoint] ERROR: la variable APP_KEY es obligatoria en producción" >&2
    exit 1
fi

php artisan optimize

exec "$@"
