<?php
/**
 * Detalls de l'elenc, els cartells, les galeries i els arxius.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

/** En els resultats de la cerca, la data només té sentit en les notícies. */
add_filter(
	'render_block_core/post-date',
	static function ( string $html, array $_b, WP_Block $bloc ) {
		$tipus = $bloc->context['postType'] ?? get_post_type();
		return is_search() && 'post' !== $tipus ? '' : $html;
	},
	10,
	3
);

/** Títols d'arxiu sense «Categoria:» ni «Arxiu:». */
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/** En la llista completa de l'elenc, cada grup obri amb el seu nom. */
add_filter(
	'render_block_core/post-template',
	static function ( string $html ) {
		if ( ! is_post_type_archive( 'actor' ) || ! str_contains( $html, 'grup-' ) ) {
			return $html;
		}
		$termes = get_terms( array( 'taxonomy' => 'grup_elenc' ) );
		foreach ( is_array( $termes ) ? $termes : array() as $t ) {
			$html = preg_replace(
				'/<li class="wp-block-post[^"]*\bgrup-' . preg_quote( $t->slug, '/' ) . '(?![\w-])[^"]*">/',
				'<li class="elenc__grup grup-' . esc_attr( $t->slug ) . '"><h2>' . esc_html( wptexturize( $t->name ) ) . '</h2></li>$0',
				$html,
				1
			);
		}
		return $html;
	},
	9
);

/** Imatge gran per al visor: la còpia més gran que hi haja, no l'original. */
function tractat_imatge_gran( int $id ): array {
	$i = function_exists( 'tractat_imatge_ple' ) ? tractat_imatge_ple( $id ) : wp_get_attachment_image_src( $id, 'full' );
	return $i ?: array( '', 0, 0 );
}

/** Cartells: la imatge obri el visor. L'enllaç continua sent la fitxa, per a qui no té JavaScript i per als cercadors. */
add_filter(
	'render_block_core/post-featured-image',
	static function ( string $html, array $_b, WP_Block $bloc ) {
		$id = (int) ( $bloc->context['postId'] ?? get_the_ID() );
		if ( '' === $html || 'cartell' !== get_post_type( $id ) ) {
			return $html;
		}
		$imatge = (int) get_post_thumbnail_id( $id );
		[ $url, $w, $h ] = tractat_imatge_gran( $imatge );
		$autoria = function_exists( 'tractat_autoria' ) ? tractat_autoria( $id ) : '';
		$peu     = get_post_meta( $id, 'any_edicio', true ) . ( $autoria ? ', ' . $autoria : '' );
		$p       = new WP_HTML_Tag_Processor( $html );
		if ( $p->next_tag( 'a' ) ) {
			$p->set_attribute( 'data-gran', $url );
			$p->set_attribute( 'data-peu', $peu );
			$p->remove_attribute( 'target' );
			return $p->get_updated_html();
		}
		// En la fitxa del cartell la imatge no porta enllaç: se n'hi posa un a la versió gran.
		return is_singular( 'cartell' ) && $url
			? preg_replace( '#(<img[^>]*>)#', '<a href="' . esc_url( $url ) . '" data-gran="' . esc_url( $url ) . '" data-peu="' . esc_attr( $peu ) . '">$1</a>', $html, 1 )
			: $html;
	},
	10,
	3
);

/** Galeries: proporció real de cada foto (per a no retallar-ne cap) i imatge gran per al visor. */
add_filter( 'render_block_core/image', 'tractat_prepara_imatge_ampliable', 20, 2 );

/** Vegeu el filtre anterior. */
function tractat_prepara_imatge_ampliable( string $html, array $bloc ): string {
	$id = (int) ( $bloc['attrs']['id'] ?? 0 );
	if ( ! $id || 'media' !== ( $bloc['attrs']['linkDestination'] ?? '' ) ) {
		return $html;
	}
	$meta = wp_get_attachment_metadata( $id );
	$p    = new WP_HTML_Tag_Processor( $html );
	if ( $p->next_tag( 'figure' ) && ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ) {
		$p->set_attribute( 'style', trim( $p->get_attribute( 'style' ) . ' --ar:' . round( $meta['width'] / $meta['height'], 3 ) ) );
	}
	if ( $p->next_tag( 'a' ) ) {
		[ $url ] = tractat_imatge_gran( $id );
		$p->set_attribute( 'data-gran', $url );
	}
	if ( $p->next_tag( 'img' ) ) {
		$p->set_attribute( 'loading', 'lazy' );
		$p->set_attribute( 'decoding', 'async' );
		// Amplària real en la galeria: l'alçària de la fila per la proporció de la foto.
		$ar = ! empty( $meta['height'] ) ? $meta['width'] / $meta['height'] : 1.4;
		$p->set_attribute( 'sizes', '(max-width: 40rem) ' . ( $ar > 1.2 ? 92 : 48 ) . 'vw, ' . (int) round( $ar * 20 ) . 'rem' );
	}
	return $p->get_updated_html();
}

/** En les galeries de peces per a llegir (auques, facsímils, gravats) les imatges ixen més grans que en les de fotos. */
add_filter(
	'render_block_core/gallery',
	static function ( string $html, array $bloc ): string {
		$classe = (string) ( $bloc['attrs']['className'] ?? '' );
		if ( ! str_contains( $classe, 'galeria-gran' ) ) {
			return $html;
		}
		$parella = str_contains( $classe, 'galeria-parella' );
		return (string) preg_replace_callback(
			'/\(max-width: 40rem\) \d+vw, (\d+)rem/',
			static fn( $m ) => '(max-width: 40rem) 92vw, ' . ( $parella ? 37 : (int) round( $m[1] * 1.4 ) ) . 'rem',
			$html
		);
	},
	10,
	2
);

/** Mides reals de cada targeta: el navegador tria la còpia justa. */
add_filter(
	'post_thumbnail_html',
	static function ( string $html, int $post_id ) {
		$sizes = match ( get_post_type( $post_id ) ) {
			'actor'   => is_singular( 'actor' ) && get_queried_object_id() === $post_id ? '(min-width: 60rem) 26rem, 92vw' : '(min-width: 60rem) 15rem, (min-width: 40rem) 30vw, 45vw',
			'cartell' => is_singular( 'cartell' ) && get_queried_object_id() === $post_id ? '(min-width: 60rem) 34rem, 92vw' : '(min-width: 60rem) 15rem, (min-width: 40rem) 30vw, 45vw',
			default   => '',
		};
		return $sizes ? preg_replace( '/ sizes="[^"]*"/', ' sizes="' . esc_attr( $sizes ) . '"', $html ) : $html;
	},
	10,
	2
);

/** En la fitxa d'un cartell el títol diu què és: «Cartell de 1980». */
add_filter(
	'render_block_core/post-title',
	static function ( string $html, array $bloc ) {
		return 1 === ( $bloc['attrs']['level'] ?? 2 ) && is_singular( 'cartell' )
			? preg_replace( '#(<h1[^>]*>)#', '$1<span>' . esc_html__( 'Cartell de', 'tractat-almisra' ) . '</span> ', $html, 1 )
			: $html;
	},
	10,
	2
);
