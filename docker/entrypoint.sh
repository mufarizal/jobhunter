#!/bin/sh
set -e

cd /var/www/html

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views

php artisan config:cache
php artisan route:cache
php artisan migrate --force

php artisan queue:work --tries=3 --timeout=120 --sleep=3 > storage/logs/queue.log 2>&1 &
php artisan schedule:work > storage/logs/schedule.log 2>&1 &

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
