<?php
/**
 * Capçaleres il·lustrades i dibuix del peu. Si no se'n tria cap, queden el teló i el campament del tema.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

/** Dibuix del peu que ve amb el tema. En mòbil només se'n veu un tros i n'hi ha prou amb la còpia menuda. */
function tractat_campament(): string {
	return sprintf(
		'<img class="peu__imatge" src="%1$s" srcset="%2$s 1400w, %1$s 2336w" sizes="(max-width:48rem) 28rem, 100vw" width="2336" height="780" alt="" loading="lazy" decoding="async">',
		esc_url( get_theme_file_uri( 'assets/img/campament.webp' ) ),
		esc_url( get_theme_file_uri( 'assets/img/campament-1400.webp' ) )
	);
}

// Text de la pàgina no trobada. Es canvia en El Tractat → Textos i imatges; este és el de reserva.
// Igual amb la cerca sense resultats.
add_filter(
	'render_block_tractat/sincronitzat',
	static function ( string $html, array $bloc ): string {
		if ( '' !== trim( $html ) ) {
			return $html;
		}
		return match ( $bloc['attrs']['slug'] ?? '' ) {
			'pagina-404'  => '<div class="tractat-sincronitzat"><h1 class="wp-block-heading">404</h1><p class="globus"><strong>Xè!</strong><br>A nengun senyor del món li donarem la ciutat de Xàtiva</p></div>',
			'cerca-buida' => '<div class="tractat-sincronitzat"><p>No hem trobat res amb estes paraules. Prova amb un any, un nom o un personatge.</p></div>',
			default       => $html,
		};
	},
	10,
	2
);

add_filter(
	'render_block_core/group',
	static function ( string $html, array $bloc ): string {
		$classes = explode( ' ', $bloc['attrs']['className'] ?? '' );
		$cap     = in_array( 'cap', $classes, true );
		if ( ! $cap && ! in_array( 'peu', $classes, true ) ) {
			return $html;
		}
		$id    = (int) apply_filters( 'tractat_imatge_fons', 0, $cap ? 'cap' : 'peu' );
		$mides = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
		if ( ! $mides ) {
			return $cap ? $html : (string) preg_replace_callback( '/^\s*<[^>]+>/', static fn( $m ) => $m[0] . tractat_campament(), $html, 1 );
		}
		// La imatge ompli una caixa més alta que ella en pantalles estretes: l'amplària real ix de l'altura.
		$prop   = max( 1, $mides[1] / max( 1, $mides[2] ) );
		$focus  = (string) get_post_meta( $id, '_tractat_focus', true );
		$imatge = wp_get_attachment_image(
			$id,
			'full',
			false,
			array(
				'class'         => $cap ? 'cap__imatge' : 'peu__imatge',
				'alt'           => '',
				'sizes'         => sprintf( '(max-width:48rem) %drem, 100vw', max( 48, ceil( ( $cap ? 24 : 15 ) * $prop ) ) ),
				'loading'       => $cap ? 'eager' : 'lazy',
				'fetchpriority' => $cap ? 'high' : 'auto',
				'decoding'      => 'async',
			) + ( $cap && preg_match( '/^\d{1,3}%$/', $focus ) ? array( 'style' => '--x:' . $focus ) : array() )
		);
		$p = new WP_HTML_Tag_Processor( $html );
		if ( ! $p->next_tag() ) {
			return $html;
		}
		if ( $cap ) {
			$p->add_class( 'cap--imatge' );
		}
		return (string) preg_replace_callback( '/^\s*<[^>]+>/', static fn( $m ) => $m[0] . $imatge, $p->get_updated_html(), 1 );
	},
	10,
	2
);
