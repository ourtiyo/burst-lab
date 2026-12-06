FROM php:8.3-fpm-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
        libjpeg62-turbo-dev libpng-dev libzip-dev unzip gettext-base libfcgi-bin \
    && docker-php-ext-configure gd --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql gd opcache pcntl zip \
    && pecl install redis && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && rm -f .env && chown -R www-data:www-data storage bootstrap/cache

COPY docker/php/templates/ /opt/lab/
COPY docker/php/entrypoint.sh /usr/local/bin/lab-entrypoint
RUN chmod +x /usr/local/bin/lab-entrypoint

ARG GIT_SHA=unknown
LABEL lab.git_sha=$GIT_SHA

ENTRYPOINT ["lab-entrypoint"]
CMD ["php-fpm"]
