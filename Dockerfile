FROM php:8.3-apache

# Enable mod_rewrite for the .htaccess routing
RUN a2enmod rewrite

# Apache needs AllowOverride All for .htaccess to take effect
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

WORKDIR /var/www/html
COPY . /var/www/html

# Data directory needs to be writable by the web server user
RUN chown -R www-data:www-data /var/www/html/data \
    && chmod 664 /var/www/html/data/db.json

EXPOSE 80

RUN apt-get update && apt-get install -y --no-install-recommends curl \
    && rm -rf /var/lib/apt/lists/*

HEALTHCHECK --interval=30s --timeout=5s --start-period=5s \
  CMD curl -fs http://localhost/api/health || exit 1
