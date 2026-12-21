FROM php:8.2-apache

# Install system dependencies & Node.js for Vite
RUN apt-get update && apt-get install -y \
    git curl zip unzip libpng-dev libonig-dev libxml2-dev libpq-dev \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo_mysql pdo_pgsql mbstring exif pcntl bcmath gd

# Naikkan batas ukuran upload PHP (default hanya 2MB)
RUN printf "upload_max_filesize=12M\npost_max_size=15M\nmax_file_uploads=20\n" > /usr/local/etc/php/conf.d/uploads.ini

# Set Apache DocumentRoot to Laravel's public directory
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf
RUN a2enmod rewrite

# Copy existing application directory
COPY . /var/www/html

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install PHP and Node dependencies, then build Vite assets
RUN composer install --optimize-autoloader --no-dev
RUN npm install
RUN npm run build

# Create start script to run migrations, seed categories, link storage, fix permissions, and start Apache
RUN printf '#!/bin/bash\nexport APP_URL=https://simanta-web.onrender.com\nexport LOG_CHANNEL=stderr\nphp artisan config:clear\nphp artisan migrate --force\nphp artisan db:seed --class=KategoriTagihanSeeder --force\nmkdir -p /var/www/html/storage/logs /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache /var/www/html/storage/app/public/invoices /var/www/html/storage/app/public/bukti_pembayaran\nrm -rf /var/www/html/public/storage\nphp artisan storage:link\nchown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache\nchmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache\napache2-foreground\n' > /start.sh
RUN chmod +x /start.sh

CMD ["/start.sh"]
