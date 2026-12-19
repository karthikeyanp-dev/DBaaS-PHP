#!/bin/sh
# Prepares the host layout inside the container, then starts Apache (or whatever command was given).
#   /home/dbaas/dbaas/current.php        which release runs (docker/current.php)
#   /home/dbaas/dbaas/artisan            the launcher cron uses (deploy/artisan)
#   /home/dbaas/dbaas/releases/dev/      this project folder
#   /home/dbaas/dbaas/data/              .env and storage/ (.local/data on the developer computer)
#   /home/dbaas/public_html/             the document root (public/), with media/ and page-cache/ on Docker volumes
set -e

RELEASE=/home/dbaas/dbaas/releases/dev
DATA=/home/dbaas/dbaas/data
DOCROOT=/home/dbaas/public_html

for dir in app/private app/public framework/cache/data framework/sessions framework/views framework/testing logs; do
    mkdir -p "$DATA/storage/$dir"
done
mkdir -p "$DOCROOT/media" "$DOCROOT/page-cache"
chown -R www-data:www-data "$DATA/storage" "$DOCROOT/media" "$DOCROOT/page-cache" 2>/dev/null || true

if [ -f "$RELEASE/composer.json" ] && [ ! -f "$RELEASE/vendor/autoload.php" ]; then
    echo "dbaas: vendor/ is missing, running composer install"
    composer install --working-dir="$RELEASE" --no-interaction --no-progress
fi

if [ -f "$RELEASE/.env.example" ] && [ ! -f "$DATA/.env" ]; then
    echo "dbaas: no data/.env yet, copying .env.example and making a key"
    cp "$RELEASE/.env.example" "$DATA/.env"
    if [ -f "$RELEASE/vendor/autoload.php" ]; then
        php /home/dbaas/dbaas/artisan key:generate --force --no-interaction
    fi
fi

exec "$@"
