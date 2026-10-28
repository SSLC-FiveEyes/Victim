#!/bin/sh
set -eu
mkdir -p storage/logs storage/documents storage/sessions
chown -R www-data:www-data storage
php scripts/migrate.php
if [ "${AIRPORT_AUTO_SEED:-0}" = 1 ]; then
    php database/seed.php
    php database/seed_portal.php
    php database/seed_public.php
    php database/seed_catalog.php
    php database/seed_parking.php
fi
chown -R www-data:www-data storage
exec docker-php-entrypoint "$@"
