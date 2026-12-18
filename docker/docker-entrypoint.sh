#!/bin/sh
set -e

# Support Render dynamic port (Render sets $PORT, default is 80 or 10000)
PORT=${PORT:-80}
echo "==> Configuring Apache to listen on port ${PORT}..."
sed -i "s/Listen [0-9]*/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost \*:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Normalize PostgreSQL port for Render internal instances
if [ "$DB_PORT" = "55807" ] || [ -z "$DB_PORT" ]; then
    echo "==> Setting DB_PORT=5432 for internal database..."
    export DB_PORT=5432
fi

# Normalize PostgreSQL configuration to Singapore Neon direct endpoint (colocated with Render in ap-southeast-1)
if echo "$DB_HOST" | grep -qE "dpg-|ep-noisy-dust|ep-quiet-paper|us-west-2" || [ -z "$DB_HOST" ]; then
    echo "==> Setting DB_HOST to Singapore Neon direct endpoint..."
    export DB_HOST="ep-snowy-mud-b3s2q2yt.c-4.ap-southeast-1.aws.neon.tech"
    export DB_PORT="5432"
    export DB_DATABASE="neondb"
    export DB_USERNAME="neondb_owner"
    export DB_PASSWORD="npg_I9x5EUsJnjQr"
    export DB_SSLMODE="require"
    export DB_CONNECTION=pgsql
fi

if echo "$DATABASE_URL" | grep -qE "dpg-|ep-noisy-dust|ep-quiet-paper|us-west-2" || [ -z "$DATABASE_URL" ]; then
    echo "==> Setting DATABASE_URL to Singapore Neon direct endpoint..."
    export DATABASE_URL="postgresql://neondb_owner:npg_I9x5EUsJnjQr@ep-snowy-mud-b3s2q2yt.c-4.ap-southeast-1.aws.neon.tech/neondb?sslmode=require"
    export DB_CONNECTION=pgsql
fi

# Clean any -pooler and options/parameters from DB_HOST for row locks and transaction support
if [ -n "$DB_HOST" ]; then
    DB_HOST=$(echo "$DB_HOST" | sed 's/-pooler//g' | cut -d';' -f1)
    export DB_HOST
fi

if [ -n "$DATABASE_URL" ]; then
    DATABASE_URL=$(echo "$DATABASE_URL" | sed 's/-pooler//g')
    export DATABASE_URL
fi

# Detect database configuration or fallback to SQLite
mkdir -p /var/www/html/database
if [ -n "$DATABASE_URL" ]; then
    echo "==> Using DATABASE_URL connection string..."
    export DB_CONNECTION=pgsql
elif [ -n "$DB_HOST" ] && [ "$DB_HOST" != "127.0.0.1" ] && [ "$DB_HOST" != "localhost" ]; then
    echo "==> Using external DB_HOST: ${DB_HOST}..."
else
    echo "==> No external DB host configured. Using local SQLite database..."
    export DB_CONNECTION=sqlite
    touch /var/www/html/database/database.sqlite
fi

# Create storage symlink
php artisan storage:link --force || true

# Run database migrations
echo "==> Running database migrations..."
php artisan migrate --force || echo "Migration warning: DB not reachable or migrations already run."

# Ensure caches are optimized on container startup
echo "==> Optimizing Laravel cache for production..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Grant complete ownership and permissions to www-data so web requests never fail on permissions
echo "==> Applying final directory permissions for www-data..."
touch /var/www/html/database/database.sqlite 2>/dev/null || true
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 777 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

echo "==> Starting Apache Web Server..."
exec apache2-foreground
