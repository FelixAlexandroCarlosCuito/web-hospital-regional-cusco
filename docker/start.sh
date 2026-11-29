#!/usr/bin/env bash
set -e

# Ajusta el puerto de escucha de Apache al valor inyectado por el entorno de despliegue
PUERTO="${PORT:-8080}"
sed -ri "s/^Listen [0-9]+/Listen ${PUERTO}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PUERTO}>/" /etc/apache2/sites-available/000-default.conf

# Asegura estructura y permisos de escritura incluso sobre volúmenes recién montados
mkdir -p /var/www/html/storage/app/public/novedades \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

php artisan storage:link --force
php artisan config:cache
php artisan view:cache
php artisan migrate --force

# Permite ejecutar los seeders una sola vez mediante variable de entorno controlada
if [ "${EJECUTAR_SEEDER:-false}" = "true" ]; then
    php artisan db:seed --force
fi

# Limpia cualquier MPM residual y fuerza exclusivamente mpm_prefork para evitar AH00534
rm -f /etc/apache2/mods-enabled/mpm_*.load /etc/apache2/mods-enabled/mpm_*.conf
ln -sf /etc/apache2/mods-available/mpm_prefork.load /etc/apache2/mods-enabled/mpm_prefork.load
ln -sf /etc/apache2/mods-available/mpm_prefork.conf /etc/apache2/mods-enabled/mpm_prefork.conf

exec apache2-foreground