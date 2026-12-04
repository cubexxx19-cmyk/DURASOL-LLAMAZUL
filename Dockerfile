# Servidor Apache + PHP 8.3 (Composer se ejecuta con la misma versión de PHP)
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip git \
    && docker-php-ext-install pdo_pgsql pdo_mysql opcache \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite headers

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-glp.ini

WORKDIR /var/www/html

# Dependencias primero (aprovecha la caché de Docker)
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

# Código de la aplicación
COPY . .
RUN mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs bootstrap/cache \
    && rm -f .env bootstrap/cache/*.php \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && chmod +x docker/entrypoint.sh \
    && cp docker/entrypoint.sh /usr/local/bin/glp-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000
CMD ["glp-entrypoint"]
