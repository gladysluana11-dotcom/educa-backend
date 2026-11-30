#!/bin/sh
set -e
# Render inyecta PORT (por defecto 10000)
PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:clear
php artisan migrate --force
if [ "${RUN_SEED}" = "true" ]; then
  php artisan db:seed --force
fi
php artisan config:cache
php artisan route:cache

exec apache2-foreground
