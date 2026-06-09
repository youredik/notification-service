# syntax=docker/dockerfile:1

FROM php:8.4-fpm-alpine AS app

# --- PHP extensions ---------------------------------------------------------
# pdo_pgsql: PostgreSQL · pcntl: queue worker signals · bcmath/sockets: support
# (Redis uses predis — pure PHP — and RabbitMQ uses php-amqplib — pure PHP — so
#  no C extensions are required for either.)
# shellcheck disable=SC2086  # $PHPIZE_DEPS must word-split into multiple packages
# ext-sockets is required by php-amqplib; linux-headers lets it compile on Alpine.
RUN apk add --no-cache bash postgresql-libs \
    && apk add --no-cache --virtual .build-deps postgresql-dev linux-headers $PHPIZE_DEPS \
    && docker-php-ext-install pdo_pgsql pcntl bcmath sockets opcache \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first so this layer is cached unless composer files change.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

# Application code.
COPY . .
RUN composer dump-autoload --optimize --no-scripts \
    && chown -R www-data:www-data storage bootstrap/cache

# Run as a non-root user (least privilege). storage/ and bootstrap/cache are
# writable by www-data; everything else is read-only to the process.
USER www-data

EXPOSE 9000

CMD ["php-fpm"]
