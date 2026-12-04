FROM dunglas/frankenphp:php8.4-alpine AS base

ENV TZ=America/Guayaquil

RUN apk add --no-cache tzdata \
    && cp /usr/share/zoneinfo/${TZ} /etc/localtime \
    && echo ${TZ} > /etc/timezone

RUN install-php-extensions \
        pdo_pgsql \
        pdo_mysql \
        pgsql \
        zip \
        bcmath \
        intl \
        gd \
        exif \
        pcntl \
        redis \
        opcache

WORKDIR /app

FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --prefer-dist \
        --no-progress \
        --no-interaction

COPY . .

RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && php artisan package:discover --ansi

# ---------------------------------------------------------------------------
# Frontend: compila React + TypeScript con Vite
# ---------------------------------------------------------------------------
FROM node:24-alpine AS frontend

# Variables VITE_* se incrustan en el bundle en tiempo de build.
ARG VITE_APP_NAME="User Management"
ENV VITE_APP_NAME=${VITE_APP_NAME}

WORKDIR /app

COPY package.json package-lock.json .npmrc ./

RUN npm ci

COPY . .
# Tailwind escanea vistas Blade dentro de vendor (paginación, etc.)
COPY --from=vendor /app/vendor /app/vendor

RUN npm run build

# ---------------------------------------------------------------------------
# Imagen final de producción
# ---------------------------------------------------------------------------
FROM base AS production

LABEL maintainer="Rommel" \
      description="User Management - imagen de producción (FrankenPHP)"

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    SERVER_PORT=8080

COPY ./etc/php/php.ini $PHP_INI_DIR/conf.d/99-custom.ini
COPY ./etc/frankenphp/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 ./etc/entrypoint/prod.sh /usr/local/bin/entrypoint

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor /app/vendor
COPY --from=vendor --chown=www-data:www-data /app/bootstrap/cache /app/bootstrap/cache
COPY --from=frontend --chown=www-data:www-data /app/public/build /app/public/build

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /data/caddy \
        /config/caddy \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy

USER www-data

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
