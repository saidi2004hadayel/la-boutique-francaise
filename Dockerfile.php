# Image 1/2: PHP-FPM with your code baked in (replaces the bind mount ".:/var/www/symfony")
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock symfony.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

FROM php:8.3-fpm
RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip \
 && docker-php-ext-install intl pdo_mysql zip opcache \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/symfony
COPY --from=vendor /app /var/www/symfony
ENV APP_ENV=prod
RUN mkdir -p var/cache var/log \
 && APP_SECRET=build DATABASE_URL="mysql://u:p@127.0.0.1:3306/db" php bin/console cache:warmup --env=prod \
 && chown -R www-data:www-data var
EXPOSE 9000
CMD ["php-fpm"]
