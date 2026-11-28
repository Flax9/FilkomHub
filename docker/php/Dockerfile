# PHP-FPM 8.3 untuk FilkomHub (dipakai service app dan queue).
FROM php:8.3-fpm-alpine

# Ekstensi: PostgreSQL, Redis (phpredis), dan kebutuhan umum Laravel.
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql pgsql redis intl zip bcmath pcntl opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node untuk build aset Vite/Tailwind saat container start (lihat entrypoint).
RUN apk add --no-cache nodejs npm bash postgresql16-client

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-filkomhub.ini
COPY docker/php/entrypoint.sh /usr/local/bin/filkomhub-entrypoint
RUN chmod +x /usr/local/bin/filkomhub-entrypoint

WORKDIR /var/www/html

ENTRYPOINT ["filkomhub-entrypoint"]
CMD ["php-fpm"]
