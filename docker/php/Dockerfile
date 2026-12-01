# syntax=docker/dockerfile:1

ARG PHP_VERSION=8.5
ARG NODE_VERSION=22

# ---------------------------------------------------------------------------
# base — PHP-FPM runtime with all extensions the app needs
# ---------------------------------------------------------------------------
FROM php:${PHP_VERSION}-fpm-alpine AS base

ARG UID=1000
ARG GID=1000

RUN set -eux; \
    apk add --no-cache \
        bash \
        fcgi \
        icu-libs \
        libavif \
        libjpeg-turbo \
        libpng \
        libwebp \
        freetype \
        libzip \
        libpq \
        postgresql17-client \
        shadow; \
    apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        icu-dev \
        libavif-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libwebp-dev \
        freetype-dev \
        libzip-dev \
        postgresql-dev \
        linux-headers; \
    docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp --with-avif; \
    docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        intl \
        pcntl \
        pdo_pgsql \
        pgsql \
        zip; \
    pecl install redis; \
    docker-php-ext-enable redis; \
    apk del .build-deps; \
    rm -rf /tmp/pear ~/.pearrc

# Run as the host user so generated files are not owned by root.
RUN set -eux; \
    groupmod -o -g "${GID}" www-data; \
    usermod -o -u "${UID}" -g www-data www-data

COPY docker/php/conf.d/app.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY docker/php/php-fpm.d/zz-app.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD SCRIPT_NAME=/ping SCRIPT_FILENAME=/ping REQUEST_METHOD=GET cgi-fcgi -bind -connect 127.0.0.1:9000 || exit 1

# ---------------------------------------------------------------------------
# dev — Composer, optional Xdebug, development php.ini
# ---------------------------------------------------------------------------
FROM base AS dev

ARG XDEBUG=0

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN set -eux; \
    cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"; \
    if [ "${XDEBUG}" = "1" ]; then \
        apk add --no-cache --virtual .xdebug-deps $PHPIZE_DEPS linux-headers; \
        pecl install xdebug; \
        docker-php-ext-enable xdebug; \
        apk del .xdebug-deps; \
        rm -rf /tmp/pear; \
    fi

COPY docker/php/conf.d/dev.ini "$PHP_INI_DIR/conf.d/zz-dev.ini"
COPY docker/php/conf.d/xdebug.ini /tmp/xdebug.ini
RUN if [ "${XDEBUG}" = "1" ]; then mv /tmp/xdebug.ini "$PHP_INI_DIR/conf.d/zz-xdebug.ini"; else rm /tmp/xdebug.ini; fi

ENV COMPOSER_HOME=/tmp/composer

USER www-data

# ---------------------------------------------------------------------------
# vendor / assets — build stages for the production image
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

FROM node:${NODE_VERSION}-alpine AS assets

WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci --no-audit --no-fund
COPY . .
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---------------------------------------------------------------------------
# prod — immutable image: code + vendor + built assets, OPcache without timestamps
# ---------------------------------------------------------------------------
FROM base AS prod

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/conf.d/prod.ini "$PHP_INI_DIR/conf.d/zz-prod.ini"

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=vendor /app/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

RUN set -eux; \
    rm -rf docker tests node_modules .env; \
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    chown -R www-data:www-data storage bootstrap/cache

USER www-data

# Vendor was installed without scripts: discover packages and publish Filament / Livewire assets.
RUN php artisan package:discover --ansi && php artisan filament:assets

# Config/route/view caches need the runtime environment, run them on container start
# (e.g. `php artisan optimize` in the deploy step).
