FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
        git \
        curl \
        libzip-dev \
        zip \
        unzip \
        oniguruma-dev \
        icu-dev \
    && docker-php-ext-install pdo_mysql mbstring zip bcmath intl opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
