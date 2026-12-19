#!/bin/sh
# Prepara o backend antes de iniciar o processo do contêiner.
# Só o serviço "php" executa a preparação (ARTZEN_SETUP=1); o worker apenas espera.
set -e

cd /var/www/backend

if [ "${ARTZEN_SETUP:-0}" = "1" ]; then
    rm -f /tmp/artzen-ready

    # Reinstala dependências quando o composer.lock muda
    lock_hash=$(sha1sum composer.lock | cut -d' ' -f1)
    if [ ! -f vendor/.lockhash ] || [ "$(cat vendor/.lockhash)" != "$lock_hash" ]; then
        echo "[setup] composer install"
        composer install --no-interaction --prefer-dist
        echo "$lock_hash" > vendor/.lockhash
    fi

    if [ ! -f .env ]; then
        echo "[setup] criando .env a partir de .env.example"
        cp .env.example .env
    fi
    if ! grep -q '^APP_KEY=base64:' .env; then
        php artisan key:generate --force
    fi

    echo "[setup] aguardando PostgreSQL"
    until pg_isready -h "${DB_HOST:-postgres}" -U "${DB_USERNAME:-artzen}" -q; do sleep 1; done

    php artisan migrate --force
    php artisan artzen:storage-setup

    # O php-fpm roda como www-data: sem isso, erros não chegam ao log (comandos do setup rodam como root)
    chown -R www-data:www-data storage bootstrap/cache

    touch /tmp/artzen-ready
    echo "[setup] pronto"
else
    echo "[worker] aguardando preparação do serviço php"
    until [ -f vendor/.lockhash ] && [ -f .env ]; do sleep 2; done
fi

exec "$@"
