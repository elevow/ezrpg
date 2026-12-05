#!/bin/sh
# Make sure the paths the engine writes to are writable by Apache. This matters
# most with a bind mount, where ownership comes from the host.
set -e
cd /var/www/html

mkdir -p smarty/templates_c
chown www-data:www-data smarty/templates_c 2>/dev/null || true
chmod u+rwx smarty/templates_c 2>/dev/null || true

# With a bind mount the image's vendor/ is hidden by the host checkout, so make
# sure the Composer packages are installed and match composer.lock. When they
# already match this is a quick no-op.
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --no-progress --quiet

# The installer writes config.php into the web root and install/lock when done.
if [ ! -f config.php ]; then
    chown www-data:www-data . 2>/dev/null || true
fi
if [ ! -f install/lock ]; then
    chown www-data:www-data install 2>/dev/null || true
fi

exec docker-php-entrypoint "$@"
