FROM php:8.2-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    libpng-dev \
    libxml2-dev \
    zip \
    unzip \
    postgresql-dev \
    icu-dev \
    oniguruma-dev \
    libzip-dev

# Install PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    intl \
    mbstring \
    xml \
    zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy composer files first
COPY composer.json composer.lock* ./

# Install PHP dependencies (this will create composer.lock if it doesn't exist)
RUN composer install --no-dev --optimize-autoloader --no-scripts

# Copy application code (excluding vendor directory)
COPY . .

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Verify vendor directory exists
RUN ls -la /var/www/html/vendor/ || echo "Vendor directory not found"

# Create logs directory
RUN mkdir -p /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/logs

# Create .env file from example
RUN cp /var/www/html/env.example /var/www/html/.env \
    && chown www-data:www-data /var/www/html/.env

# Switch to non-root user
USER www-data

# Expose port (if needed for health checks)
EXPOSE 9000

# Default command
CMD ["php", "console/app.php"]
