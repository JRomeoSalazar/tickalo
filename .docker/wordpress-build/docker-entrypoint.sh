#!/bin/bash
set -euo pipefail

# Tu WordPress ya está montado en /var/www/html vía volumen (ver
# docker-compose.yml), así que aquí no tocamos ni copiamos nada de código.

# Si por lo que sea NO tuvieras wp-config.php (por ejemplo, primera vez
# que usas esta carpeta y aún no lo has copiado), lo generamos a partir de
# las variables de entorno. Si ya tienes tu wp-config.php de producción
# copiado en la carpeta, este bloque no hace nada y se respeta tal cual.
if [ ! -e /var/www/html/wp-config.php ] && [ -n "${WORDPRESS_DB_HOST:-}" ]; then
    echo "[entrypoint] Generando wp-config.php..."
    cp /var/www/html/wp-config-sample.php /var/www/html/wp-config.php

    sed -i \
        -e "s/database_name_here/${WORDPRESS_DB_NAME}/" \
        -e "s/username_here/${WORDPRESS_DB_USER}/" \
        -e "s/password_here/${WORDPRESS_DB_PASSWORD}/" \
        -e "s/localhost/${WORDPRESS_DB_HOST}/" \
        /var/www/html/wp-config.php

    # Claves y salts únicos (requiere que el contenedor tenga salida a internet).
    # 1) quitamos las 8 líneas de placeholder "put your unique phrase here"
    # 2) insertamos los salts reales justo antes de $table_prefix
    SALTS="$(curl -s https://api.wordpress.org/secret-key/1.1/salt/ || true)"
    if [ -n "$SALTS" ]; then
        sed -i '/put your unique phrase here/d' /var/www/html/wp-config.php
        php -r '
            $file = "/var/www/html/wp-config.php";
            $content = file_get_contents($file);
            $salts = trim(file_get_contents("php://stdin")) . "\n";
            $content = preg_replace("/(\\\$table_prefix)/", $salts . "\$1", $content, 1);
            file_put_contents($file, $content);
        ' <<< "$SALTS"
    fi

    chown www-data:www-data /var/www/html/wp-config.php
fi

exec "$@"
