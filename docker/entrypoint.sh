#!/bin/sh
set -e

cd /var/www/html

# При первом запуске копируем пример окружения.
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Генерируем APP_KEY один раз (если в .env его ещё нет и не задан извне).
if [ -z "$APP_KEY" ] && ! grep -qE '^APP_KEY=base64:.+' .env; then
    php artisan key:generate --force --ansi
fi

# Миграции + идемпотентные сиды (пользователи, правила, диалоги, анализ).
php artisan migrate --seed --force

exec php-fpm
