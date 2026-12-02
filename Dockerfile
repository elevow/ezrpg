# ezRPG web image: PHP + Apache.
#
# PHP_VERSION defaults to the modernization target (8.3). Until the PDO driver
# lands (#1) the engine still needs the removed mysql_* extension, so the legacy
# code only runs on PHP 5.6:  docker compose build --build-arg PHP_VERSION=5.6
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-apache

# PHP 5.6 images are based on Debian stretch, whose repos moved to archive.debian.org
# and whose signing keys have expired. The legacy image therefore installs packages
# WITHOUT signature checks. It is a temporary local-dev stopgap until #1 lands;
# never deploy a PHP 5.6 image.
RUN if grep -q stretch /etc/os-release; then \
        printf 'deb [trusted=yes] http://archive.debian.org/debian stretch main\n' > /etc/apt/sources.list; \
    fi

# Extensions: gd + freetype (captcha.php, bar.php), pdo_mysql/mysqli, and the
# legacy mysql extension on PHP 5.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libfreetype6-dev libjpeg-dev libpng-dev; \
    if php -r 'exit(PHP_VERSION_ID >= 70400 ? 0 : 1);'; then \
        docker-php-ext-configure gd --with-freetype --with-jpeg; \
    else \
        docker-php-ext-configure gd --with-freetype-dir=/usr --with-jpeg-dir=/usr --with-png-dir=/usr; \
    fi; \
    docker-php-ext-install -j"$(nproc)" gd pdo_mysql mysqli; \
    if php -r 'exit(PHP_MAJOR_VERSION < 7 ? 0 : 1);'; then docker-php-ext-install mysql; fi; \
    rm -rf /var/lib/apt/lists/*

# The game ships an .htaccess (rewrites, Options), so allow overrides.
RUN a2enmod rewrite \
    && sed -ri '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

ENV TZ=UTC
COPY docker/php.ini /usr/local/etc/php/conf.d/ezrpg.ini
COPY docker/entrypoint.sh /usr/local/bin/ezrpg-entrypoint
RUN chmod +x /usr/local/bin/ezrpg-entrypoint

COPY --chown=www-data:www-data . /var/www/html/

ENTRYPOINT ["ezrpg-entrypoint"]
CMD ["apache2-foreground"]
