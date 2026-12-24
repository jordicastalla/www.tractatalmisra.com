<?php
/**
 * Seguretat: tanca el que WordPress deixa obert de sèrie i esta web no gasta.
 *
 * No substituïx les contrasenyes bones, les actualitzacions ni les còpies de seguretat: només fa que la web
 * ensenye menys i que provar contrasenyes a l'engròs coste molt més. Si alguna cosa xocara amb un altre plugin,
 * s'apaga sencer des de wp-config.php: define( 'TRACTAT_SENSE_SEGURETAT', true ).
 * El que depén del servidor es mira en «El Tractat → Seguretat» (inc/seguretat-pantalla.php).
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'TRACTAT_SENSE_SEGURETAT' ) && TRACTAT_SENSE_SEGURETAT ) {
	return;
}

// Ningú edita fitxers PHP des de l'escriptori: és el primer que busca qui entra amb una contrasenya robada.
defined( 'DISALLOW_FILE_EDIT' ) || define( 'DISALLOW_FILE_EDIT', true );

/* ---------- Capçaleres ---------- */

add_filter(
	'wp_headers',
	static function ( array $c, WP $wp ): array {
		unset( $c['X-Pingback'] );
		$c['X-Content-Type-Options'] = 'nosniff';
		$c['Referrer-Policy']        = 'strict-origin-when-cross-origin';
		$c['Permissions-Policy']     = 'camera=(), microphone=(), geolocation=(), payment=(), usb=()';
		$csp                         = "object-src 'none'; base-uri 'self'";
		if ( empty( $wp->query_vars['embed'] ) ) { // Una notícia sí que es pot incrustar en una altra web, en la seua versió curta.
			$c['X-Frame-Options'] = 'SAMEORIGIN';
			$csp                 .= "; frame-ancestors 'self'";
		}
		$c['Content-Security-Policy'] = $csp . ( is_ssl() ? '; upgrade-insecure-requests' : '' );
		return $c;
	},
	10,
	2
);
add_action( 'send_headers', static fn() => headers_sent() || header_remove( 'X-Powered-By' ) );

// La versió de WordPress no ix en els canals RSS (en les pàgines ja la lleva el tema).
add_filter( 'the_generator', '__return_empty_string' );

/* ---------- XML-RPC: la porta antiga per on es proven contrasenyes a milers ---------- */

// Barrada del tot. L'única excepció és Jetpack, que la gasta per a parlar amb WordPress.com: llavors es queda sense entrada ni «pingbacks».
add_action(
	'init',
	static function () {
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST && ! class_exists( 'Jetpack' ) ) {
			status_header( 403 );
			exit;
		}
	},
	0
);
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'xmlrpc_methods',
	static fn( array $m ) => array_filter( $m, static fn( string $nom ) => ! str_starts_with( $nom, 'pingback.' ), ARRAY_FILTER_USE_KEY )
);
add_filter( 'pings_open', '__return_false' );

/* ---------- Noms d'usuari ---------- */

// La llista d'usuaris, només per a qui treballa en la web.
add_filter(
	'rest_pre_dispatch',
	static function ( $r, $_servidor, WP_REST_Request $peticio ) {
		return preg_match( '#^/wp/v2/users(/|$)#i', $peticio->get_route() ) && ! current_user_can( 'edit_posts' )
			? new WP_Error( 'rest_forbidden', __( 'No tens permís per a veure açò.', 'tractat-core' ), array( 'status' => rest_authorization_required_code() ) )
			: $r;
	},
	10,
	3
);

// «?author=1» i «/author/nom» porten a les notícies: totes les signa l'Associació.
add_action(
	'template_redirect',
	static function () {
		if ( is_author() || isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$noticies = (int) get_option( 'page_for_posts' );
			wp_safe_redirect( $noticies ? (string) get_permalink( $noticies ) : home_url( '/' ), 301, 'Tractat' );
			exit;
		}
	},
	0
);
add_filter( 'wp_sitemaps_add_provider', static fn( $p, string $nom ) => 'users' === $nom ? false : $p, 10, 2 );
add_filter( 'the_author', static fn( $nom ) => is_feed() ? get_bloginfo( 'name' ) : $nom );
add_filter(
	'oembed_response_data',
	static function ( array $d ): array {
		$d['author_name'] = get_bloginfo( 'name' );
		$d['author_url']  = home_url( '/' );
		return $d;
	}
);

/* ---------- Entrada a l'escriptori ---------- */

const TRACTAT_INTENTS = 6;

/** Clau dels intents fallits: un resum irreversible de la connexió i el nom. No es guarda cap IP. */
function tractat_clau_intents( string $usuari ): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'tractat_e_' . substr( hash_hmac( 'sha256', $ip . '|' . mb_strtolower( trim( $usuari ) ), wp_salt() ), 0, 24 );
}

add_filter(
	'authenticate',
	static function ( $qui, $usuari ) {
		if ( ! is_string( $usuari ) || '' === $usuari ) {
			return $qui;
		}
		if ( (int) get_transient( tractat_clau_intents( $usuari ) ) >= TRACTAT_INTENTS ) {
			return new WP_Error( 'tractat_massa_intents', __( '<strong>Massa intents.</strong> Espera un quart d\'hora i torna a provar-ho.', 'tractat-core' ) );
		}
		// El mateix avís tant si falla el nom com la contrasenya: així no se sap quins noms existixen.
		if ( is_wp_error( $qui ) && array_intersect( array( 'invalid_username', 'invalid_email', 'incorrect_password' ), $qui->get_error_codes() ) ) {
			return new WP_Error(
				'incorrect_password',
				sprintf(
					/* translators: %s: adreça per a recuperar la contrasenya */
					__( '<strong>El nom o la contrasenya no són correctes.</strong> <a href="%s">Has oblidat la contrasenya?</a>', 'tractat-core' ),
					esc_url( wp_lostpassword_url() )
				)
			);
		}
		return $qui;
	},
	99,
	2
);
add_action(
	'wp_login_failed',
	static function ( $usuari, $error = null ) {
		if ( ! is_string( $usuari ) || '' === $usuari || ( is_wp_error( $error ) && 'incorrect_password' !== $error->get_error_code() ) ) {
			return;
		}
		$clau = tractat_clau_intents( $usuari );
		set_transient( $clau, (int) get_transient( $clau ) + 1, 15 * MINUTE_IN_SECONDS );
	},
	10,
	2
);
add_action( 'wp_login', static fn( $usuari ) => delete_transient( tractat_clau_intents( (string) $usuari ) ) );
add_filter( 'shake_error_codes', static fn( array $c ) => array( ...$c, 'tractat_massa_intents' ) );
