# ezRPG web image: PHP + Apache.
#
# PHP_VERSION defaults to the modernization target (8.3). The game needs PHP 7.4
# or newer (Smarty 5), and until the bundled HTML Purifier is upgraded (#3) it
# only runs on PHP 7.4:
#   docker compose build --build-arg PHP_VERSION=7.4
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-apache

# PHP 7.4 images are based on Debian 11 (bullseye), which is end-of-life and has
# moved to archive.debian.org. Packages are still signature-checked, but they get
# no more security updates: use PHP 7.4 for local development only.
RUN if grep -q bullseye /etc/os-release; then \
        rm -f /etc/apt/sources.list.d/*; \
        printf 'deb http://archive.debian.org/debian bullseye main\ndeb http://archive.debian.org/debian-security bullseye-security main\n' > /etc/apt/sources.list; \
    fi

# Extensions: gd + freetype (captcha.php, bar.php) and pdo_mysql. unzip lets
# Composer unpack package archives.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libfreetype6-dev libjpeg-dev libpng-dev unzip; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" gd pdo_mysql; \
    rm -rf /var/lib/apt/lists/*

# Composer installs the third-party libraries listed in composer.json.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# The game ships an .htaccess (rewrites, Options), so allow overrides.
RUN a2enmod rewrite \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

ENV TZ=UTC
COPY docker/php.ini /usr/local/etc/php/conf.d/ezrpg.ini
COPY docker/entrypoint.sh /usr/local/bin/ezrpg-entrypoint
RUN chmod +x /usr/local/bin/ezrpg-entrypoint

COPY --chown=www-data:www-data . /var/www/html/
RUN cd /var/www/html \
    && composer install --no-dev --no-interaction --no-progress \
    && chown -R www-data:www-data vendor

ENTRYPOINT ["ezrpg-entrypoint"]
CMD ["apache2-foreground"]
