#!/bin/sh
set -e

# Support Render dynamic port (Render sets $PORT, default is 80 or 10000)
PORT=${PORT:-80}
echo "==> Configuring Apache to listen on port ${PORT}..."
sed -i "s/Listen [0-9]*/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost \*:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Normalize PostgreSQL host / URL from environment (no hardcoded credentials)
if [ -n "$DB_HOST" ]; then
    DB_HOST=$(echo "$DB_HOST" | sed 's/-pooler//g' | cut -d';' -f1)
    export DB_HOST
fi

if [ -n "$DATABASE_URL" ]; then
    # Strip Neon pooler suffix for reliable migrations and row locks (SELECT FOR UPDATE),
    # and strip channel_binding param for compatibility with older libpq builds.
    DATABASE_URL=$(echo "$DATABASE_URL" | sed -e 's/-pooler//g' -e 's/&channel_binding=[^&]*//g' -e 's/?channel_binding=[^&]*&/?/g' -e 's/?channel_binding=[^&]*$//g')
    export DATABASE_URL
fi

# Detect database configuration or fallback to SQLite
mkdir -p /var/www/html/database
if [ -n "$DATABASE_URL" ]; then
    echo "==> Using DATABASE_URL connection string..."
    export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
    export DB_PORT="${DB_PORT:-5432}"
elif [ -n "$DB_HOST" ] && [ "$DB_HOST" != "127.0.0.1" ] && [ "$DB_HOST" != "localhost" ]; then
    echo "==> Using external DB_HOST: ${DB_HOST}..."
else
    echo "==> No external DB host configured. Using local SQLite database..."
    export DB_CONNECTION=sqlite
    touch /var/www/html/database/database.sqlite
fi

# Create storage symlink
php artisan storage:link --force || true

# Run database migrations when enabled
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "==> Running database migrations..."
    php artisan migrate --force || echo "Migration warning: DB not reachable or migrations already run."
fi

# Ensure caches are optimized on container startup
echo "==> Optimizing Laravel cache for production..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true
php artisan event:cache || true

# Grant complete ownership and permissions to www-data so web requests never fail on permissions
echo "==> Applying final directory permissions for www-data..."
touch /var/www/html/database/database.sqlite 2>/dev/null || true
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 777 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

echo "==> Starting Apache Web Server..."
exec apache2-foreground
