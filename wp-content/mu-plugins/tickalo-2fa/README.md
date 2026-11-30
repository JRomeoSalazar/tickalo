# Tickalo 2FA (must-use plugin)

Autenticación en dos pasos para el login de WordPress mediante códigos TOTP
(Google Authenticator, Authy, Microsoft Authenticator…) y códigos de recuperación de un solo uso.
Compatible con WordPress 4.5 y PHP 5.6. La única dependencia es la librería JavaScript
[qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) 1.4.4 (MIT), incluida en `js/qrcode.js`
para dibujar el código QR (copia local verificada con el checksum de npm; no se carga desde un CDN
para que ningún script de terceros tenga acceso a la página que muestra el secreto).

Está en `wp-content/mu-plugins/`, por lo que siempre está activo y no depende del tema.

## Archivos

| Archivo | Responsabilidad |
|---|---|
| `../tickalo-2fa.php` | Cargador (los mu-plugins solo cargan los archivos del primer nivel) e interruptor de emergencia |
| `class-tickalo-2fa-totp.php` | TOTP según la RFC 6238 + Base32 |
| `class-tickalo-2fa-user.php` | Estado por usuario (user meta), códigos de recuperación, protección contra reutilización y bloqueo |
| `class-tickalo-2fa-login.php` | Segundo paso del login (filtro `authenticate`, prioridad 99) |
| `class-tickalo-2fa-profile.php` | Sección del perfil para activar/desactivar el 2FA y aviso para administradores |
| `js/qrcode.js` | Librería qrcode-generator 1.4.4 (sin modificar) |
| `js/tickalo-2fa-qr.js` | Dibuja el QR en el perfil a partir de la URI `otpauth://` (en el navegador) |
| `tests/totp-test.php` | Test de línea de comandos con los vectores de la RFC 6238 |

## Uso

1. Inicia sesión y ve a **Usuarios → Tu perfil → Verificación en dos pasos (2FA)**.
2. Escanea el código QR con la aplicación de autenticación (o escribe la clave a mano), introduce el código de 6 dígitos y guarda.
3. Guarda los 8 códigos de recuperación (solo se muestran una vez).

Los administradores sin 2FA ven un aviso en wp-admin. El 2FA se activa de forma voluntaria por usuario.

## Comportamiento de seguridad

- La cookie de sesión solo se crea después de verificar el código. El login pendiente se guarda
  en un transient (5 min) cuya clave es un hash de un token aleatorio de 256 bits.
- 5 códigos erróneos invalidan ese intento de login; 10 fallos por usuario en 15 min bloquean el segundo paso.
- Un código TOTP no puede reutilizarse (se guarda el último intervalo de tiempo usado). Los códigos de recuperación se guardan como hash.
- El login por XML-RPC (y cualquier login no interactivo) se rechaza para usuarios con 2FA activado.
- Desactivar el 2FA o regenerar los códigos de recuperación requiere un código válido.
- Funciona con la opción "Hide Backend" de iThemes Security (slug de login personalizado).
- El secreto TOTP se guarda sin cifrar en user meta (igual que el plugin oficial Two Factor).

## Recuperar el acceso

- Usa un código de recuperación en el formulario de login.
- Otro administrador puede desactivar el 2FA desde **Usuarios → Editar usuario**.
- Último recurso: añade `define( 'TICKALO_2FA_DISABLED', true );` a `wp-config.php`, inicia sesión,
  arregla la cuenta y elimina la constante.

## Tests

```bash
docker exec wp454_app php /var/www/html/wp-content/mu-plugins/tickalo-2fa/tests/totp-test.php
```
