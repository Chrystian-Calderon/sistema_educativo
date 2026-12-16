FROM php:8.3-apache

# Instalar extensiones para conectar con MariaDB
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Habilitar mod_rewrite para que funcione el .htaccess
RUN a2enmod rewrite

# Permitir que el .htaccess sobrescriba la configuración de Apache
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
