FROM php:8.2-apache

# Install MySQL PDO & mysqli extensions
RUN docker-php-ext-install pdo pdo_mysql mysqli && a2enmod rewrite

# Copy application files to Apache webroot
WORKDIR /var/www/html
COPY . /var/www/html

# Ensure writable session directory
RUN mkdir -p /var/www/html/storage/sessions && chown -R www-data:www-data /var/www/html/storage

# Respect cloud host dynamic PORT (Render/Railway) if provided
EXPOSE 80
CMD ["sh", "-c", "sed -i \"s/80/${PORT:-80}/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"]
