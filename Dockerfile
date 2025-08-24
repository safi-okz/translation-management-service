FROM php:8.2-fpm

# Set working directory
WORKDIR /var/www

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    supervisor \
    nginx \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Copy existing application directory
COPY . /var/www

# Set permissions
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage \
    && chmod -R 755 /var/www/bootstrap/cache

# Install dependencies
RUN composer install --optimize-autoloader --no-dev

# Copy environment file
RUN cp .env.example .env

# Generate application key
RUN php artisan key:generate

# Create nginx configuration
RUN echo 'server { \
    listen 80; \
    index index.php index.html; \
    error_log  /var/log/nginx/error.log; \
    access_log /var/log/nginx/access.log; \
    root /var/www/public; \
    location ~ \.php$ { \
    try_files $uri =404; \
    fastcgi_split_path_info ^(.+\.php)(/.+)$; \
    fastcgi_pass 127.0.0.1:9000; \
    fastcgi_index index.php; \
    include fastcgi_params; \
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; \
    fastcgi_param PATH_INFO $fastcgi_path_info; \
    } \
    location / { \
    try_files $uri $uri/ /index.php?$query_string; \
    gzip_static on; \
    } \
    }' > /etc/nginx/sites-available/default

# Create supervisor configuration
RUN echo '[supervisord] \
    nodaemon=true \
    \
    [program:php-fpm] \
    command=php-fpm \
    autostart=true \
    autorestart=true \
    \
    [program:nginx] \
    command=nginx -g "daemon off;" \
    autostart=true \
    autorestart=true' > /etc/supervisor/conf.d/supervisord.conf

# Expose port 80
EXPOSE 80

# Start supervisor
CMD ["/usr/bin/supervisord"]
