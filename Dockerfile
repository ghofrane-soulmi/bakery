# syntax=docker/dockerfile:1
#
# One image, four roles (web, queue, reverb, scheduler): see docker-compose.yml.

# --- PHP dependencies -------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

# --- Front-end assets -------------------------------------------------------
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY Modules ./Modules
COPY app ./app
# Tailwind scans Filament and pagination views from vendor.
COPY --from=vendor /app/vendor ./vendor

# Echo's connection settings are baked into the JS bundle at build time.
ARG VITE_APP_NAME="Atelier Dorée"
ARG VITE_REVERB_APP_KEY
ARG VITE_REVERB_HOST
ARG VITE_REVERB_PORT=443
ARG VITE_REVERB_SCHEME=https
ENV VITE_APP_NAME=$VITE_APP_NAME \
    VITE_REVERB_APP_KEY=$VITE_REVERB_APP_KEY \
    VITE_REVERB_HOST=$VITE_REVERB_HOST \
    VITE_REVERB_PORT=$VITE_REVERB_PORT \
    VITE_REVERB_SCHEME=$VITE_REVERB_SCHEME
RUN npm run build

# --- Runtime: FrankenPHP (Caddy + PHP, automatic HTTPS) ---------------------
FROM dunglas/frankenphp:1-php8.4 AS app

RUN install-php-extensions pdo_mysql pdo_pgsql intl zip gd bcmath gmp pcntl exif opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-app.ini

WORKDIR /app
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi \
    && chmod +x docker/entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

EXPOSE 80 443 443/udp
ENTRYPOINT ["docker/entrypoint.sh"]
CMD []
