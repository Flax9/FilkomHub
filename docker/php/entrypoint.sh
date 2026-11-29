#!/usr/bin/env bash
# Menyiapkan aplikasi sekali saat container `app` start, agar `docker compose up` langsung jalan.
# Container lain (queue) memakai ROLE=worker dan hanya menunggu persiapan selesai.
set -euo pipefail

cd /var/www/html

if [ "${ROLE:-app}" = "worker" ]; then
    until [ -f storage/framework/.ready ]; do
        echo "[worker] menunggu container app selesai menyiapkan aplikasi..."
        sleep 3
    done
    exec "$@"
fi

rm -f storage/framework/.ready

[ -f .env ] || cp .env.example .env

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --prefer-dist
fi

if ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force
fi

if [ ! -f public/build/manifest.json ]; then
    npm ci --no-audit --no-fund
    npm run build
fi

php artisan package:discover --ansi
php artisan migrate --force --seed
[ -L public/storage ] || php artisan storage:link   # unggahan (mis. foto laporan kerusakan)

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
touch storage/framework/.ready

exec "$@"
