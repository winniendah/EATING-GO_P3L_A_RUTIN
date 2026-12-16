# Gunakan image resmi PHP 8.2 dengan web server Apache
FROM php:8.2-apache

# Install ekstensi mysqli dan pdo_mysql agar bisa konek ke database
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Aktifkan mod_rewrite Apache (berguna jika Anda memakai .htaccess)
RUN a2enmod rewrite

# Salin semua file proyek Anda ke folder root Apache di container
COPY . /var/www/html/

# Atur hak akses folder agar tidak error permission
RUN chown -R www-data:www-data /var/www/html/