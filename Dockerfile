FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libicu-dev libpq-dev \
    && docker-php-ext-install -j$(nproc) intl pgsql pdo_pgsql \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j1 gd zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/99-tiketin.ini
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

WORKDIR /var/www/html
EXPOSE 80

CMD ["sh", "-c", "mkdir -p /var/www/html/writable/cache /var/www/html/writable/logs /var/www/html/writable/session /var/www/html/writable/debugbar /var/www/html/writable/uploads /var/www/html/public/uploads/posters && chown -R www-data:www-data /var/www/html/writable /var/www/html/public/uploads/posters && chmod -R 775 /var/www/html/writable /var/www/html/public/uploads/posters && if [ ! -f /var/www/html/vendor/autoload.php ]; then echo '[TIKETIN] Bootstrapping vendor volume from composer.lock...' && php -d memory_limit=256M /usr/bin/composer install --no-interaction --prefer-dist; fi && exec apache2-foreground"]
