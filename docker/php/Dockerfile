# Imagem PHP do backend (desenvolvimento)
FROM php:8.4-fpm-bookworm

# Instalador de extensões (mantido pela comunidade, usado amplamente)
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql redis intl bcmath gd zip opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip postgresql-client \
    && rm -rf /var/lib/apt/lists/*

COPY php.ini /usr/local/etc/php/conf.d/zz-artzen.ini
COPY fpm-pool.conf /usr/local/etc/php-fpm.d/zz-artzen.conf
COPY entrypoint.sh /usr/local/bin/artzen-entrypoint
RUN chmod +x /usr/local/bin/artzen-entrypoint

WORKDIR /var/www/backend

ENTRYPOINT ["artzen-entrypoint"]
CMD ["php-fpm"]
