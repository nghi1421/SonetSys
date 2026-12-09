#!/bin/sh
set -e

export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost}}"

php artisan storage:link

if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
    php artisan migrate:fresh --force
    SEED_DEMO_DATA=false php artisan db:seed --force
    APP_CONFIG_CACHE=/tmp/demo-seed-config.php BROADCAST_CONNECTION=log \
        php artisan db:seed --class='Database\Seeders\DemoDataSeeder' --force &
else
    php artisan migrate --force
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache

php artisan schedule:work &

exec php artisan serve --host 0.0.0.0 --port "${PORT:-10000}"
