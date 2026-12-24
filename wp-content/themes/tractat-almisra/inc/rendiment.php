<?php
/**
 * Neteja de la capçalera i precàrrega: només el que la pàgina necessita.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'rest_output_link_wp_head' );
remove_action( 'template_redirect', 'rest_output_link_header', 11 );
remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
add_filter( 'emoji_svg_url', '__return_false' );

// Sense comentaris no fan falta els feeds de comentaris.
add_filter( 'feed_links_show_comments_feed', '__return_false' );

/** Les fonts de base es precarreguen. Tangerine només es demana on hi ha una cita. */
add_action(
	'wp_head',
	static function () {
		// La lletra dels títols, la primera. En la portada, la del text s'espera un instant perquè la foto gran arribe abans.
		$fonts = array( tractat_te_lletra() ? 'tractat-campmirra' : 'texturina-titols-wght-normal' );
		if ( ! is_front_page() ) {
			$fonts[] = 'alegreya-wght-normal';
		}
		foreach ( $fonts as $f ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_theme_file_uri( "assets/fonts/$f.woff2" ) ) );
		}
		echo '<meta name="theme-color" content="#120f12">' . "\n";
	},
	2
);

/** jQuery no es carrega en les visites. Si un plugin el necessita, WordPress el torna a afegir com a dependència. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_dequeue_style( 'classic-theme-styles' );
		if ( ! is_user_logged_in() ) {
			wp_dequeue_script( 'jquery' );
			wp_dequeue_style( 'dashicons' );
		}
	},
	100
);

/**
 * La imatge de la portada és la més gran de la pantalla: es demana la primera i amb la mida justa.
 * En vertical, l'amplària que cal depén de l'alçària (la foto ocupa el 66 %) i no de l'ample de la pantalla. Es declara un poc
 * menys (52): la foto va davall d'un degradat fosc i en mòbils mitjans n'hi ha prou amb la còpia de 1024 px.
 */
add_filter(
	'render_block_core/cover',
	static function ( string $html, array $bloc ) {
		$id = (int) ( $bloc['attrs']['id'] ?? 0 );
		if ( ! $id || ! str_contains( $bloc['attrs']['className'] ?? '', 'portada' ) ) {
			return $html;
		}
		$p = new WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'img' ) ) {
			$meta   = wp_get_attachment_metadata( $id );
			$src    = (string) $p->get_attribute( 'src' );
			$dim    = array( (int) $p->get_attribute( 'width' ) ?: (int) ( $meta['width'] ?? 0 ), (int) $p->get_attribute( 'height' ) ?: (int) ( $meta['height'] ?? 0 ) );
			$srcset = $dim[0] && is_array( $meta ) ? wp_calculate_image_srcset( $dim, $src, $meta, $id ) : '';
			$p->set_attribute( 'fetchpriority', 'high' );
			$p->set_attribute( 'decoding', 'async' );
			$p->remove_attribute( 'loading' );
			if ( $srcset ) {
				$p->set_attribute( 'srcset', $srcset );
				$p->set_attribute( 'sizes', '(orientation: portrait) ' . (int) round( 66 * $dim[0] / max( 1, $dim[1] ) ) . 'svh, 100vw' );
			}
			$html = $p->get_updated_html();
		}
		return $html;
	},
	20,
	2
);

// En la portada, la foto gran ompli la primera pantalla: la resta d'imatges esperen a fer falta i no li lleven velocitat.
add_filter( 'wp_omit_loading_attr_threshold', static fn( $n ) => is_front_page() ? 0 : $n );

/** En català, «de abril» s'escriu «d'abril» també amb el paquet «Català (Valencià)». */
add_filter( 'wp_date', static fn( string $d ) => str_starts_with( get_locale(), 'ca' ) ? preg_replace( '/\bde ([ao])/iu', "d'$1", $d ) : $d );
