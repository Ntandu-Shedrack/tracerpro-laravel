#!/bin/sh
set -e

# Verify and wait for PostgreSQL database connection
if [ -n "$DB_HOST" ]; then
  echo "Verifying database connection at $DB_HOST:$DB_PORT..."
  php -r "
  \$connected = false;
  for (\$i = 0; \$i < 30; \$i++) {
      try {
          \$db = new PDO('pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD'));
          \$connected = true;
          break;
      } catch (Exception \$e) {
          echo 'Waiting for database connection...' . PHP_EOL;
          sleep(2);
      }
  }
  if (!\$connected) {
      echo 'Database connection failed!' . PHP_EOL;
      exit(1);
  }
  "
  echo "Database is up and reachable!"
fi

# Change to Laravel project root directory
cd /var/www/html/backend

# Run DB migrations
echo "Running database migrations..."
php artisan migrate --force

# Ensure storage directories and symlinks are set up
echo "Creating storage symlink..."
php artisan storage:link --force

# Cache configurations and routes for production speed
echo "Caching configurations and routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start supervisor daemon
echo "Starting Supervisor..."
exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
