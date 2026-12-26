# Stage 1: Composer - Install PHP dependencies
FROM composer:2 AS composer
WORKDIR /app
COPY database/ database/
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-plugins --no-scripts --prefer-dist --ignore-platform-reqs

# Stage 2: NPM - Build frontend assets (Node 22 LTS)
FROM node:22-alpine AS npm
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=composer /app/vendor/ ./vendor/
RUN npm run build

# Stage 3: Final Application Image (PHP 8.4 + OPcache + phpredis)
FROM php:8.4-fpm-alpine AS app
WORKDIR /var/www/html

# Install system dependencies
RUN apk add --no-cache \
    nginx \
    supervisor \
    curl \
    icu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libwebp-dev \
    zlib-dev \
    $PHPIZE_DEPS

# Install PHP extensions (including OPcache & phpredis)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
    gd \
    zip \
    pdo \
    pdo_mysql \
    exif \
    pcntl \
    intl \
    opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Copy custom PHP configuration (max_input_vars, memory limits, etc.)
COPY .docker/php.ini /usr/local/etc/php/conf.d/99-custom.ini

# Copy application files first, then built vendor & Vite assets so compiled files always win
COPY . /var/www/html
COPY --from=composer /app/vendor/ /var/www/html/vendor/
COPY --from=npm /app/public/build/ /var/www/html/public/build/

# Set up permissions, stage GeoIP databases outside storage volume, and prepare entrypoint
COPY .docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN mkdir -p /usr/local/share/geoip \
    && cp -f /var/www/html/storage/app/private/geoip/*.mmdb /usr/local/share/geoip/ 2>/dev/null || true \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && php /var/www/html/artisan storage:link || true \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Configure Nginx
COPY .docker/nginx.conf /etc/nginx/nginx.conf

# Configure Supervisor
COPY .docker/supervisord.conf /etc/supervisord.conf

# Expose port 80 for Nginx
EXPOSE 80

# Run migrations/caches via entrypoint then launch Supervisor (Nginx + PHP-FPM + Queue + Scheduler)
CMD ["/usr/local/bin/entrypoint.sh"]
