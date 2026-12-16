# Temporary test deployment (Railway or any Docker host). Not for production.
# PHP 8.3 with the extensions the app uses; no new Composer packages.
FROM php:8.3-cli

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libicu-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
 && docker-php-ext-install pdo_mysql zip gd intl exif bcmath opcache \
 && rm -rf /var/lib/apt/lists/*

# Phone photos: up to 10 MB each, eight in one request (PHP's default is 2 MB).
RUN printf 'upload_max_filesize=12M\npost_max_size=100M\nmemory_limit=256M\nmax_execution_time=120\n' > /usr/local/etc/php/conf.d/uploads.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chmod -R ug+rwX storage bootstrap/cache

# Safe production defaults; a Railway variable of the same name overrides them.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_LEVEL=warning \
    SESSION_SECURE_COOKIE=true \
    TRUSTED_PROXIES=*

EXPOSE 8080
CMD ["sh", "deploy/start.sh"]
