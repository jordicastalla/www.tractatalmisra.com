<?php
/**
 * Imatges de fons: capçaleres il·lustrades de cada pàgina i el dibuix del peu.
 *
 * Les pàgines usen la seua imatge destacada; les llistes, la pàgina d'error i el peu, que no són pàgines,
 * es guarden en l'opció «tractat_fons». El tema demana la imatge amb el filtre «tractat_imatge_fons».
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/** Llocs que no són pàgines: clau => nom. */
function tractat_fons_llocs(): array {
	return array(
		'peu'      => __( 'Peu de totes les pàgines (el campament)', 'tractat-core' ),
		'noticies' => __( 'Capçalera de Notícies', 'tractat-core' ),
		'cartell'  => __( 'Capçalera de Cartelleria', 'tractat-core' ),
		'actor'    => __( 'Capçalera de Qui ho fem', 'tractat-core' ),
		'cerca'    => __( 'Capçalera de la cerca', 'tractat-core' ),
		'error'    => __( 'Pàgina no trobada', 'tractat-core' ),
	);
}

/** Imatge triada per a un lloc, o 0. */
function tractat_fons( string $lloc ): int {
	$id = (int) ( ( (array) get_option( 'tractat_fons', array() ) )[ $lloc ] ?? 0 );
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

add_filter(
	'tractat_imatge_fons',
	static function ( int $id, string $lloc ): int {
		if ( 'peu' === $lloc ) {
			return tractat_fons( 'peu' );
		}
		return match ( true ) {
			is_page() && ! is_front_page()                                => (int) get_post_thumbnail_id( get_queried_object_id() ),
			is_home() || is_category() || is_tag() || is_date()           => tractat_fons( 'noticies' ),
			is_post_type_archive( 'cartell' ) || is_tax( 'autor_cartell' ) => tractat_fons( 'cartell' ),
			is_post_type_archive( 'actor' )                               => tractat_fons( 'actor' ),
			is_404()                                                      => tractat_fons( 'error' ),
			is_search()                                                   => tractat_fons( 'cerca' ),
			default                                                       => 0,
		};
	},
	10,
	2
);
