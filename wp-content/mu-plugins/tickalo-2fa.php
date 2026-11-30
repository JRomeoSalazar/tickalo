<?php
/**
 * Plugin Name: Tickalo 2FA
 * Description: Two-factor authentication (TOTP + recovery codes) for the WordPress login.
 * Version: 1.0.0
 *
 * Must-use plugin: always active, independent of the active theme.
 * Emergency switch: define( 'TICKALO_2FA_DISABLED', true ); in wp-config.php.
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'TICKALO_2FA_DISABLED' ) && TICKALO_2FA_DISABLED ) {
	return;
}

require_once __DIR__ . '/tickalo-2fa/class-tickalo-2fa-totp.php';
require_once __DIR__ . '/tickalo-2fa/class-tickalo-2fa-user.php';
require_once __DIR__ . '/tickalo-2fa/class-tickalo-2fa-login.php';
require_once __DIR__ . '/tickalo-2fa/class-tickalo-2fa-profile.php';

Tickalo_2FA_Login::init();
Tickalo_2FA_Profile::init();
