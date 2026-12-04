# syntax=docker/dockerfile:1
# Images for servers, and for trying the system on a PC with Docker (docs/SETUP.md).

FROM php:8.5-fpm-trixie AS base
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
# OPcache and mbstring are already part of the PHP 8.5 image.
RUN install-php-extensions pdo_mysql intl gd zip bcmath exif pcntl \
    && apt-get update \
    && apt-get install -y --no-install-recommends libfcgi-bin \
    && rm -rf /var/lib/apt/lists/*
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-jtmk.ini
COPY docker/php/fpm.conf /usr/local/etc/php-fpm.d/zz-jtmk.conf
WORKDIR /var/www/html

FROM base AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN mkdir -p bootstrap/cache storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize

# The frontend build calls Artisan to generate typed routes, so it needs PHP and Node together.
FROM vendor AS assets
COPY --from=node:24-trixie-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-trixie-slim /usr/local/lib/node_modules/npm /usr/local/lib/node_modules/npm
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && npm ci --no-audit --no-fund \
    && npm run build

FROM base AS app
COPY --from=vendor --chown=www-data:www-data /var/www/html ./
COPY --from=assets --chown=www-data:www-data /var/www/html/public ./public
COPY docker/php/entrypoint.sh /usr/local/bin/jtmk-entrypoint
RUN chmod +x /usr/local/bin/jtmk-entrypoint
USER www-data
ENTRYPOINT ["jtmk-entrypoint"]
CMD ["php-fpm"]

FROM nginxinc/nginx-unprivileged:stable-alpine AS web
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=assets /var/www/html/public /var/www/html/public

FROM caddy:2-alpine AS caddy
COPY docker/caddy/Caddyfile /etc/caddy/Caddyfile
RUN chown -R 1000:1000 /data /config
USER 1000:1000
