#!/bin/sh
set -e

PORT_TO_USE="${PORT:-8080}"
sed -i "s/__PORT__/${PORT_TO_USE}/g" /etc/nginx/http.d/default.conf

if [ -z "$APP_KEY" ]; then
    php artisan key:generate --force
fi

php artisan migrate --force
php artisan db:seed --class=DemoWorkspaceSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec /usr/bin/supervisord -c /etc/supervisord.conf
