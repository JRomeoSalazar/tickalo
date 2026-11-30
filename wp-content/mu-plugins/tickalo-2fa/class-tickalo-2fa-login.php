<?php
/**
 * Second login step: after a valid user/password, users with 2FA enabled
 * must enter a TOTP or recovery code before the auth cookie is set.
 */

defined( 'ABSPATH' ) || exit;

class Tickalo_2FA_Login {

	const ACTION           = 'tickalo_2fa';
	const TRANSIENT_PREFIX = 'tk2fa_login_';
	const TOKEN_TTL        = 300; // 5 minutes to enter the code.
	const MAX_ATTEMPTS     = 5;   // Per login attempt; the user lockout also applies.

	public static function init() {
		// Runs after core user/password checks (priority 20) and the reCAPTCHA filter (21).
		add_filter( 'authenticate', array( __CLASS__, 'intercept' ), 99, 3 );
		add_action( 'login_form_' . self::ACTION, array( __CLASS__, 'handle_code' ) );
	}

	/**
	 * Stops the login of 2FA users and shows the code form instead.
	 */
	public static function intercept( $user, $username, $password ) {
		// Only password logins: cookie re-authentication arrives with empty credentials.
		if ( ! ( $user instanceof WP_User ) || empty( $username ) || empty( $password ) ) {
			return $user;
		}

		if ( ! Tickalo_2FA_User::is_enabled( $user->ID ) ) {
			return $user;
		}

		// XML-RPC and any other non-interactive login cannot do the second step.
		if ( ! self::is_interactive_login() ) {
			return new WP_Error( 'tickalo_2fa_required', __( '<strong>ERROR</strong>: Esta cuenta requiere verificación en dos pasos.', 'mp-profit' ) );
		}

		$redirect_to = isset( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : '';
		$token       = self::create_pending_login( $user->ID, ! empty( $_POST['rememberme'] ), $redirect_to );

		self::render_form( $token );
	}

	/**
	 * Handles the POST of the code form (wp-login.php?action=tickalo_2fa).
	 */
	public static function handle_code() {
		if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}

		$token   = preg_replace( '/[^0-9a-f]/', '', self::posted_string( 'tickalo_2fa_token' ) );
		$code    = self::posted_string( 'tickalo_2fa_code' );
		$key     = self::TRANSIENT_PREFIX . md5( $token );
		$pending = ( '' === $token ) ? false : get_transient( $key );

		if ( ! is_array( $pending ) || Tickalo_2FA_User::is_locked( $pending['user_id'] ) ) {
			delete_transient( $key );
			self::render_expired();
		}

		if ( Tickalo_2FA_User::verify( $pending['user_id'], $code ) ) {
			delete_transient( $key );
			self::complete_login( $pending );
		}

		$pending['attempts']++;
		if ( $pending['attempts'] >= self::MAX_ATTEMPTS ) {
			delete_transient( $key );
			self::render_expired();
		}

		set_transient( $key, $pending, self::TOKEN_TTL );
		self::render_form( $token, new WP_Error( 'tickalo_2fa_invalid', __( '<strong>ERROR</strong>: Código incorrecto.', 'mp-profit' ) ) );
	}

	/**
	 * Reads a scalar POST field (ignores arrays sent to break validation).
	 */
	public static function posted_string( $field ) {
		return ( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ) ? wp_unslash( $_POST[ $field ] ) : '';
	}

	/**
	 * True when the login form of wp-login.php is being processed. We check for
	 * login_header() instead of $pagenow because iThemes "Hide Backend" includes
	 * wp-login.php from index.php under a custom slug.
	 */
	private static function is_interactive_login() {
		return ! ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
			&& function_exists( 'login_header' )
			&& 'POST' === $_SERVER['REQUEST_METHOD'];
	}

	/**
	 * Stores the half-finished login. Only a hash of the token is used as key.
	 *
	 * @return string Random token sent to the browser in the form.
	 */
	private static function create_pending_login( $user_id, $remember, $redirect_to ) {
		$token = bin2hex( random_bytes( 32 ) );

		set_transient( self::TRANSIENT_PREFIX . md5( $token ), array(
			'user_id'     => (int) $user_id,
			'remember'    => (bool) $remember,
			'redirect_to' => $redirect_to,
			'attempts'    => 0,
		), self::TOKEN_TTL );

		return $token;
	}

	private static function complete_login( $pending ) {
		$user = get_userdata( $pending['user_id'] );
		if ( ! $user ) {
			self::render_expired();
		}

		wp_set_auth_cookie( $user->ID, $pending['remember'] );

		/** This action is documented in wp-includes/user.php */
		do_action( 'wp_login', $user->user_login, $user );

		$requested   = $pending['redirect_to'];
		$redirect_to = apply_filters( 'login_redirect', $requested ? $requested : admin_url(), $requested, $user );

		wp_safe_redirect( $redirect_to );
		exit;
	}

	private static function render_expired() {
		$error = new WP_Error( 'tickalo_2fa_expired', sprintf(
			/* translators: %s: login URL */
			__( '<strong>ERROR</strong>: La verificación ha caducado o se ha bloqueado por demasiados intentos. <a href="%s">Vuelve a iniciar sesión</a>.', 'mp-profit' ),
			esc_url( wp_login_url() )
		) );

		login_header( __( 'Verificación en dos pasos', 'mp-profit' ), '', $error );
		login_footer();
		exit;
	}

	private static function render_form( $token, $error = null ) {
		nocache_headers();

		$message = '<p class="message">' . esc_html__( 'Introduce el código de 6 dígitos de tu aplicación de autenticación o uno de tus códigos de recuperación.', 'mp-profit' ) . '</p>';
		login_header( __( 'Verificación en dos pasos', 'mp-profit' ), $message, $error );
		?>
		<form name="tickalo_2fa_form" id="loginform" action="<?php echo esc_url( site_url( 'wp-login.php?action=' . self::ACTION, 'login_post' ) ); ?>" method="post" autocomplete="off">
			<input type="hidden" name="tickalo_2fa_token" value="<?php echo esc_attr( $token ); ?>" />
			<p>
				<label for="tickalo_2fa_code"><?php esc_html_e( 'Código de verificación', 'mp-profit' ); ?><br />
				<input type="text" name="tickalo_2fa_code" id="tickalo_2fa_code" class="input" size="20" inputmode="numeric" autocomplete="one-time-code" /></label>
			</p>
			<p class="submit">
				<input type="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Verificar', 'mp-profit' ); ?>" />
			</p>
		</form>
		<?php
		login_footer( 'tickalo_2fa_code' );
		exit;
	}
}
