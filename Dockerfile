# The whole app in one small container: Apache with PHP 8.3 on port 8080, as a normal user.
# Everything that must survive an update is in the volume /app/storage (and in the database).
FROM php:8.3-apache

# gd makes photos small, exif knows which side of a photo is up, tesseract reads prescriptions, pdo_mysql talks to MariaDB.
# OPcache is already on in this image.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libjpeg-dev libpng-dev libwebp-dev tesseract-ocr tesseract-ocr-ben unzip \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" exif gd pdo_mysql \
 && a2enmod headers rewrite \
 && rm -rf /var/lib/apt/lists/*

# The PHP packages first, without the test tools. This step is only repeated when composer.lock changes.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-cache --no-interaction

COPY . .
RUN cp docker/apache.conf /etc/apache2/sites-available/000-default.conf \
 && : > /etc/apache2/ports.conf \
 && cp docker/php.ini "$PHP_INI_DIR/conf.d/app.ini" \
 && mkdir -p storage bootstrap/cache \
 && php artisan package:discover \
 && find . ! -perm -a=r -exec chmod a+rX {} + \
 && chown -R www-data:www-data storage bootstrap/cache \
 && find / -xdev -perm /6000 -type f -exec chmod a-s {} +

# Settings that are the same everywhere. Secrets and addresses come from the server, never from this file.
ENV APP_NAME="MediSync" MAIL_FROM_NAME="MediSync" APP_ENV=production APP_DEBUG=false \
    DB_CONNECTION=mysql SESSION_DRIVER=file SESSION_LIFETIME=1440 SESSION_ENCRYPT=true SESSION_SECURE_COOKIE=true \
    CACHE_STORE=file QUEUE_CONNECTION=sync LOG_CHANNEL=stderr LOG_LEVEL=warning \
    VIEW_COMPILED_PATH=/app/bootstrap/cache/views \
    TRUSTED_PROXIES=10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,fc00::/7

USER www-data
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=60s \
  CMD ["curl", "-fsS", "-o", "/dev/null", "http://127.0.0.1:8080/up"]
CMD ["sh", "docker/start.sh"]
