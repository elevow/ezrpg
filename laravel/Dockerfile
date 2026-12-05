# ezRPG on Laravel: PHP + Apache. Built and run by the repo's docker-compose.yml
# (service "app"), next to the legacy game (service "web").
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-apache

# Extensions: gd + freetype (captcha and stat bar images, once ported),
# pdo_mysql, intl and zip. unzip lets Composer unpack package archives.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libfreetype6-dev libjpeg-dev libpng-dev libicu-dev libzip-dev unzip; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" gd intl pdo_mysql zip; \
    rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# The app lives in /var/www/app and only public/ is served. Keeping it out of
# /var/www/html means nothing else (.env, storage/) can be reached over HTTP.
ENV APP_DIR=/var/www/app
RUN a2enmod rewrite
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/ezrpg.ini
COPY docker/entrypoint.sh /usr/local/bin/ezrpg-app-entrypoint
RUN chmod +x /usr/local/bin/ezrpg-app-entrypoint

WORKDIR /var/www/app
COPY --chown=www-data:www-data . /var/www/app/
RUN composer install --no-dev --no-interaction --no-progress --no-scripts \
    && chown -R www-data:www-data vendor

ENTRYPOINT ["ezrpg-app-entrypoint"]
CMD ["apache2-foreground"]
