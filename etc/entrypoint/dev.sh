#!/bin/sh
set -e

cd /app

if [ ! -f .env ]; then
    echo "[entrypoint] .env no existe, copiando desde .env.example"
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ]; then
    echo "[entrypoint] Instalando dependencias de Composer"
    composer install --prefer-dist --no-progress
fi

if ! grep -qE '^APP_KEY=.+' .env; then
    echo "[entrypoint] Generando APP_KEY"
    php artisan key:generate --force
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force || echo "[entrypoint] ADVERTENCIA: las migraciones fallaron, revisa la conexión a la base de datos"
fi

exec "$@"
