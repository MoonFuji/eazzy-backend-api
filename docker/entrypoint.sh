#!/usr/bin/env bash
set -e

# If vendor is missing, install PHP dependencies
if [ -f composer.json ] && [ ! -d vendor ]; then
  echo "Installing composer dependencies..."
  composer install --no-interaction --prefer-dist || true
fi

# Copy example env into .env and generate key on first start (safe for dev)
if [ ! -f .env ]; then
  if [ -f .env.example ]; then
    cp .env.example .env
  else
    # Create basic .env file if .env.example doesn't exist
    cat > .env << EOF
APP_NAME=Laravel
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=UTC
APP_URL=http://localhost

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=eazzy_backend
DB_USERNAME=postgres
DB_PASSWORD=password

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false

CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=log
EOF
  fi
  php artisan key:generate --ansi --force || true
fi

# Ensure storage and cache are writable by the webserver
chown -R www-data:www-data storage bootstrap/cache || true
chmod -R 775 storage bootstrap/cache || true

# Optimize caches if artisan exists
if [ -f artisan ]; then
  php artisan config:cache || true
  php artisan route:cache || true
  php artisan view:cache || true

  # Check database connection and auto-migrate on first launch
  echo "Checking database connection..."
  if php artisan migrate:status --no-interaction >/dev/null 2>&1; then
    echo "Database connected!"

    # Check if this is the first time (no migrations have run)
    if [ $(php artisan migrate:status --no-interaction 2>&1 | grep -c "Pending") -gt 0 ]; then
      echo "Running initial migrations and seeding..."
      php artisan migrate --force --no-interaction || true
      php artisan db:seed --force --no-interaction || true
      echo "Initial setup completed!"
    else
      # Check if database tables exist but are empty (fresh start)
      MIGRATION_COUNT=$(php artisan migrate:status --no-interaction 2>&1 | grep "Ran" | wc -l)
      if [ "$MIGRATION_COUNT" -eq 0 ]; then
        echo "Database is empty. Running migrations and seeding..."
        php artisan migrate --force --no-interaction || true
        php artisan db:seed --force --no-interaction || true
        echo "Initial setup completed!"
      fi
    fi
  else
    echo "Database not ready - migrations will run when database becomes available"
  fi


  # Install Octane with RoadRunner if not already installed
  if [ ! -f config/octane.php ]; then
    echo "Installing Octane with RoadRunner..."
    php artisan octane:install --server=roadrunner --no-interaction || true
  fi
fi

# Execute passed command
exec "$@"
