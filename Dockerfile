# syntax=docker/dockerfile:1
#
# Vereinswerk – Multi-Stage-Image
#   Ziel "app"  (Standard): PHP-FPM + Node (für MJML) – App, Queue, Scheduler
#   Ziel "web"            : Caddy mit statischen Assets (Reverse-Proxy zu PHP-FPM)

ARG PHP_VERSION=8.2
ARG NODE_VERSION=20

# ---------------------------------------------------------------- Frontend
FROM node:${NODE_VERSION}-bookworm-slim AS node-build
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY . .
RUN npm run build \
 # mjml (Mail-Rendering zur Laufzeit) steht in dependencies und bleibt beim Prune erhalten.
 && npm prune --omit=dev --no-audit --no-fund \
 && npm cache clean --force

# ---------------------------------------------------------------- PHP-Abhängigkeiten
FROM composer:2 AS composer-build
WORKDIR /build
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts --ignore-platform-reqs

# ---------------------------------------------------------------- Laufzeit (PHP-FPM)
FROM php:${PHP_VERSION}-fpm-bookworm AS app

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libonig-dev \
      libxml2-dev libxslt1-dev libicu-dev libgmp-dev \
      unzip curl mariadb-client \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j"$(nproc)" \
      pdo_mysql mbstring gd zip intl bcmath xsl exif pcntl opcache gmp \
 && apt-get clean && rm -rf /var/lib/apt/lists/*

# Node-Binary (nur für MJML-Rendering zur Laufzeit)
COPY --from=node-build /usr/local/bin/node /usr/local/bin/node

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-vereinswerk.ini
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zz-vereinswerk.conf
COPY docker/entrypoint.sh /usr/local/bin/vw-entrypoint
RUN chmod +x /usr/local/bin/vw-entrypoint

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
COPY --from=composer-build --chown=www-data:www-data /build/vendor ./vendor
COPY --from=node-build --chown=www-data:www-data /build/node_modules ./node_modules
COPY --from=node-build --chown=www-data:www-data /build/public ./public

RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
             storage/framework/views storage/logs storage/backups bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod -R ug+rwX storage bootstrap/cache

USER www-data
RUN php artisan package:discover --ansi || true

EXPOSE 9000
ENTRYPOINT ["vw-entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------- Webserver (Caddy)
FROM caddy:2-alpine AS web
COPY docker/caddy/Caddyfile /etc/caddy/Caddyfile
COPY --from=app /var/www/html/public /srv/public
