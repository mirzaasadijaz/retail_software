# 1. PHP dependencies (the CSS build scans Laravel's pagination views, so this comes first)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# 2. Front-end assets
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY --from=vendor /app ./
RUN npm run build

# 3. Runtime: nginx and PHP-FPM, unprivileged, with the MySQL and PostgreSQL drivers built in
FROM serversideup/php:8.3-fpm-nginx
COPY --from=vendor --chown=www-data:www-data /app ./
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --chmod=755 .docker/entrypoint.sh /etc/entrypoint.d/60-retail.sh

# Safe defaults. The platform supplies APP_KEY, APP_URL and DB_*.
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr PHP_OPCACHE_ENABLE=1 NGINX_LISTEN_IP_PROTOCOL=ipv4

EXPOSE 8080
