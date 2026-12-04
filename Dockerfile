FROM composer:2.8.12 AS composer
FROM node:24.8.0-alpine3.22 AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY resources ./resources
COPY vite.config.js ./
RUN npm run build

FROM php:8.4.12-fpm-alpine3.22 AS app
RUN apk add --no-cache clamav-clamdscan libpng-dev libjpeg-turbo-dev freetype-dev postgresql-dev icu-dev oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql gd intl opcache pcntl
WORKDIR /var/www/html
COPY --from=composer /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts
COPY . .
COPY docker/clamd-client.conf /etc/clamav/clamd-client.conf
COPY docker/security.ini /usr/local/etc/php/conf.d/99-security.ini
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm"]

FROM nginx:1.28.0-alpine3.21 AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build
