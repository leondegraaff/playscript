# syntax=docker/dockerfile:1

FROM php:8.4-apache-bookworm AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends chromium ffmpeg libpq-dev unzip \
    && docker-php-ext-install -j"$(nproc)" pcntl pdo_mysql pdo_pgsql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /app

FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY . .
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize

# The routes for the frontend come out of the backend, so this needs both.
FROM base AS assets
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app ./
RUN npm run build

FROM base
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr CHROMIUM_SANDBOX=false HOME=/tmp
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint
RUN chmod +x /usr/local/bin/app-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache
VOLUME /app/storage
ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
EXPOSE 80
