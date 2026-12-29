#!/bin/sh
# Runs once at container start, before nginx and PHP-FPM.
set -e

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set. Generate one with: php artisan key:generate --show" >&2
    exit 1
fi

php "$APP_BASE_DIR/artisan" package:discover
php "$APP_BASE_DIR/artisan" migrate --force
php "$APP_BASE_DIR/artisan" optimize

# Only on a demo server. The seeder itself refuses to touch a database with data.
if [ "$DEMO_MODE" = "true" ]; then
    php "$APP_BASE_DIR/artisan" db:seed --force
fi
