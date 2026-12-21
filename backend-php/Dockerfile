# ---- stage 1: composer dependencies ----
FROM composer:2 AS vendor
WORKDIR /app
COPY backend-php/composer.json backend-php/composer.lock* ./
RUN composer install --no-dev --prefer-dist --no-progress --no-interaction --no-scripts --no-autoloader

# ---- stage 2: runtime (Apache + PHP 8.3) ----
FROM php:8.3-apache
RUN a2enmod rewrite headers \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf \
 && sed -ri 's!<Directory /var/www/>!<Directory /var/www/html/public/>!' /etc/apache2/apache2.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!' /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY backend-php/ ./
COPY --from=vendor /usr/bin/composer /usr/bin/composer
RUN composer dump-autoload --no-dev --optimize --no-interaction \
 && mkdir -p storage /dataset \
 && chown -R www-data:www-data storage
COPY dataset/covertype_sample.csv /dataset/covertype_sample.csv
RUN echo 'memory_limit=512M' > /usr/local/etc/php/conf.d/memory.ini
ENV MODEL_DIR=/var/www/html/models DATASET_PATH=/dataset/covertype_sample.csv DB_PATH=/var/www/html/storage/app.sqlite
EXPOSE 80
HEALTHCHECK --interval=15s --timeout=5s --retries=5 CMD curl -fs http://localhost/api/health || exit 1
