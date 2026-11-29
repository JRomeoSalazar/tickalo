<?php
/**
 * Per-user 2FA state: secret, recovery codes, replay protection and lockout.
 */

defined( 'ABSPATH' ) || exit;

class Tickalo_2FA_User {

	const META_SECRET         = '_tickalo_2fa_secret';
	const META_PENDING_SECRET = '_tickalo_2fa_pending_secret';
	const META_RECOVERY       = '_tickalo_2fa_recovery_codes';
	const META_LAST_TIMESTEP  = '_tickalo_2fa_last_timestep';

	const RECOVERY_CODE_COUNT = 8;
	const RECOVERY_CODE_BYTES = 5; // 10 hex characters.

	const FAILURE_PREFIX   = 'tk2fa_fail_';
	const MAX_FAILURES     = 10;
	const LOCKOUT_SECONDS  = 900; // 15 minutes.

	public static function is_enabled( $user_id ) {
		return '' !== (string) get_user_meta( $user_id, self::META_SECRET, true );
	}

	/**
	 * Secret shown during setup. Created on first use and kept until 2FA is enabled.
	 */
	public static function get_pending_secret( $user_id ) {
		$secret = (string) get_user_meta( $user_id, self::META_PENDING_SECRET, true );

		if ( '' === $secret ) {
			$secret = Tickalo_2FA_Totp::generate_secret();
			update_user_meta( $user_id, self::META_PENDING_SECRET, $secret );
		}

		return $secret;
	}

	/**
	 * Enables 2FA if the code matches the pending secret.
	 *
	 * @return string[]|false Plain recovery codes on success, false otherwise.
	 */
	public static function enable( $user_id, $code ) {
		$secret   = self::get_pending_secret( $user_id );
		$timestep = Tickalo_2FA_Totp::find_timestep( $secret, self::normalize( $code ) );

		if ( false === $timestep ) {
			return false;
		}

		update_user_meta( $user_id, self::META_SECRET, $secret );
		update_user_meta( $user_id, self::META_LAST_TIMESTEP, $timestep );
		delete_user_meta( $user_id, self::META_PENDING_SECRET );

		return self::regenerate_recovery_codes( $user_id );
	}

	public static function disable( $user_id ) {
		delete_user_meta( $user_id, self::META_SECRET );
		delete_user_meta( $user_id, self::META_PENDING_SECRET );
		delete_user_meta( $user_id, self::META_RECOVERY );
		delete_user_meta( $user_id, self::META_LAST_TIMESTEP );
		delete_transient( self::FAILURE_PREFIX . $user_id );
	}

	/**
	 * Replaces all recovery codes. Only hashes are stored.
	 *
	 * @return string[] Plain codes, formatted as "xxxxx-xxxxx".
	 */
	public static function regenerate_recovery_codes( $user_id ) {
		$codes  = array();
		$hashes = array();

		for ( $i = 0; $i < self::RECOVERY_CODE_COUNT; $i++ ) {
			$code     = bin2hex( random_bytes( self::RECOVERY_CODE_BYTES ) );
			$codes[]  = substr( $code, 0, 5 ) . '-' . substr( $code, 5 );
			$hashes[] = wp_hash_password( $code );
		}

		update_user_meta( $user_id, self::META_RECOVERY, $hashes );

		return $codes;
	}

	public static function count_recovery_codes( $user_id ) {
		return count( self::get_recovery_hashes( $user_id ) );
	}

	private static function get_recovery_hashes( $user_id ) {
		$hashes = get_user_meta( $user_id, self::META_RECOVERY, true );

		return is_array( $hashes ) ? $hashes : array();
	}

	/**
	 * Verifies a TOTP code or a recovery code, applying lockout rules.
	 */
	public static function verify( $user_id, $code ) {
		if ( self::is_locked( $user_id ) ) {
			return false;
		}

		$code  = self::normalize( $code );
		$valid = self::verify_totp( $user_id, $code ) || self::consume_recovery_code( $user_id, $code );

		if ( $valid ) {
			delete_transient( self::FAILURE_PREFIX . $user_id );
		} else {
			self::register_failure( $user_id );
		}

		return $valid;
	}

	public static function is_locked( $user_id ) {
		return (int) get_transient( self::FAILURE_PREFIX . $user_id ) >= self::MAX_FAILURES;
	}

	private static function verify_totp( $user_id, $code ) {
		$secret   = (string) get_user_meta( $user_id, self::META_SECRET, true );
		$timestep = Tickalo_2FA_Totp::find_timestep( $secret, $code );

		// Reject codes already used (replay protection).
		if ( false === $timestep || $timestep <= (int) get_user_meta( $user_id, self::META_LAST_TIMESTEP, true ) ) {
			return false;
		}

		update_user_meta( $user_id, self::META_LAST_TIMESTEP, $timestep );

		return true;
	}

	private static function consume_recovery_code( $user_id, $code ) {
		if ( ! preg_match( '/^[0-9a-f]{' . ( self::RECOVERY_CODE_BYTES * 2 ) . '}$/', $code ) ) {
			return false;
		}

		$hashes = self::get_recovery_hashes( $user_id );

		foreach ( $hashes as $index => $hash ) {
			if ( wp_check_password( $code, $hash ) ) {
				unset( $hashes[ $index ] );
				update_user_meta( $user_id, self::META_RECOVERY, array_values( $hashes ) );

				return true;
			}
		}

		return false;
	}

	private static function register_failure( $user_id ) {
		$key = self::FAILURE_PREFIX . $user_id;
		set_transient( $key, (int) get_transient( $key ) + 1, self::LOCKOUT_SECONDS );
	}

	/**
	 * Removes spaces and dashes so "123 456" or "abcde-12345" are accepted.
	 */
	private static function normalize( $code ) {
		return strtolower( preg_replace( '/[\s-]/', '', (string) $code ) );
	}
}
