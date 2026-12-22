# Imagem PHP de produção: código e dependências dentro da imagem (sem montar pastas do host)
FROM php:8.4-fpm-bookworm

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql redis intl bcmath gd zip opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Cliente do PostgreSQL na mesma versão do servidor (17): pg_dump/pg_restore das cópias de segurança
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates curl gnupg unzip \
    && install -d /usr/share/postgresql-common/pgdg \
    && curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc \
    && echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt bookworm-pgdg main" > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-17 \
    && apt-get purge -y gnupg && apt-get autoremove -y \
    && rm -rf /var/lib/apt/lists/*

COPY docker/prod/php.ini /usr/local/etc/php/conf.d/zz-artzen.ini
COPY docker/prod/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-artzen.conf
COPY docker/prod/php-entrypoint.sh /usr/local/bin/artzen-entrypoint
RUN chmod +x /usr/local/bin/artzen-entrypoint

WORKDIR /var/www/backend

# Dependências primeiro (camada reaproveitada quando só o código muda)
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY backend/ ./
RUN rm -f .env \
    && composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["artzen-entrypoint"]
CMD ["php-fpm"]
