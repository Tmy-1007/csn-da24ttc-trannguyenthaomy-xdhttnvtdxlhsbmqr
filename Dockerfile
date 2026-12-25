FROM php:8.4-apache

# Cài Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Cài các extension PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends libzip-dev unzip \
    && docker-php-ext-install pdo pdo_mysql mysqli zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Bật rewrite
RUN a2enmod rewrite

# Cấu hình Apache
RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

COPY . /var/www/html

# Cài đặt các thư viện PHP từ composer.lock
RUN composer install --no-interaction --prefer-dist --optimize-autoloader

# Phân quyền thư mục upload
RUN mkdir -p /var/www/html/upload/supplements \
    && chown -R www-data:www-data /var/www/html/upload \
    && chmod -R 775 /var/www/html/upload

EXPOSE 80
