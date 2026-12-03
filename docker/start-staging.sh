#!/bin/sh
set -e
php artisan migrate --force
php artisan queue:work --sleep=2 --tries=1 &
php artisan schedule:work &
php artisan serve --host=0.0.0.0 --port=80 --no-reload
