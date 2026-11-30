# syntax=docker/dockerfile:1
# ONE Dockerfile, two images (built with --target php and --target nginx).
# It adapts to your repo: Webpack Encore, AssetMapper, EasyAdmin bundles, missing composer.lock...

############ 1. PHP dependencies (+ AWS SDK for DynamoDB sessions if not already required)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* symfony.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
# AWS SDK is added AFTER the project files are copied, so composer.json and composer.lock stay consistent with vendor/
RUN grep -q '"aws/aws-sdk-php"' composer.json || composer require "aws/aws-sdk-php:^3" --update-no-dev --no-scripts --prefer-dist --no-interaction --ignore-platform-reqs
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts

############ 2. Front-end build (only if the project uses Webpack Encore)
FROM node:20-alpine AS assets
WORKDIR /app
COPY --from=vendor /app /app
RUN if [ -f webpack.config.js ] && [ -f package.json ]; then \
      (npm ci || npm install) && npm run build; \
    else echo "No Webpack Encore detected: skipping front-end build"; fi

############ 3. PHP-FPM image
FROM php:8.4-fpm AS php
RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip libpng-dev libjpeg-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install -j"$(nproc)" intl pdo_mysql zip opcache gd \
 && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/symfony
COPY --from=vendor /app /var/www/symfony
COPY --from=assets /app/public /var/www/symfony/public
ENV APP_ENV=prod APP_DEBUG=0
# Fail the BUILD (not the website) if the AWS SDK is missing from the autoloader
RUN php -r 'require "vendor/autoload.php"; exit(class_exists("Aws\\DynamoDb\\SessionHandler") ? 0 : 1);' || (echo "ERROR: aws/aws-sdk-php missing from vendor/" && ls vendor | head -50 && exit 1)
# Dummy values only for the build; real ones come from Kubernetes secrets at runtime.
RUN mkdir -p var/cache var/log public \
 && export APP_SECRET=build DATABASE_URL="mysql://u:p@127.0.0.1:3306/db?serverVersion=8.4" \
 && (php bin/console assets:install public --env=prod || echo "WARN: assets:install failed (EasyAdmin/bundles assets may be missing)") \
 && ( [ ! -f importmap.php ] || ( php bin/console importmap:install --env=prod && php bin/console asset-map:compile --env=prod ) || echo "WARN: importmap/asset-map failed (JS/CSS may be missing)" ) \
 && (php bin/console cache:warmup --env=prod || echo "WARN: cache warmup failed, cache will be built on first request") \
 && chown -R www-data:www-data var public
EXPOSE 9000
CMD ["php-fpm"]

############ 4. nginx image: static files copied from the PHP image, so bundles/build assets are included
FROM nginx:alpine AS nginx
COPY docker/nginx.k8s.conf /etc/nginx/conf.d/default.conf
COPY --from=php /var/www/symfony/public /var/www/symfony/public
