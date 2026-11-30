FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git libzip-dev unzip libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev fonts-liberation \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql zip gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY app.ini /usr/local/etc/php/conf.d/r2.ini

WORKDIR /app
