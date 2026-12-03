#!/bin/sh
set -e
composer install --no-interaction
php artisan migrate --force
# Reload application code for each job during local development.
php artisan queue:listen --sleep=2 --tries=1 &
php artisan schedule:work &
php artisan serve --host=0.0.0.0 --port=8000 --no-reload
