# ==========================================
# Stage 1: Build Frontend Assets (Vite + Tailwind)
# ==========================================
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources/ resources/
COPY public/ public/
RUN npm run build

# ==========================================
# Stage 2: Install Composer Dependencies
# ==========================================
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-reqs

# ==========================================
# Stage 3: Production Runtime (FrankenPHP + Caddy + Supervisor)
# ==========================================
FROM dunglas/frankenphp:1-php8.3-alpine AS runtime

# FrankenPHP / Caddy runtime configuration
ENV SERVER_NAME=:80
ENV XDG_CONFIG_HOME=/var/www/html/config
ENV XDG_DATA_HOME=/var/www/html/data

# Install system utilities & supervisor
RUN apk add --no-cache \
    supervisor \
    curl \
    dcron

# Install PHP extensions required by eQMS
RUN install-php-extensions \
    pdo_mysql \
    redis \
    zip \
    gd \
    bcmath \
    opcache \
    intl \
    pcntl \
    mbstring

# Copy Caddyfile, PHP configuration, and Supervisor configuration
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/php.ini $PHP_INI_DIR/conf.d/99-eqms.ini
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . .

# Copy pre-built vendor dependencies from Stage 2
COPY --from=vendor /app/vendor ./vendor

# Copy pre-compiled Vite assets from Stage 1
COPY --from=frontend /app/public/build ./public/build

# Setup storage, cache, and Caddy data permissions
RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/app/public \
        storage/logs \
        bootstrap/cache \
        config \
        data \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/config /var/www/html/data \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Expose HTTP port
EXPOSE 80

# Health check using Laravel /up endpoint
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://localhost/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
