# PHP 5.6.40 + Apache — misma versión que producción
FROM php:5.6.40-apache

# Esta imagen se basa en Debian Stretch, ya fuera de soporte: sus paquetes
# se movieron a archive.debian.org y los mirrors normales (deb.debian.org)
# ya no los sirven. Sin esto, "apt-get update" falla o los paquetes dan 404.
RUN sed -i \
        -e 's|deb.debian.org/debian|archive.debian.org/debian|g' \
        -e 's|security.debian.org/debian-security|archive.debian.org/debian-security|g' \
        -e '/stretch-updates/d' \
        /etc/apt/sources.list \
    && echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99no-check-valid-until

# --- Extensiones PHP que WordPress necesita ---
# --allow-unauthenticated: las claves GPG de Stretch (ya archivado) caducaron,
# así que apt no puede verificar la firma de los paquetes. Es un repo
# archivado e inmutable, así que asumimos el riesgo aquí.
RUN apt-get update && apt-get install -y --no-install-recommends --allow-unauthenticated \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
        libzip-dev \
        libcurl4-openssl-dev \
        libmcrypt-dev \
        unzip \
        curl \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-configure gd --with-png-dir=/usr --with-jpeg-dir=/usr --with-freetype-dir=/usr \
    && docker-php-ext-install -j$(nproc) \
        gd \
        mysqli \
        pdo_mysql \
        curl \
        zip \
        mcrypt \
        opcache \
        mbstring

# mod_rewrite para los permalinks de WordPress
RUN a2enmod rewrite

# Tu WordPress existente NO se copia aquí dentro de la imagen: se monta
# como volumen/bind mount en docker-compose.yml (carpeta ./wordpress),
# así usas tus ficheros y tu wp-config.php tal cual los tienes ahora.
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# php.ini razonable para WP (subir límites por defecto de PHP)
RUN { \
        echo 'upload_max_filesize = 64M'; \
        echo 'post_max_size = 64M'; \
        echo 'memory_limit = 256M'; \
        echo 'max_execution_time = 300'; \
    } > /usr/local/etc/php/conf.d/wordpress-uploads.ini

WORKDIR /var/www/html

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]