FROM composer:2 AS composer-deps

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader

FROM node:22-alpine AS frontend-builder

WORKDIR /app

COPY package.json package-lock.json ./

RUN npm ci

COPY resources ./resources
COPY public ./public
COPY lang ./lang
COPY vite.config.js package.json tailwind.config.js tailwind.config.cjs ./

RUN npm run build

FROM php:8.3-fpm-alpine AS app-runtime

WORKDIR /var/www/html

RUN apk add --no-cache \
        bash \
        icu-dev \
        oniguruma-dev \
    && docker-php-ext-install \
        bcmath \
        intl \
        mbstring \
        pdo_mysql \
    && rm -rf /var/cache/apk/*

COPY . .
COPY --from=composer-deps /app/vendor ./vendor
COPY --from=frontend-builder /app/public/build ./public/build
COPY deploy/scripts/app-entrypoint.sh /usr/local/bin/app-entrypoint

RUN chmod +x /usr/local/bin/app-entrypoint \
    && mkdir -p \
        bootstrap/cache \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data storage bootstrap/cache

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm", "-F"]

FROM caddy:2.8-alpine AS caddy-runtime

WORKDIR /var/www/html

RUN apk add --no-cache curl

COPY public ./public
COPY --from=frontend-builder /app/public/build ./public/build
COPY deploy/caddy/Caddyfile /etc/caddy/Caddyfile.template
COPY deploy/scripts/caddy-entrypoint.sh /usr/local/bin/caddy-entrypoint

RUN mkdir -p /var/www/html/storage/app/public \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chmod +x /usr/local/bin/caddy-entrypoint

ENTRYPOINT ["caddy-entrypoint"]
CMD ["caddy", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
