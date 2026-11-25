#!/usr/bin/env bash
# Despliegue en el VPS. Lo ejecuta GitHub Actions (.github/workflows/deploy.yml) después de bajar el código.
# Los estilos llegan ya compilados en public/build-new (se compilan en GitHub: el VPS no necesita Node).
set -euo pipefail

cd "$(dirname "$0")/.."

php artisan down --retry=30 || true
# Pase lo que pase, la web vuelve a estar en línea al terminar.
trap 'php artisan up' EXIT

composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Estilos y scripts compilados en GitHub Actions.
if [ -d public/build-new ]; then
    rm -rf public/build
    mv public/build-new public/build
fi

php artisan migrate --force

# Catálogo oficial: no duplica servicios ni pisa los activados/desactivados desde el panel.
php artisan db:seed --class=CatalogSeeder --force
# Permisos nuevos de cada rol: no pisa los roles ajustados desde el panel.
php artisan db:seed --class=RolesSeeder --force
php artisan permission:cache-reset

php artisan storage:link 2>/dev/null || true

php artisan optimize:clear
php artisan optimize

# Permisos de escritura para el servidor web.
sudo -n chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
sudo -n chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# Recarga PHP-FPM para limpiar OPcache (si el usuario tiene permiso; si no, no corta el deploy).
sudo -n systemctl reload php8.3-fpm 2>/dev/null || sudo -n service php8.3-fpm reload 2>/dev/null || true

echo "Deploy de IR Soluciones completado."
