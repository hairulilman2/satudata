FROM php:8.4-fpm-alpine

# Ekstensi PHP yang umum dipakai Laravel
COPY --from=ghcr.io/mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql mbstring bcmath gd zip intl opcache pcntl exif

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Samakan user container dengan user host (hindari masalah izin file di Linux/WSL)
ARG UID=1000
ARG GID=1000
RUN apk add --no-cache shadow \
    && usermod -u ${UID} www-data && groupmod -g ${GID} www-data

USER www-data
