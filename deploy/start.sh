#!/bin/sh
# Start the temporary test server (not for production):
#  1. apply migrations to its own database;
#  2. only when SEED_ON_FIRST_START=true and the database has no users yet:
#     run the existing initialization seeders (admin, categories) and load
#     the sample pincodes, so the site can be used without a shell;
#  3. when ADMIN_PASSWORD is set, give the seeded admin that password;
#  4. run the scheduler in the background and serve on Railway's $PORT.
set -e
php artisan config:clear
php artisan migrate --force

USERS=$(php artisan tinker --execute='echo \App\Models\User::query()->count();' 2>/dev/null | tail -n 1)
if [ "$SEED_ON_FIRST_START" = "true" ] && [ "$USERS" = "0" ]; then
  php artisan db:seed --force
  php artisan pincodes:import deploy/pincodes-sample.csv
fi

if [ -n "$ADMIN_PASSWORD" ]; then
  php artisan tinker --execute='$u = \App\Models\User::query()->where("email", "admin@zooneone.test")->first(); if ($u) { $u->password = getenv("ADMIN_PASSWORD"); $u->save(); echo "admin password set"; }'
fi

php artisan schedule:work > storage/logs/scheduler.log 2>&1 &
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
