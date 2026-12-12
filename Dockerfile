# Temporary test deployment (Railway or any Docker host). Not for production.
# PHP 8.3 with the extensions the app uses; no new Composer packages.
FROM php:8.3-cli

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libicu-dev \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo_mysql zip gd intl exif bcmath opcache \
 && rm -rf /var/lib/apt/lists/*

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
