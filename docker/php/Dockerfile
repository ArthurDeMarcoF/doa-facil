FROM composer:2 AS composer

FROM php:8.4-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY --chown=www-data:www-data bootstrap/cache/ ./bootstrap/cache/
COPY --chown=www-data:www-data storage/ ./storage/

RUN install -d -o www-data -g www-data vendor /var/www/.composer
