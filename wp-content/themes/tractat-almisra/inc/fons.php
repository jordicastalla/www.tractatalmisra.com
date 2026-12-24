<?php
/**
 * Capçaleres il·lustrades i dibuix del peu. Si no se'n tria cap, queden el teló i el campament del tema.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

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
			return $html;
		}
		// La imatge ompli una caixa més alta que ella en pantalles estretes: l'amplària real ix de l'altura.
		$prop   = max( 1, $mides[1] / max( 1, $mides[2] ) );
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
			)
		);
		$p = new WP_HTML_Tag_Processor( $html );
		if ( ! $p->next_tag() ) {
			return $html;
		}
		$p->add_class( $cap ? 'cap--imatge' : 'peu--imatge' );
		return (string) preg_replace_callback( '/^\s*<[^>]+>/', static fn( $m ) => $m[0] . $imatge, $p->get_updated_html(), 1 );
	},
	10,
	2
);
