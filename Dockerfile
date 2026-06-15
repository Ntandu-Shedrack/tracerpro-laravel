# ==========================================
# Stage 1: Build the Next.js frontend
# ==========================================
FROM node:20-slim AS frontend-builder
WORKDIR /app
RUN npm install -g pnpm
COPY tracerpro-new/package.json tracerpro-new/pnpm-lock.yaml ./
RUN pnpm install --frozen-lockfile
COPY tracerpro-new/ ./
ENV NEXT_TELEMETRY_DISABLED=1
RUN pnpm build

# ==========================================
# Stage 2: Build Laravel backend dependencies
# ==========================================
FROM php:8.4-cli AS backend-builder
WORKDIR /app
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y git unzip libpq-dev && rm -rf /var/lib/apt/lists/*
COPY tracepro-laravel/composer.json tracepro-laravel/composer.lock ./
RUN composer install --prefer-dist --no-scripts --no-autoloader
COPY tracepro-laravel/ ./
RUN rm -f bootstrap/cache/*.php && composer dump-autoload --no-dev --optimize

# ==========================================
# Stage 3: Final Production Image
# ==========================================
FROM php:8.4-fpm AS runtime
WORKDIR /var/www/html

# Install Nginx, Supervisor, Curl, gnupg, Postgres dev libs
RUN apt-get update && apt-get install -y \
    nginx \
    supervisor \
    curl \
    gnupg \
    libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# Install Node.js runtime for Next.js server
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

# Install PHP pgsql extensions and bcmath for Laravel
RUN docker-php-ext-install pdo pdo_pgsql pgsql bcmath

# Copy backend codebase
COPY --from=backend-builder /app /var/www/html/backend
RUN chown -R www-data:www-data /var/www/html/backend/storage /var/www/html/backend/bootstrap/cache

# Copy frontend standalone files and assets
COPY --from=frontend-builder /app/.next/standalone /var/www/html/frontend
COPY --from=frontend-builder /app/public /var/www/html/frontend/public
COPY --from=frontend-builder /app/.next/static /var/www/html/frontend/.next/static

# Copy docker setup configurations
COPY tracepro-laravel/docker/nginx.conf /etc/nginx/sites-available/default
COPY tracepro-laravel/docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY tracepro-laravel/docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
