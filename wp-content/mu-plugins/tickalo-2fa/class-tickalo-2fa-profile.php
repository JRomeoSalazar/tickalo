<?php
/**
 * "Your profile" section to enable/disable 2FA and manage recovery codes.
 * Form security (nonce + edit_user capability) is handled by wp-admin/user-edit.php.
 */

defined( 'ABSPATH' ) || exit;

class Tickalo_2FA_Profile {

	const CODES_PREFIX = 'tk2fa_codes_'; // One-time display of new recovery codes.
	const CODES_TTL    = 600;
	const SECTION_ID   = 'tickalo-2fa';

	const QRCODE_LIB_VERSION = '1.4.4'; // Bundled locally: no CDN on a page that shows the secret.
	const ASSETS_VERSION     = '1.1.0';

	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'render' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'render' ) );
		add_action( 'user_profile_update_errors', array( __CLASS__, 'save' ), 10, 3 );
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
	}

	/**
	 * QR scripts only on "Your profile" while 2FA is still being set up.
	 */
	public static function enqueue_scripts( $hook ) {
		if ( 'profile.php' !== $hook || Tickalo_2FA_User::is_enabled( get_current_user_id() ) ) {
			return;
		}

		wp_enqueue_script( 'tickalo-2fa-qrcode', plugins_url( 'js/qrcode.js', __FILE__ ), array(), self::QRCODE_LIB_VERSION, true );
		wp_enqueue_script( 'tickalo-2fa-qr', plugins_url( 'js/tickalo-2fa-qr.js', __FILE__ ), array( 'tickalo-2fa-qrcode' ), self::ASSETS_VERSION, true );
	}

	public static function render( $user ) {
		$is_own = get_current_user_id() === (int) $user->ID;
		?>
		<h2 id="<?php echo esc_attr( self::SECTION_ID ); ?>"><?php esc_html_e( 'Verificación en dos pasos (2FA)', 'mp-profit' ); ?></h2>
		<?php
		if ( $is_own ) {
			self::render_new_recovery_codes( $user->ID );
		}

		if ( Tickalo_2FA_User::is_enabled( $user->ID ) ) {
			self::render_enabled( $user->ID, $is_own );
		} elseif ( $is_own ) {
			self::render_setup( $user );
		} else {
			echo '<p>' . esc_html__( 'Este usuario no tiene activada la verificación en dos pasos.', 'mp-profit' ) . '</p>';
		}
	}

	public static function save( $errors, $update, $user ) {
		if ( ! $update || empty( $user->ID ) ) {
			return;
		}

		$user_id = (int) $user->ID;

		if ( get_current_user_id() === $user_id ) {
			self::save_own( $errors, $user_id );
		} elseif ( current_user_can( 'edit_users' ) && ! empty( $_POST['tickalo_2fa_admin_disable'] ) ) {
			Tickalo_2FA_User::disable( $user_id );
		}
	}

	/**
	 * Reminds administrators without 2FA to enable it.
	 */
	public static function admin_notice() {
		$screen = get_current_screen();
		if ( ! current_user_can( 'manage_options' ) || Tickalo_2FA_User::is_enabled( get_current_user_id() ) || ( $screen && 'profile' === $screen->id ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Tu cuenta de administrador no tiene activada la verificación en dos pasos.', 'mp-profit' ),
			esc_url( admin_url( 'profile.php#' . self::SECTION_ID ) ),
			esc_html__( 'Activarla ahora', 'mp-profit' )
		);
	}

	private static function save_own( $errors, $user_id ) {
		$code = Tickalo_2FA_Login::posted_string( 'tickalo_2fa_code' );

		if ( ! Tickalo_2FA_User::is_enabled( $user_id ) ) {
			if ( '' === $code ) {
				return;
			}

			$codes = Tickalo_2FA_User::enable( $user_id, $code );
			if ( false === $codes ) {
				$errors->add( 'tickalo_2fa_invalid', __( '<strong>ERROR</strong>: El código de verificación no es correcto. La verificación en dos pasos no se ha activado.', 'mp-profit' ) );
				return;
			}

			set_transient( self::CODES_PREFIX . $user_id, $codes, self::CODES_TTL );
			return;
		}

		$disable    = ! empty( $_POST['tickalo_2fa_disable'] );
		$regenerate = ! empty( $_POST['tickalo_2fa_regenerate'] );
		if ( ! $disable && ! $regenerate ) {
			return;
		}

		// Changing 2FA requires a current code, so a stolen session cannot remove it.
		if ( ! Tickalo_2FA_User::verify( $user_id, $code ) ) {
			$errors->add( 'tickalo_2fa_invalid', __( '<strong>ERROR</strong>: Introduce un código de verificación válido para modificar la verificación en dos pasos.', 'mp-profit' ) );
			return;
		}

		if ( $disable ) {
			Tickalo_2FA_User::disable( $user_id );
		} else {
			set_transient( self::CODES_PREFIX . $user_id, Tickalo_2FA_User::regenerate_recovery_codes( $user_id ), self::CODES_TTL );
		}
	}

	private static function render_setup( $user ) {
		$secret = Tickalo_2FA_User::get_pending_secret( $user->ID );
		$issuer = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$uri    = Tickalo_2FA_Totp::provisioning_uri( $secret, $user->user_login, $issuer );
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( '1. Añade la cuenta', 'mp-profit' ); ?></th>
				<td>
					<p><?php esc_html_e( 'Escanea este código QR con tu aplicación de autenticación (Google Authenticator, Authy, Microsoft Authenticator…):', 'mp-profit' ); ?></p>
					<div id="tickalo-2fa-qr" data-uri="<?php echo esc_attr( $uri ); ?>"></div>
					<p><?php esc_html_e( 'Si no puedes escanearlo, elige "Introducir clave de configuración" en la aplicación y escribe esta clave:', 'mp-profit' ); ?></p>
					<p><code style="font-size:1.2em;letter-spacing:1px;"><?php echo esc_html( trim( chunk_split( $secret, 4, ' ' ) ) ); ?></code></p>
					<p class="description"><?php esc_html_e( 'Tipo: basada en tiempo. Desde el móvil también puedes pulsar:', 'mp-profit' ); ?>
						<a href="<?php echo esc_attr( $uri ); ?>"><?php esc_html_e( 'abrir en la aplicación', 'mp-profit' ); ?></a></p>
				</td>
			</tr>
			<tr>
				<th><label for="tickalo_2fa_code"><?php esc_html_e( '2. Confirma el código', 'mp-profit' ); ?></label></th>
				<td>
					<input type="text" name="tickalo_2fa_code" id="tickalo_2fa_code" class="regular-text" inputmode="numeric" autocomplete="off" />
					<p class="description"><?php esc_html_e( 'Escribe el código de 6 dígitos que muestra la aplicación y pulsa "Actualizar perfil".', 'mp-profit' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	private static function render_enabled( $user_id, $is_own ) {
		$remaining = Tickalo_2FA_User::count_recovery_codes( $user_id );
		?>
		<table class="form-table">
			<tr>
				<th><?php esc_html_e( 'Estado', 'mp-profit' ); ?></th>
				<td>
					<p><strong><?php esc_html_e( 'Activada', 'mp-profit' ); ?></strong> —
					<?php echo esc_html( sprintf( __( 'quedan %d códigos de recuperación.', 'mp-profit' ), $remaining ) ); ?></p>
				</td>
			</tr>
			<?php if ( $is_own ) : ?>
				<tr>
					<th><?php esc_html_e( 'Cambios', 'mp-profit' ); ?></th>
					<td>
						<label><input type="checkbox" name="tickalo_2fa_regenerate" value="1" /> <?php esc_html_e( 'Generar nuevos códigos de recuperación', 'mp-profit' ); ?></label><br />
						<label><input type="checkbox" name="tickalo_2fa_disable" value="1" /> <?php esc_html_e( 'Desactivar la verificación en dos pasos', 'mp-profit' ); ?></label>
						<p><input type="text" name="tickalo_2fa_code" class="regular-text" inputmode="numeric" autocomplete="off" placeholder="<?php esc_attr_e( 'Código actual', 'mp-profit' ); ?>" /></p>
						<p class="description"><?php esc_html_e( 'Para cualquiera de estos cambios necesitas un código válido de la aplicación o de recuperación.', 'mp-profit' ); ?></p>
					</td>
				</tr>
			<?php elseif ( current_user_can( 'edit_users' ) ) : ?>
				<tr>
					<th><?php esc_html_e( 'Desactivar', 'mp-profit' ); ?></th>
					<td>
						<label><input type="checkbox" name="tickalo_2fa_admin_disable" value="1" /> <?php esc_html_e( 'Desactivar la verificación en dos pasos de este usuario (p. ej. si ha perdido el móvil)', 'mp-profit' ); ?></label>
					</td>
				</tr>
			<?php endif; ?>
		</table>
		<?php
	}

	private static function render_new_recovery_codes( $user_id ) {
		$key   = self::CODES_PREFIX . $user_id;
		$codes = get_transient( $key );
		if ( ! is_array( $codes ) ) {
			return;
		}

		delete_transient( $key );
		?>
		<div class="notice notice-success inline">
			<p><strong><?php esc_html_e( 'Guarda estos códigos de recuperación en un lugar seguro. Cada uno sirve una sola vez y no se volverán a mostrar:', 'mp-profit' ); ?></strong></p>
			<p><code><?php echo implode( '</code> &nbsp; <code>', array_map( 'esc_html', $codes ) ); ?></code></p>
		</div>
		<?php
	}
}
