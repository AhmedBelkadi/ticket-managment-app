#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
  cp .env.example .env
fi

# Docker network: talk to the mysql service
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=mysql/' .env
sed -i 's/^DB_HOST=.*/DB_HOST=mysql/' .env
sed -i 's/^# DB_HOST=.*/DB_HOST=mysql/' .env
sed -i 's/^DB_PORT=.*/DB_PORT=3306/' .env
sed -i 's/^# DB_PORT=.*/DB_PORT=3306/' .env
sed -i 's/^DB_DATABASE=.*/DB_DATABASE=ticket_management/' .env
sed -i 's/^# DB_DATABASE=.*/DB_DATABASE=ticket_management/' .env
sed -i 's/^DB_USERNAME=.*/DB_USERNAME=ticket/' .env
sed -i 's/^# DB_USERNAME=.*/DB_USERNAME=ticket/' .env
sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=secret/' .env
sed -i 's/^# DB_PASSWORD=.*/DB_PASSWORD=secret/' .env
sed -i 's|^APP_URL=.*|APP_URL=http://localhost:8080|' .env

if [ ! -d vendor ]; then
  composer install --no-interaction --prefer-dist --optimize-autoloader
fi

php artisan key:generate --force --no-interaction || true

# Wait for MySQL
echo "Waiting for MySQL..."
i=0
until php -r "try { new PDO('mysql:host=mysql;port=3306;dbname=ticket_management', 'ticket', 'secret'); exit(0);} catch (Exception \$e) { exit(1);}"; do
  i=$((i + 1))
  if [ "$i" -gt 60 ]; then
    echo "MySQL did not become ready in time."
    exit 1
  fi
  sleep 2
done

php artisan migrate --force --no-interaction
if [ "${SEED_ON_START:-true}" = "true" ]; then
  php artisan db:seed --force --no-interaction || true
fi

php artisan storage:link --no-interaction 2>/dev/null || true
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

exec "$@"
