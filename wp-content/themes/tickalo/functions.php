<?php
/**
 * Created by PhpStorm.
 * User: Jorge
 * Date: 09/12/2016
 * Time: 13:38
 */

/**
 * Enqueue styles
 */
function tickalo_enqueue_styles() {
	$parent_style = 'mp-profit-style'; // This is 'twentyfifteen-style' for the Twenty Fifteen theme.
	wp_enqueue_style( $parent_style, get_template_directory_uri() . '/style.css' );
	wp_enqueue_style( 'tickalo-style',
		get_stylesheet_directory_uri() . '/style.css',
		array( $parent_style ),
		wp_get_theme()->get( 'Version' )
	);
	wp_enqueue_style( 'tickalo-style-main', get_stylesheet_directory_uri() . '/css/tickalo-style.min.css', array( 'mp-profit-main' ), mp_profit_get_theme_version(), 'all' );
	wp_enqueue_script( 'mp-tickalo-script', get_stylesheet_directory_uri() . '/js/tickalo.min.js', array( 'mp-profit-script', 'flexslider' ), mp_profit_get_theme_version(), false );
}

add_action( 'wp_enqueue_scripts', 'tickalo_enqueue_styles' );

/* ****************** PUNTOS DE VENTA ******************  */
/**
 * Add Punto de Venta custom post type
 */
function tickalo_punto_de_venta_register() {
	$args = array(
		'label'           => __( 'Puntos de Venta', 'mp-profit' ),
		'singular_label'  => __( 'Punto de Venta', 'mp-profit' ),
		'public'          => true,
		'show_ui'         => true,
		'capability_type' => 'post',
		'hierarchical'    => false,
		'rewrite'         => true,
		'supports'        => array( 'title', 'editor', 'thumbnail' )
	);
	register_post_type( 'puntos-de-venta', $args );
}

add_action( 'init', 'tickalo_punto_de_venta_register' );

/**
 * Add Puntos de Venta custom html
 */
function tickalo_punto_de_venta_get_html() {
	?>
	<section id="puntos-de-venta" class="services-section white-section default-section">
		<div class="container">
			<div class="section-content">
				<!-- Title -->
				<h2 class="section-title">Puntos de Venta</h2>

				<!-- Subtitle -->
				<div class="section-subtitle">Soluciones Profesionales para todo tipo de Negocio</div>

				<!-- Puntos de Venta list -->
				<?php
				$args   = array(
					'post_type'      => 'puntos-de-venta',
					'posts_per_page' => 6
				);
				$prizes = new WP_Query( $args );
				if ( $prizes->have_posts() ) {
					?>
					<div class="service-list">
						<div class="row">
							<?php
							$i = 0;
							while ( $prizes->have_posts() ) {
								$prizes->the_post();
								if ( $i == 3 ):
									echo '<div class = "clearfix visible-lg-block visible-md-block visible-sm-block"></div >';
								endif;
								?>
								<div class="service-box  col-xs-6 col-sm-4 col-md-4 col-lg-4">
									<a href="<?php the_permalink(); ?>" class="service-content">
										<?php
										if ( has_post_thumbnail() ) {
											the_post_thumbnail( 'mp-profit-thumb-related' );
										} else {
											?>
											<div class="service-empty-thumbnail">
												<span class="date-post"><?php the_time( 'F j, Y' ); ?></span>
											</div>
											<?php
										}
										?>
										<div class="service-hover">
											<div class="hover-content">
												<div>
													<h5 class="service-title"><?php the_title(); ?></h5>
													<hr class="service-line">
													<div class="service-entry">
														<?php the_excerpt(); ?>
													</div>
												</div>
											</div>
										</div>
									</a>
								</div>
								<?php
								$i++;
							}
							?>
						</div>
					</div>
					<?php
				} ?>

			</div>
		</div>
	</section>
	<?php
}

add_action( 'tickalo_section_punto_de_venta', 'tickalo_punto_de_venta_get_html' );


/* ****************** SECTORES ******************  */
/**
 * Add Sector custom post type
 */
function tickalo_sectores_register() {
	$args = array(
		'label'           => __( 'Sectores', 'mp-profit' ),
		'singular_label'  => __( 'Sector', 'mp-profit' ),
		'public'          => true,
		'show_ui'         => true,
		'capability_type' => 'post',
		'hierarchical'    => false,
		'rewrite'         => true,
		'supports'        => array( 'title', 'editor', 'thumbnail' )
	);
	register_post_type( 'sector', $args );
}

add_action( 'init', 'tickalo_sectores_register' );

/**
 * Add Sectores custom html
 */
function tickalo_sectores_get_html() {
	?>
	<section id="sectores" class="services-section white-section default-section">
		<div class="container">
			<div class="section-content">
				<!-- Title -->
				<h2 class="section-title">Sectores</h2>

				<!-- Subtitle -->
				<div class="section-subtitle">Un subtítulo glorioso</div>

				<!-- Sectores list -->
				<?php
				$args   = array(
					'post_type'      => 'sector',
					'posts_per_page' => 4
				);
				$prizes = new WP_Query( $args );
				if ( $prizes->have_posts() ) {
					?>
					<div class="service-list">
						<div class="row">
							<?php
							$i = 0;
							while ( $prizes->have_posts() ) {
								$prizes->the_post();
								if ( $i == 4 ):
									echo '<div class = "clearfix visible-lg-block visible-md-block visible-sm-block"></div >';
								endif;
								?>
								<div class="service-box  col-xs-6 col-sm-3 col-md-3 col-lg-3">
									<a href="<?php the_permalink(); ?>" class="service-content">
										<?php
										if ( has_post_thumbnail() ) {
											the_post_thumbnail( 'mp-profit-thumb-related' );
										} else {
											?>
											<div class="service-empty-thumbnail">
												<span class="date-post"><?php the_time( 'F j, Y' ); ?></span>
											</div>
											<?php
										}
										?>
										<div class="service-hover">
											<div class="hover-content">
												<div>
													<h5 class="service-title"><?php the_title(); ?></h5>
													<hr class="service-line">
													<div class="service-entry">
														<?php the_excerpt(); ?>
													</div>
												</div>
											</div>
										</div>
									</a>
								</div>
								<?php
								$i++;
							}
							?>
						</div>
					</div>
					<?php
				} ?>

			</div>
		</div>
	</section>
	<?php
}

add_action( 'tickalo_section_sectores', 'tickalo_sectores_get_html' );

/* ****************** SEGURIDAD ******************  */
/**
 * Add Seguridad custom post type
 */
function tickalo_seguridad_register() {
	$args = array(
		'label'           => __( 'Seguridad', 'mp-profit' ),
		'singular_label'  => __( 'Seguridad', 'mp-profit' ),
		'public'          => true,
		'show_ui'         => true,
		'capability_type' => 'post',
		'hierarchical'    => false,
		'rewrite'         => true,
		'supports'        => array( 'title', 'editor', 'thumbnail' )
	);
	register_post_type( 'seguridad', $args );
}

add_action( 'init', 'tickalo_seguridad_register' );

/**
 * Add Seguridad custom html
 */
function tickalo_seguridad_get_html() {
	?>
	<section id="seguridad" class="services-section seguridad-section white-section default-section">
		<div class="container">
			<div class="section-content">
				<!-- Title -->
				<h2 class="section-title">Seguridad</h2>

				<!-- Subtitle -->
				<div class="section-subtitle">Videovigilancia y controles de presencia</div>

				<!-- Seguridad list -->
				<?php
				$args   = array(
					'post_type'      => 'seguridad',
					'posts_per_page' => 3
				);
				$prizes = new WP_Query( $args );
				if ( $prizes->have_posts() ) {
					?>
					<div class="service-list">
						<div class="row">
							<?php
							$i = 0;
							while ( $prizes->have_posts() ) {
								$prizes->the_post(); ?>
								<div class="service-box col-xs-4 col-sm-4 col-md-4 col-lg-4">
									<a href="<?php the_permalink(); ?>" class="service-content">
										<?php
										if ( has_post_thumbnail() ) {
											the_post_thumbnail( 'mp-profit-thumb-related' );
										} else {
											?>
											<div class="service-empty-thumbnail">
												<span class="date-post"><?php the_time( 'F j, Y' ); ?></span>
											</div>
											<?php
										}
										?>
										<div class="service-hover">
											<div class="hover-content">
												<div>
													<h5 class="service-title"><?php the_title(); ?></h5>
													<hr class="service-line">
													<div class="service-entry">
														<?php the_excerpt(); ?>
													</div>
												</div>
											</div>
										</div>
									</a>
								</div>
								<?php
								$i++;
							}
							?>
						</div>
					</div>
					<?php
				} ?>

			</div>
		</div>
	</section>
	<?php
}

add_action( 'tickalo_section_seguridad', 'tickalo_seguridad_get_html' );

/* ****************** LOGIN RECAPTCHA ******************  */
/**
 * Check if reCAPTCHA is enabled (keys are configured)
 *
 * @return bool
 */
function tickalo_login_recaptcha_is_enabled() {
	$site_key   = get_theme_mod( 'mp_profit_contactus_sitekey' );
	$secret_key = get_theme_mod( 'mp_profit_contactus_secretkey' );

	return ! empty( $site_key ) && ! empty( $secret_key );
}

/**
 * Enqueue reCAPTCHA script on login page
 */
function tickalo_login_recaptcha_scripts() {
	if ( ! tickalo_login_recaptcha_is_enabled() ) {
		return;
	}

	wp_enqueue_script(
		'google-recaptcha',
		'https://www.google.com/recaptcha/api.js',
		array(),
		null,
		true
	);
}

add_action( 'login_enqueue_scripts', 'tickalo_login_recaptcha_scripts' );

/**
 * Add styles for reCAPTCHA widget on login page
 */
function tickalo_login_recaptcha_styles() {
	if ( ! tickalo_login_recaptcha_is_enabled() ) {
		return;
	}
	?>
	<style>
		.login .login-recaptcha {
			margin-bottom: 16px;
			display: flex;
			justify-content: center;
		}
		/* Scale down on smaller screens */
		@media screen and (max-width: 320px) {
            .login .login-recaptcha {
				transform: scale(0.9);
				transform-origin: center;
			}
		}
	</style>
	<?php
}

add_action( 'login_enqueue_scripts', 'tickalo_login_recaptcha_styles' );

/**
 * Display reCAPTCHA widget on login form
 */
function tickalo_login_recaptcha_display() {
	if ( ! tickalo_login_recaptcha_is_enabled() ) {
		return;
	}

	$site_key = esc_attr( get_theme_mod( 'mp_profit_contactus_sitekey' ) );
	?>
	<div class="login-recaptcha">
		<div class="g-recaptcha" data-sitekey="<?php echo $site_key; ?>"></div>
	</div>
	<?php
}

add_action( 'login_form', 'tickalo_login_recaptcha_display' );

/**
 * Verify reCAPTCHA response on login
 *
 * @param WP_User|WP_Error $user     User object or error from previous filters.
 * @param string           $username Username submitted.
 * @param string           $password Password submitted.
 *
 * @return WP_User|WP_Error
 */
function tickalo_login_recaptcha_verify( $user, $username, $password ) {
	// Skip if reCAPTCHA not enabled
	if ( ! tickalo_login_recaptcha_is_enabled() ) {
		return $user;
	}

	// Skip if already an error (e.g., wrong password)
	if ( is_wp_error( $user ) ) {
		return $user;
	}

	// Skip if no username provided (empty form submit)
	if ( empty( $username ) ) {
		return $user;
	}

	// Get reCAPTCHA response
	$recaptcha_response = isset( $_POST['g-recaptcha-response'] ) ? sanitize_text_field( $_POST['g-recaptcha-response'] ) : '';

	// Check if reCAPTCHA was completed
	if ( empty( $recaptcha_response ) ) {
		return new WP_Error(
			'recaptcha_empty',
			__( '<strong>ERROR</strong>: Por favor, completa el captcha para verificar que no eres un robot.', 'mp-profit' )
		);
	}

	// Verify with Google
	$secret_key = get_theme_mod( 'mp_profit_contactus_secretkey' );
	$response   = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', array(
		'body' => array(
			'secret'   => $secret_key,
			'response' => $recaptcha_response,
			'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( $_SERVER['REMOTE_ADDR'] ) : '',
		),
	) );

	// Check for request errors
	if ( is_wp_error( $response ) ) {
		// Log error but allow login (graceful degradation)
		error_log( 'Tickalo reCAPTCHA verification error: ' . $response->get_error_message() );
		return $user;
	}

	// Parse response
	$response_body = wp_remote_retrieve_body( $response );
	$result        = json_decode( $response_body, true );

	// Check verification result
	if ( empty( $result['success'] ) ) {
		return new WP_Error(
			'recaptcha_failed',
			__( '<strong>ERROR</strong>: La verificación del captcha ha fallado. Por favor, inténtalo de nuevo.', 'mp-profit' )
		);
	}

	return $user;
}

add_filter( 'authenticate', 'tickalo_login_recaptcha_verify', 21, 3 );