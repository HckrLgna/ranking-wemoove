FROM php:8.2-apache

# Instala la extensión PDO MySQL
RUN apt-get update && apt-get install -y libzip-dev libonig-dev libicu-dev zip unzip \
    && docker-php-ext-install pdo pdo_mysql

# Copia el contenido de la aplicación
WORKDIR /var/www/html
COPY . /var/www/html

# Asegurar permisos básicos (si es necesario)
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]
