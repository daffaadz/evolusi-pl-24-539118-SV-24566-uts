# ==============================================================================
# STAGE 1: BUILDER
# Install PHP dependencies without development packages
# ==============================================================================
FROM composer:2.8.8 AS builder

WORKDIR /app

# Copy dependency specifications first for optimal layer caching
COPY composer.json composer.lock ./

# Install vendor packages without dev dependencies and without running scripts
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

# Copy application source code (filtered by .dockerignore)
COPY . .

# Generate production-optimized class autoloader
RUN composer dump-autoload --optimize


# ==============================================================================
# STAGE 2: RUNTIME (FrankenPHP Application Server on Alpine)
# Pinned small Alpine image running strictly as non-root user www-data
# ==============================================================================
FROM dunglas/frankenphp:1.13-php8.4-alpine AS runtime

# Patch Alpine OS packages and install production PHP extensions (pdo_sqlite is built-in)
RUN apk upgrade --no-cache && \
    install-php-extensions pdo_mysql zip bcmath && \
    rm -rf /var/cache/apk/*

WORKDIR /app

# Copy application and vendor directly with non-root ownership (no secret .env baked into image)
COPY --from=builder --chown=www-data:www-data /app /app

# Ensure writable runtime directories owned by www-data and strip unneeded cap_net_bind_service
# so FrankenPHP can execute on port 8000 under cap_drop: [ALL] and no-new-privileges:true
RUN setcap -r /usr/local/bin/frankenphp && \
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database /data /config && \
    chmod -R 775 storage bootstrap/cache database && \
    chown -R www-data:www-data storage bootstrap/cache database /data /config

# Run container process as non-root user
USER www-data

# Configure FrankenPHP to listen on unprivileged port 8000
ENV SERVER_NAME=":8000"

EXPOSE 8000

# Container Healthcheck targeting Laravel /up endpoint
HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=3 \
    CMD wget -q --spider http://127.0.0.1:8000/up || exit 1

# Run database migrations and start FrankenPHP Caddy server
CMD ["sh", "-c", "mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs && php artisan migrate --force && frankenphp run --config /etc/caddy/Caddyfile"]
