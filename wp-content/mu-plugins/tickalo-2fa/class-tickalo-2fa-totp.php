<?php
/**
 * TOTP (RFC 6238) implementation compatible with Google Authenticator,
 * Authy, Microsoft Authenticator, etc. No external dependencies (PHP 5.6+).
 */

defined( 'ABSPATH' ) || exit;

class Tickalo_2FA_Totp {

	const PERIOD       = 30;
	const DIGITS       = 6;
	const WINDOW       = 1;  // Accepted time steps before/after the current one (clock drift).
	const SECRET_BYTES = 20; // 160-bit secret, as recommended by RFC 4226.
	const ALPHABET     = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	/**
	 * @return string New random Base32 secret.
	 */
	public static function generate_secret() {
		return self::base32_encode( random_bytes( self::SECRET_BYTES ) );
	}

	/**
	 * Returns the time step that matches the given code, or false.
	 *
	 * @param string   $secret Base32 secret.
	 * @param string   $code   Code typed by the user.
	 * @param int|null $time   Unix timestamp (defaults to now).
	 * @return int|false
	 */
	public static function find_timestep( $secret, $code, $time = null ) {
		if ( ! preg_match( '/^\d{' . self::DIGITS . '}$/', $code ) ) {
			return false;
		}

		$current = self::timestep( $time );

		for ( $offset = -self::WINDOW; $offset <= self::WINDOW; $offset++ ) {
			if ( hash_equals( self::code_at( $secret, $current + $offset ), $code ) ) {
				return $current + $offset;
			}
		}

		return false;
	}

	/**
	 * @param string   $secret Base32 secret.
	 * @param int|null $time   Unix timestamp (defaults to now).
	 * @return string Code for that moment.
	 */
	public static function code_for_time( $secret, $time = null ) {
		return self::code_at( $secret, self::timestep( $time ) );
	}

	/**
	 * URI that authenticator apps understand (also usable to build a QR code).
	 */
	public static function provisioning_uri( $secret, $account, $issuer ) {
		$label = rawurlencode( $issuer ) . ':' . rawurlencode( $account );

		return 'otpauth://totp/' . $label . '?' . http_build_query( array(
			'secret' => $secret,
			'issuer' => $issuer,
			'digits' => self::DIGITS,
			'period' => self::PERIOD,
		), '', '&', PHP_QUERY_RFC3986 );
	}

	private static function timestep( $time ) {
		$time = ( null === $time ) ? time() : (int) $time;

		return (int) floor( $time / self::PERIOD );
	}

	/**
	 * HOTP value (RFC 4226) for a given counter.
	 */
	private static function code_at( $secret, $timestep ) {
		$counter = pack( 'NN', 0, $timestep ); // 64-bit big-endian counter.
		$hash    = hash_hmac( 'sha1', $counter, self::base32_decode( $secret ), true );
		$offset  = ord( substr( $hash, -1 ) ) & 0x0F;
		$parts   = unpack( 'N', substr( $hash, $offset, 4 ) );
		$value   = ( $parts[1] & 0x7FFFFFFF ) % pow( 10, self::DIGITS );

		return str_pad( (string) $value, self::DIGITS, '0', STR_PAD_LEFT );
	}

	public static function base32_encode( $bytes ) {
		$bits = '';
		foreach ( str_split( $bytes ) as $char ) {
			$bits .= str_pad( decbin( ord( $char ) ), 8, '0', STR_PAD_LEFT );
		}

		$output = '';
		foreach ( str_split( $bits, 5 ) as $chunk ) {
			$output .= substr( self::ALPHABET, bindec( str_pad( $chunk, 5, '0' ) ), 1 );
		}

		return $output;
	}

	public static function base32_decode( $string ) {
		$string = strtoupper( preg_replace( '/[\s=]/', '', $string ) );

		$bits = '';
		foreach ( str_split( $string ) as $char ) {
			$index = strpos( self::ALPHABET, $char );
			if ( false === $index ) {
				return '';
			}
			$bits .= str_pad( decbin( $index ), 5, '0', STR_PAD_LEFT );
		}

		$output = '';
		foreach ( str_split( $bits, 8 ) as $byte ) {
			if ( 8 === strlen( $byte ) ) {
				$output .= chr( bindec( $byte ) );
			}
		}

		return $output;
	}
}
