# Dockerfile for Laravel Octane (RoadRunner) — production-ready and dev-friendly
# Installs composer, PHP extensions (including Postgres), Opcache, and Octane + RoadRunner binary
ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-cli AS base

# Set working directory
WORKDIR /var/www/html

# Install system dependencies and PHP extensions required by Laravel
RUN apt-get update \
  && apt-get install -y --no-install-recommends \
    build-essential \
    git \
    curl \
    ca-certificates \
    zip \
    unzip \
    libpq-dev \
    libzip-dev \
    libonig-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    ffmpeg \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install pdo_pgsql mbstring exif pcntl bcmath zip gd sockets \
  && pecl install redis \
  && docker-php-ext-enable redis \
  && apt-get clean \
  && rm -rf /var/lib/apt/lists/*

# Enable and tune Opcache for production by default; can be overridden at runtime
RUN docker-php-ext-install opcache \
 && { \
  echo 'opcache.enable=1'; \
  echo 'opcache.enable_cli=1'; \
  echo 'opcache.jit=1235'; \
  echo 'opcache.jit_buffer_size=128M'; \
  echo 'opcache.memory_consumption=256'; \
  echo 'opcache.interned_strings_buffer=32'; \
  echo 'opcache.max_accelerated_files=20000'; \
  echo 'opcache.validate_timestamps=1'; \
  echo 'opcache.revalidate_freq=0'; \
 } > /usr/local/etc/php/conf.d/opcache.ini

# Provide composer binary from the official composer image
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Copy entrypoint early to avoid invalidating cache on app changes
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Copy application code first
COPY . /var/www/html

# Install composer dependencies after copying all files
ARG APP_ENV=production
RUN if [ -f composer.lock ]; then \
      if [ "$APP_ENV" = "production" ]; then \
        composer install --no-dev --classmap-authoritative --optimize-autoloader --no-interaction --no-progress; \
      else \
        composer install --no-interaction --no-progress; \
      fi; \
    else \
      composer install --no-interaction --no-progress; \
    fi

# Generate application key
RUN php artisan key:generate --force --no-interaction || true

# Ensure storage and cache exist and are writable by the www-data user
RUN mkdir -p /var/www/html/storage /var/www/html/bootstrap/cache \
  && chown -R www-data:www-data /var/www/html \
  && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache || true

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php", "artisan", "octane:start", "--server=roadrunner", "--host=0.0.0.0", "--port=8002", "--workers=auto", "--max-requests=1000"]
