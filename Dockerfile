FROM composer:2.8.12 AS composer

FROM php:8.4.13-apache-bookworm

ARG APP_UID=1000
ARG APP_GID=1000

ENV COMPOSER_HOME=/opt/composer \
    PATH="/opt/composer/vendor/bin:${PATH}" \
    XDEBUG_MODE=off

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        librdkafka-dev \
        libwebp-dev \
        libzip-dev \
        pkg-config \
        $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" bcmath exif gd intl mbstring opcache pcntl pdo_mysql zip \
    && pecl install apcu-5.1.27 redis-6.2.0 rdkafka-6.0.5 xdebug-3.4.1 \
    && docker-php-ext-enable apcu redis rdkafka xdebug \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/apache/ports.conf /etc/apache2/ports.conf
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

RUN composer global require --no-interaction --no-progress phpstan/phpstan:2.1.41 \
    && a2enmod headers rewrite \
    && groupmod --gid "${APP_GID}" www-data \
    && usermod --uid "${APP_UID}" --gid "${APP_GID}" www-data \
    && mkdir -p /var/run/apache2 /var/lock/apache2 /var/www/html \
    && chown -R www-data:www-data /opt/composer /var/run/apache2 /var/lock/apache2 /var/www/html

WORKDIR /var/www/html
USER www-data

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=3s --start-period=30s --retries=5 \
    CMD ["php", "-r", "$socket = @fsockopen('127.0.0.1', 8080); exit($socket === false ? 1 : 0);"]

CMD ["apache2-foreground"]