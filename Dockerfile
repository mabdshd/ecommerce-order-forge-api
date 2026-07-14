# syntax=docker/dockerfile:1.7

FROM php:8.5-fpm-alpine AS base

RUN apk add --no-cache \
        bash \
        curl \
        icu-libs \
        libcurl \
        libxml2 \
        libzip \
        oniguruma \
        su-exec \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        curl-dev \
        icu-dev \
        libxml2-dev \
        libzip-dev \
        linux-headers \
        oniguruma-dev \
    && docker-php-ext-install -j"$(nproc)" bcmath curl dom intl mbstring opcache pcntl pdo_mysql xml zip \
    && pecl install redis-6.3.0 \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/entrypoint.sh /usr/local/bin/orderforge-entrypoint

RUN addgroup -g 1000 app \
    && adduser -D -G app -u 1000 app \
    && chmod +x /usr/local/bin/orderforge-entrypoint

WORKDIR /var/www/html
ENTRYPOINT ["orderforge-entrypoint"]
CMD ["php-fpm", "-F"]

FROM base AS development
ENV APP_ENV=local COMPOSER_ALLOW_SUPERUSER=1
RUN apk add --no-cache git
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --chown=app:app . .
RUN composer install --no-interaction --prefer-dist --no-progress

FROM base AS vendor
ENV APP_ENV=production APP_DEBUG=false COMPOSER_ALLOW_SUPERUSER=1
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --chown=app:app composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts
COPY --chown=app:app . .
RUN composer dump-autoload --no-dev --classmap-authoritative --no-interaction

FROM base AS production
ENV APP_ENV=production APP_DEBUG=false
COPY --from=vendor --chown=app:app /var/www/html /var/www/html
RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R app:app storage bootstrap/cache
