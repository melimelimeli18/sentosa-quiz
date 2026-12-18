# Laravel on Vercel (container function). Guide: https://vercel.com/kb/guide/laravel-php-with-docker
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions pdo_pgsql intl zip gd bcmath opcache
WORKDIR /app

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist

# The CSS imports files from vendor/livewire/flux, so assets are built after Composer.
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

FROM vendor AS build
COPY . .
COPY --from=assets /app/public/build ./public/build
# Config is NOT cached here: Vercel injects the environment variables at runtime.
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs storage/app/public storage/app/private bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative \
    && php artisan event:cache \
    && php artisan view:cache \
    && php artisan filament:optimize

FROM base AS runtime
COPY --from=build --chown=www-data:www-data /app /app
COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy
# Secrets (APP_KEY, DB_*, RESEND_API_KEY) are set in Vercel, never here.
ENV PORT=80 \
    APP_NAME=SentosaQuiz \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=pgsql \
    CACHE_STORE=database \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    QUEUE_CONNECTION=sync \
    FILESYSTEM_DISK=local \
    VIEW_COMPILED_PATH=/tmp/views
USER www-data
# Laravel and Livewire write view files at runtime, so start from the prebuilt ones in /tmp.
CMD ["sh", "-c", "mkdir -p /tmp/views && cp -r /app/storage/framework/views/. /tmp/views/ && exec frankenphp run --config /etc/frankenphp/Caddyfile"]
