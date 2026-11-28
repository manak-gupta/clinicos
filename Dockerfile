# syntax=docker/dockerfile:1
# One PHP image runs three roles (php-fpm, queue worker, scheduler); Caddy serves static files
# and passes PHP requests to php-fpm over FastCGI.

# 1. Frontend assets (Tailwind) -> public/build
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# 2. PHP dependencies, production only
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs

# 3. Application (php-fpm)
FROM php:8.4-fpm-alpine AS app
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql opcache pcntl bcmath
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-clinicos.ini

WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan package:discover --ansi \
    && rm /usr/bin/composer \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/clinicos-entrypoint
RUN chmod +x /usr/local/bin/clinicos-entrypoint
USER www-data
ENTRYPOINT ["clinicos-entrypoint"]
CMD ["php-fpm"]

# 4. Web server: Caddy with the public/ directory baked in
FROM caddy:2-alpine AS web
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY --from=app /var/www/html/public /var/www/html/public

# 5. Single container for free hosting (Render): FrankenPHP (Caddy + PHP in one process)
#    docker build --target render .   (used by render.yaml; see docs/DEPLOY-FREE.md)
FROM dunglas/frankenphp:1-php8.4-alpine AS render
RUN install-php-extensions pdo_pgsql pdo_mysql opcache pcntl bcmath \
    # The official image gives frankenphp a file capability (bind ports < 1024). Hosts that
    # forbid file capabilities, like Render, then can't exec it (exit 126). We listen on
    # $PORT (10000), so the capability isn't needed.
    && setcap -r /usr/local/bin/frankenphp
COPY docker/php.ini $PHP_INI_DIR/conf.d/zz-clinicos.ini

WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative \
    && php artisan package:discover --ansi \
    && rm /usr/bin/composer \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/Caddyfile.render /etc/frankenphp/Caddyfile.render
COPY --chmod=755 docker/render-start.sh /usr/local/bin/render-start
ENV LOG_CHANNEL=stderr
EXPOSE 10000
CMD ["render-start"]
