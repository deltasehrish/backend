# ==========================================
# Production Dockerfile for Laravel 12 Backend
# Ready for Render.com Web Services
# ==========================================
FROM php:8.2-apache

# Set working directory
WORKDIR /var/www/html

# Install system dependencies
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libzip-dev \
    libpq-dev \
    libicu-dev \
    ca-certificates \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        pdo_pgsql \
        pgsql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        zip \
        intl \
        opcache \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Node.js for Vite asset building
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Configure Apache & PHP OPcache
RUN a2enmod rewrite headers deflate
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf
COPY docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
RUN printf '<IfModule mpm_prefork_module>\n\tStartServers 2\n\tMinSpareServers 2\n\tMaxSpareServers 4\n\tMaxRequestWorkers 10\n\tMaxConnectionsPerChild 500\n</IfModule>\n' > /etc/apache2/mods-available/mpm_prefork.conf

# Copy dependency definition files
COPY composer.json composer.lock package.json package-lock.json ./

# Install Composer dependencies
RUN composer install --no-dev --no-interaction --no-plugins --no-scripts --prefer-dist --optimize-autoloader

# Install NPM dependencies
RUN npm ci --no-audit --prefer-offline || npm install

# Copy application source code
COPY . .

# Build frontend assets for Blade admin panel
RUN npm run build

# Run dump-autoload to ensure everything is mapped
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

# Setup directory permissions
RUN mkdir -p /var/www/html/database \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    && touch /var/www/html/database/database.sqlite \
    && chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

# Copy entrypoint script and ensure it's executable
COPY docker/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Expose default port
EXPOSE 80 10000

# Set entrypoint
CMD ["/usr/local/bin/docker-entrypoint.sh"]
