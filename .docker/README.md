# WordPress 4.5.4 · PHP 5.6.40 · MySQL 5.6 (Docker Compose)

Entorno pensado para replicar exactamente una producción antigua, usando
**tu WordPress ya existente** (no se descarga nada de wordpress.org):

- **Tu WordPress 4.5.4** (montado desde la carpeta local `./wordpress`)
- **PHP 5.6.40** con Apache (`php:5.6.40-apache`)
- **MySQL 5.6**
- **phpMyAdmin** incluido para inspeccionar la base de datos fácilmente

## Estructura

```
.
├── docker-compose.yml
├── .env.example
├── wordpress/            <-- AQUÍ va tu WordPress existente (tú lo copias)
└── wordpress-build/
    ├── Dockerfile
    └── docker-entrypoint.sh
```

## Puesta en marcha

1. Copia tu WordPress actual (todo el árbol de ficheros: `wp-admin`,
   `wp-content`, `wp-includes`, `wp-config.php`, etc.) dentro de la carpeta
   `wordpress/` de este proyecto:

   ```bash
   mkdir -p wordpress
   cp -a /ruta/a/tu/wordpress/. wordpress/
   ```

   Si tu `wp-config.php` actual apunta a un host de base de datos distinto
   (el de producción), edítalo para que use el host del servicio de la BD
   de este compose: `db` (ver `WORDPRESS_DB_HOST: db:3306` más abajo). Si
   prefieres no tocar nada, no pasa nada: mientras tengas variables de
   entorno correctas y `wp-config.php` ya exista, el `entrypoint` no lo
   toca — solo lo genera automáticamente si *no* existiera.

2. Copia el archivo de variables de entorno y cambia las contraseñas:

   ```bash
   cp .env.example .env
   nano .env
   ```

3. Añade el dominio local a tu archivo `hosts` para que `tickalo.local`
   resuelva a tu máquina:

   - **Linux / macOS**: edita `/etc/hosts` (con `sudo`) y añade:
     ```
     127.0.0.1 tickalo.local
     ```
   - **Windows**: edita `C:\Windows\System32\drivers\etc\hosts` como
     administrador y añade la misma línea.

4. Levanta el proyecto:

   ```bash
   docker compose up -d --build
   ```

   La primera vez tardará un poco: construye la imagen de PHP 5.6.40 +
   Apache y arranca MySQL 5.6. WordPress queda expuesto en el puerto **80**,
   así que si ya tienes algo escuchando ahí en tu máquina (otro
   Apache/Nginx local, XAMPP, etc.), tendrás que pararlo antes o cambiar el
   mapeo de puertos en `docker-compose.yml`.

5. Abre el navegador:

   - WordPress: **http://tickalo.local**
   - phpMyAdmin: **http://localhost:8081**

## Notas importantes

- **Tu código es la fuente de la verdad**: la carpeta `./wordpress` se monta
  directamente como bind mount en `/var/www/html`, así que cualquier cambio
  que hagas en tu editor local se refleja al instante en el contenedor
  (y viceversa). No hay volumen Docker "oculto" que copie ni sobrescriba
  nada.
- **`wp-config.php` propio**: si tu carpeta `./wordpress` ya trae su
  `wp-config.php`, el `entrypoint` lo respeta tal cual y no lo toca. Solo
  genera uno nuevo automáticamente si detecta que no existe.
- **mysqli, no mysql**: en PHP 5.6 la extensión `mysql_*` ya no existe. El
  core de WordPress 4.5.4 usa `mysqli` (o `wpdb` con `mysqli`), así que no
  necesitas hacer nada extra — la imagen ya trae `mysqli` instalado.
- **Migrar la base de datos de producción**: si vas a importar un dump real,
  puedes hacerlo por phpMyAdmin o por CLI:

  ```bash
  docker compose exec -T db mysql -u root -p"$MYSQL_ROOT_PASSWORD" wordpress < dump.sql
  ```

  Recuerda ajustar las URLs (`siteurl`, `home` en `wp_options`, y cualquier
  URL serializada en `wp_posts`/`wp_postmeta`) al dominio local, por ejemplo
  con [WP-CLI `search-replace`](https://developer.wordpress.org/cli/commands/search-replace/)
  o el plugin "Better Search Replace".
- **Persistencia de la base de datos**: los datos de MySQL
  (`/var/lib/mysql`) se guardan en el volumen Docker con nombre `db_data`,
  así que sobreviven a `docker compose down` (pero no a
  `docker compose down -v`, eso los borra).
- **Seguridad**: esta imagen está pensada para desarrollo/testing con una
  versión ya obsoleta de WordPress y PHP (ambas fuera de soporte y sin
  parches de seguridad). No la expongas a internet sin un proxy/firewall
  delante, y no la uses como sustituto de actualizar producción.

## Comandos útiles

```bash
# Ver logs
docker compose logs -f wordpress

# Entrar al contenedor de WordPress
docker compose exec wordpress bash

# Parar todo (conservando datos)
docker compose down

# Parar y borrar TODO, incluidos los datos de MySQL
docker compose down -v
```
