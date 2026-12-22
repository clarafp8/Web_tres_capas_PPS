# Imagen oficial de PHP con Apache
FROM php:8.4-apache

# Directorio de trabajo de Apache
WORKDIR /var/www/html

# Instalar la extension de PHP para PostgreSQL
RUN apt-get update && apt-get install -y libpq-dev \
	&& docker-php-ext-install pdo pdo_pgsql \
	&& apt-get clean \
	&& rm -rf /var/lib/apt/lists/*

# Cambiar el puerto interno de Apache a 8080 para poder ejecutarlo sin root
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
	&& sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf

# Copiar el código de la aplicación y asignar permisos a www-data
COPY --chown=www-data:www-data index.php /var/www/html/index.php

# Ejecutar los procesos del contenedor con un usuario sin privilegios
USER www-data

# Apache escucha en el puerto 8080 internamente
EXPOSE 8080

# Ejecutar Apache en primer plano
CMD ["apache2-foreground"]
