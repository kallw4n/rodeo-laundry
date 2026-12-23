# Stage 1: Build frontend assets with Vite
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

# Stage 2: Lightweight PHP 8.3 CLI runtime (fits Reverhost 256 MB RAM free tier)
FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    libpq-dev \
    unzip \
    git \
    && docker-php-ext-install pdo_pgsql pgsql opcache bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build /var/www/html/public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 8080

# shortcut: PHP built-in server with 2 workers fits 256 MB RAM; upgrade to php-fpm + nginx if traffic grows beyond portfolio demo
CMD ["sh", "-c", "php artisan config:cache && php artisan route:cache && php artisan view:cache && exec env PHP_CLI_SERVER_WORKERS=2 php artisan serve --host=0.0.0.0 --port=${PORT:-8080}"]
