# ---------------------------------------------------------------
# Сборка фронтенда (Vite)
# ---------------------------------------------------------------
FROM node:22-alpine AS frontend

WORKDIR /build

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# ---------------------------------------------------------------
# PHP-приложение (php-fpm)
# ---------------------------------------------------------------
FROM php:8.4-fpm AS app

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        libpq-dev \
        libsqlite3-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql pdo_sqlite opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Сначала только манифесты — кэшируем слой vendor до изменения кода.
COPY composer.json composer.lock ./
RUN composer install \
    --no-scripts \
    --no-autoloader \
    --prefer-dist

COPY . .

# Ассеты собраны на первом этапе.
COPY --from=frontend /build/public/build ./public/build

RUN composer dump-autoload --optimize \
    && chmod +x docker/entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/php/app.ini /usr/local/etc/php/conf.d/zz-app.ini

EXPOSE 9000

ENTRYPOINT ["docker/entrypoint.sh"]

# ---------------------------------------------------------------
# Nginx (статика + проксирование PHP в app)
# ---------------------------------------------------------------
FROM nginx:1.27-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public

EXPOSE 80
