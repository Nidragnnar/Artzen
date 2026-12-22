#!/bin/sh
# Produção: o serviço "php" (ARTZEN_SETUP=1) aplica as migrations e prepara o armazenamento;
# fila e agendador só montam os caches. O backend/.env é montado pelo compose (somente leitura).
set -e

cd /var/www/backend

if [ ! -f .env ]; then
    echo "[artzen] backend/.env não encontrado. Veja docs/publicar.md." >&2
    exit 1
fi

# Logs e caches ficam no volume de storage (dono www-data)
mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views storage/app/tmp
chown -R www-data:www-data storage

php artisan optimize --quiet

if [ "${ARTZEN_SETUP:-0}" = "1" ]; then
    rm -f /tmp/artzen-ready
    echo "[artzen] aguardando PostgreSQL"
    until pg_isready -h "${DB_HOST:-postgres}" -U "${DB_USERNAME:-artzen}" -q; do sleep 1; done

    php artisan migrate --force
    php artisan artzen:storage-setup
    chown -R www-data:www-data storage

    touch /tmp/artzen-ready
    echo "[artzen] pronto"
fi

exec "$@"
