<?php
/**
 * CLI test for the TOTP implementation (RFC 6238 test vectors, SHA-1).
 * Run: docker exec wp454_app php /var/www/html/wp-content/mu-plugins/tickalo-2fa/tests/totp-test.php
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'ABSPATH', __DIR__ );
// On PHP 5.6, random_bytes() comes from the polyfill WordPress bundles (4.4+).
require dirname( dirname( dirname( __DIR__ ) ) ) . '/../wp-includes/random_compat/random.php';
require __DIR__ . '/../class-tickalo-2fa-totp.php';

// RFC 6238 secret "12345678901234567890"; expected values are the last 6 digits of the RFC table.
$secret  = Tickalo_2FA_Totp::base32_encode( '12345678901234567890' );
$vectors = array(
	59         => '287082',
	1111111109 => '081804',
	1111111111 => '050471',
	1234567890 => '005924',
	2000000000 => '279037',
);

$failures = 0;
$check    = function ( $name, $ok ) use ( &$failures ) {
	echo ( $ok ? 'PASS' : 'FAIL' ) . "  $name\n";
	$failures += $ok ? 0 : 1;
};

foreach ( $vectors as $time => $expected ) {
	$check( "code at $time = $expected", Tickalo_2FA_Totp::code_for_time( $secret, $time ) === $expected );
}

$check( 'base32 round trip', Tickalo_2FA_Totp::base32_decode( $secret ) === '12345678901234567890' );
$check( 'base32 known value', 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ' === $secret );
$check( 'accepts previous step (drift)', 1234567890 / 30 - 1 <= Tickalo_2FA_Totp::find_timestep( $secret, '005924', 1234567890 + 30 ) );
$check( 'rejects code 2 steps away', false === Tickalo_2FA_Totp::find_timestep( $secret, '005924', 1234567890 + 90 ) );
$check( 'rejects non-numeric code', false === Tickalo_2FA_Totp::find_timestep( $secret, 'abcdef', 1234567890 ) );
$check( 'generated secret is 32 base32 chars', 1 === preg_match( '/^[A-Z2-7]{32}$/', Tickalo_2FA_Totp::generate_secret() ) );

exit( $failures ? 1 : 0 );
