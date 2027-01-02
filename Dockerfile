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
USER www-data

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

COPY --chown=www-data:www-data . .
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev

# One image serves both the web and the schedule:work service, so pass if either is alive.
HEALTHCHECK --start-period=60s --interval=10s --timeout=3s --retries=3 \
    CMD healthcheck-schedule || curl --silent --fail http://localhost:8080/healthcheck || exit 1
