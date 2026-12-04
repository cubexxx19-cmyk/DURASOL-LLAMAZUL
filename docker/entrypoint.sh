#!/bin/sh
set -e
cd /var/www/html

# Puerto que asigna Render (por defecto 10000)
PORT="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# URL pública: Render la entrega en RENDER_EXTERNAL_URL
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
  export APP_URL="$RENDER_EXTERNAL_URL"
fi

# APP_KEY: acepta el formato de Laravel (base64:...) o cualquier texto secreto
if [ -z "$APP_KEY" ]; then
  echo "ERROR: falta la variable APP_KEY" >&2
  exit 1
fi
case "$APP_KEY" in
  base64:*) ;;
  *) APP_KEY="$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY"), true));')"; export APP_KEY ;;
esac

# Esperar a que la base de datos acepte conexiones
php artisan glp:esperar-bd

php artisan migrate --force
php artisan db:seed --force

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
