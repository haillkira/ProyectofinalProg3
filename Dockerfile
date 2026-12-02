FROM php:8.2-apache AS base
RUN apt-get update && apt-get install -y --no-install-recommends libonig-dev libxml2-dev libzip-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install pdo_mysql mbstring dom zip gd exif \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY docker/php.ini /usr/local/etc/php/conf.d/cms.ini

FROM base AS cms
WORKDIR /var/www/html
COPY app ./app
COPY config ./config
COPY public ./public
COPY database ./database
COPY scripts ./scripts
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN mkdir -p /var/www/html/storage/property-images \
    && chown -R www-data:www-data /var/www/html

FROM base AS laravel-build
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY laravel/composer.json laravel/composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader
COPY laravel/ .
RUN composer dump-autoload --no-dev --optimize \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
FROM laravel-build AS laravel
