FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npx vite build

FROM serversideup/php:8.4-fpm-nginx

ENV PHP_OPCACHE_ENABLE=1

USER root
RUN install-php-extensions gd exif intl
# Runs schedule:work beside nginx/php-fpm, so keep the App service at one replica.
COPY --chmod=755 docker/s6/scheduler/ /etc/s6-overlay/s6-rc.d/scheduler/
RUN mkdir -p /etc/s6-overlay/user-bundles.d/user/contents.d && touch /etc/s6-overlay/user-bundles.d/user/contents.d/scheduler
USER www-data

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev

