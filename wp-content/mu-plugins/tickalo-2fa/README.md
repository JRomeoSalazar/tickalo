# Tickalo 2FA (must-use plugin)

Two-factor authentication for the WordPress login using TOTP codes
(Google Authenticator, Authy, Microsoft Authenticator…) plus one-time recovery codes.
No external libraries; compatible with WordPress 4.5 and PHP 5.6.

It lives in `wp-content/mu-plugins/` so it is always active and does not depend on the theme.

## Files

| File | Responsibility |
|---|---|
| `../tickalo-2fa.php` | Loader (mu-plugins only auto-load top-level files) and emergency switch |
| `class-tickalo-2fa-totp.php` | RFC 6238 TOTP + Base32 |
| `class-tickalo-2fa-user.php` | Per-user state (user meta), recovery codes, replay protection, lockout |
| `class-tickalo-2fa-login.php` | Second login step (`authenticate` filter, priority 99) |
| `class-tickalo-2fa-profile.php` | Profile section to enable/disable 2FA, admin reminder notice |
| `tests/totp-test.php` | CLI test with RFC 6238 vectors |

## Usage

1. Log in and go to **Users → Your profile → Verificación en dos pasos (2FA)**.
2. Add the key shown to the authenticator app, type the 6-digit code and save.
3. Store the 8 recovery codes shown (displayed only once).

Administrators without 2FA see a reminder notice in wp-admin. 2FA is opt-in per user.

## Security behaviour

- The auth cookie is only set after the code is verified. The pending login is stored
  in a transient (5 min) keyed by a hash of a random 256-bit token.
- 5 wrong codes per login attempt invalidate it; 10 failures per user in 15 min lock the second step.
- A TOTP code cannot be reused (last used time step is stored). Recovery codes are stored hashed.
- XML-RPC (and any non-interactive login) is rejected for users with 2FA enabled.
- Disabling 2FA or regenerating recovery codes requires a valid current code.
- Works with iThemes Security "Hide Backend" (custom login slug).
- The TOTP secret is stored in plain user meta (same approach as the official Two Factor plugin).

## Lockout recovery

- Use a recovery code in the login form.
- Another administrator can disable 2FA from **Users → Edit user**.
- Last resort: add `define( 'TICKALO_2FA_DISABLED', true );` to `wp-config.php`, log in,
  fix the account and remove the constant.

## Tests

```bash
docker exec wp454_app php /var/www/html/wp-content/mu-plugins/tickalo-2fa/tests/totp-test.php
```
