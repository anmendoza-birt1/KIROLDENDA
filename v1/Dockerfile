FROM php:8.3-apache

# Directorio de trabajo
WORKDIR /var/www/html/kiroldenda-api/v1

# Copiar el proyecto completo
COPY . /var/www/html/kiroldenda-api/v1/

# Activar mod_rewrite de Apache
RUN a2enmod rewrite

# Permitir el uso de archivos .htaccess
RUN printf '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>\n' > /etc/apache2/conf-available/allow-override.conf \
    && a2enconf allow-override

# Crear directorios necesarios y asignar permisos
RUN mkdir -p data logs \
    && chown -R www-data:www-data data logs \
    && chmod -R 775 data logs

# Apache escucha en el puerto 80
EXPOSE 80