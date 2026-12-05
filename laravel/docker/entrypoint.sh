#!/bin/sh
# Prepare the Laravel app before Apache starts. Matters most in development,
# where the working copy is bind-mounted over the image's copy.
set -e
cd /var/www/app

# With a bind mount the image's vendor/ is hidden by the host checkout, so make
# sure the Composer packages match composer.lock (a quick no-op when they do).
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-interaction --no-progress --quiet --no-scripts
php artisan package:discover --quiet

# First start: create .env with a fresh APP_KEY. Settings passed in by
# docker-compose (DB_*, APP_URL, ...) are environment variables, which take
# precedence over .env.
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force --quiet
fi

# Laravel writes logs, sessions, cache and compiled views here.
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec docker-php-entrypoint "$@"
