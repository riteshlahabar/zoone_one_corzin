#!/bin/sh
# Start the temporary test server: apply migrations to its own database,
# run the scheduler (30-minute unpaid sweep, subscriptions, settlements)
# in the background, then serve on Railway's $PORT.
set -e
php artisan config:clear
php artisan migrate --force
php artisan schedule:work > storage/logs/scheduler.log 2>&1 &
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
