# WAYGO in a container. Optional: the XAMPP path in README.md stays the primary
# install. This file exists so the app can run with MySQL, cache and queue on any
# machine with Docker, including a small server later.
FROM php:8.3-apache

# Extensions the app needs: MySQL driver, images, zip, and intl for Arabic dates.
RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libonig-dev libicu-dev \
 && docker-php-ext-install pdo_mysql zip gd intl bcmath \
 && apt-get clean && rm -rf /var/lib/apt/lists/*

# Apache serves public/ directly and lets Laravel route the rest.
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && a2enmod rewrite headers

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Dependencies first, so a code change does not rebuild them.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
 && mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/waygo-entrypoint
RUN chmod +x /usr/local/bin/waygo-entrypoint

EXPOSE 80
ENTRYPOINT ["waygo-entrypoint"]
CMD ["apache2-foreground"]
