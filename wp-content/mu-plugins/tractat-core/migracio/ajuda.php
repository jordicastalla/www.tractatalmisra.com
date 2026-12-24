<?php
/**
 * Funcions per a trobar imatges i escriure blocs natius de Gutenberg.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * ID d'un adjunt pel nom del fitxer (ex.: «2019/01/01.jpg» o «Logo.png»).
 * No depén de l'ID numèric ni de com estiguen codificats els accents.
 */
function tractat_adjunt( string $fitxer ): int {
	static $mapa = null;
	if ( null === $mapa ) {
		global $wpdb;
		$mapa = array();
		foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key='_wp_attached_file' ORDER BY post_id" ) as $f ) { // phpcs:ignore WordPress.DB
			$cami                      = tractat_nfc( $f->meta_value );
			$mapa[ $cami ]             = (int) $f->post_id;
			$mapa[ basename( $cami ) ] ??= (int) $f->post_id;
		}
	}
	return $mapa[ tractat_nfc( $fitxer ) ] ?? 0;
}

/** Normalitza Unicode a NFC. */
function tractat_nfc( string $s ): string {
	return class_exists( 'Normalizer' ) ? ( Normalizer::normalize( $s, Normalizer::FORM_C ) ?: $s ) : $s;
}

/** Serialitza un bloc amb HTML ja escrit. */
function tb( string $nom, array $attrs, string $html ): string {
	return get_comment_delimited_block_content( $nom, $attrs, "\n" . $html . "\n" ) . "\n\n";
}

/** Bloc sense contingut guardat (dinàmic). */
function tb_din( string $nom, array $attrs = array() ): string {
	return get_comment_delimited_block_content( $nom, $attrs, '' ) . "\n\n";
}

/** Paràgraf. */
function tb_p( string $html, array $attrs = array() ): string {
	$c  = array_filter( array( isset( $attrs['align'] ) ? 'has-text-align-' . $attrs['align'] : '', $attrs['className'] ?? '', isset( $attrs['fontSize'] ) ? 'has-' . $attrs['fontSize'] . '-font-size' : '' ) );
	$cl = $c ? ' class="' . esc_attr( implode( ' ', $c ) ) . '"' : '';
	return tb( 'paragraph', $attrs, "<p$cl>$html</p>" );
}

/** Encapçalament. */
function tb_h( string $text, int $nivell = 2, array $attrs = array() ): string {
	$cl = trim( 'wp-block-heading ' . ( $attrs['className'] ?? '' ) . ( isset( $attrs['fontSize'] ) ? ' has-' . $attrs['fontSize'] . '-font-size' : '' ) );
	return tb( 'heading', ( 2 === $nivell ? array() : array( 'level' => $nivell ) ) + $attrs, "<h$nivell class=\"$cl\">$text</h$nivell>" );
}

/** Llista. */
function tb_ll( array $punts, array $attrs = array() ): string {
	$h = '';
	foreach ( $punts as $p ) {
		$h .= get_comment_delimited_block_content( 'list-item', array(), "\n<li>$p</li>\n" ) . "\n";
	}
	$cl = trim( 'wp-block-list ' . ( $attrs['className'] ?? '' ) );
	return tb( 'list', $attrs, "<ul class=\"$cl\">" . trim( $h ) . '</ul>' );
}

/** Grup. */
function tb_grup( string $dins, array $attrs = array() ): string {
	$attrs += array( 'layout' => array( 'type' => 'default' ) );
	$tag    = $attrs['tagName'] ?? 'div';
	$cl     = 'wp-block-group' . ( isset( $attrs['align'] ) ? ' align' . $attrs['align'] : '' ) . ( isset( $attrs['className'] ) ? ' ' . $attrs['className'] : '' );
	$cl    .= isset( $attrs['textColor'] ) ? ' has-' . $attrs['textColor'] . '-color has-text-color' : '';
	$cl    .= isset( $attrs['backgroundColor'] ) ? ' has-' . $attrs['backgroundColor'] . '-background-color has-background' : '';
	$id     = isset( $attrs['anchor'] ) ? ' id="' . esc_attr( $attrs['anchor'] ) . '"' : '';
	unset( $attrs['anchor'] );
	return tb( 'group', $attrs, "<$tag$id class=\"$cl\">" . trim( $dins ) . "</$tag>" );
}

/** Franja de color a tota amplària, amb el contingut centrat a l'amplària ampla. */
function tb_franja( string $classe, string $dins, string $fons = '', string $text = '' ): string {
	return tb_grup(
		$dins,
		array(
			'tagName'   => 'section',
			'align'     => 'full',
			'className' => trim( 'franja ' . $classe ),
			'layout'    => array( 'type' => 'constrained' ),
		) + ( $fons ? array( 'backgroundColor' => $fons ) : array() ) + ( $text ? array( 'textColor' => $text ) : array() )
	);
}

/** Etiqueta i valor d'una dada pràctica. */
function tb_dada_pratica( string $etiqueta, string $clau, int $nivell = 3 ): string {
	return tb_grup( tb_h( $etiqueta, $nivell, array( 'className' => 'dada__nom' ) ) . tb_dada( $clau ), array( 'className' => 'dada' ) );
}

/** Cronologia: llista de [any, text]. */
function tb_crono( array $fites, int $nivell = 3 ): string {
	$h = '';
	foreach ( $fites as [ $any, $text ] ) {
		$h .= tb_grup( tb_h( (string) $any, $nivell ) . tb_p( $text ), array( 'className' => 'cronologia__fita' ) );
	}
	return tb_grup( $h, array( 'className' => 'cronologia' ) );
}

/** Enllaç a una notícia pel seu slug; si no existix, només el text. */
function tb_enllac_post( string $slug, string $text ): string {
	$p = get_page_by_path( $slug, OBJECT, 'post' );
	return $p ? '<a href="' . esc_url( get_permalink( $p ) ) . '">' . $text . '</a>' : $text;
}

/** Botons: [text, url, estil?]. */
function tb_botons( array $botons ): string {
	$h = '';
	foreach ( $botons as $b ) {
		$estil = isset( $b[2] ) ? 'is-style-' . $b[2] : '';
		$h    .= tb( 'button', $estil ? array( 'className' => $estil ) : array(), '<div class="' . trim( 'wp-block-button ' . $estil ) . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $b[1] ) . '">' . $b[0] . '</a></div>' );
	}
	return tb( 'buttons', array(), '<div class="wp-block-buttons">' . trim( $h ) . '</div>' );
}

/** Text alternatiu d'un adjunt. */
function tractat_alt( int $id ): string {
	return (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
}

/**
 * Imatge pel nom del fitxer. Opcions: mida, align, classe, peu, enllac, alt, media (enllaça a l'original).
 * Si el fitxer no existix en la biblioteca, no escriu res.
 */
function tb_img( string $fitxer, array $o = array() ): string {
	$id = $o['id'] ?? tractat_adjunt( $fitxer );
	if ( ! $id ) {
		return '';
	}
	$mida  = $o['mida'] ?? 'large';
	$src   = wp_get_attachment_image_url( $id, $mida );
	$alt   = $o['alt'] ?? tractat_alt( $id );
	$desti = $o['enllac'] ?? ( empty( $o['media'] ) ? '' : wp_get_attachment_url( $id ) );
	$attrs = array(
		'id'              => $id,
		'sizeSlug'        => $mida,
		'linkDestination' => empty( $o['media'] ) ? ( $desti ? 'custom' : 'none' ) : 'media',
	);
	$cl = 'wp-block-image';
	if ( ! empty( $o['align'] ) ) {
		$attrs['align'] = $o['align'];
		$cl            .= ' align' . $o['align'];
	}
	$cl .= ' size-' . $mida;
	if ( ! empty( $o['classe'] ) ) {
		$attrs['className'] = $o['classe'];
		$cl                .= ' ' . $o['classe'];
	}
	$img = sprintf( '<img src="%s" alt="%s" class="wp-image-%d"/>', esc_url( $src ), esc_attr( $alt ), $id );
	if ( $desti ) {
		$img = '<a href="' . esc_url( $desti ) . '">' . $img . '</a>';
	}
	$peu = empty( $o['peu'] ) ? '' : '<figcaption class="wp-element-caption">' . $o['peu'] . '</figcaption>';
	return tb( 'image', $attrs, "<figure class=\"$cl\">$img$peu</figure>" );
}

/** Un personatge dibuixat, sense fons. El peu és el globus; tot es canvia en El Tractat → Textos i imatges. */
function tb_ninot( string $nom, string $alt, string $lloc, string $globus = '' ): string {
	return tb_img(
		'',
		array(
			'id'     => tractat_art( $nom, $alt ),
			'mida'   => 'full',
			'alt'    => $alt,
			'classe' => 'ninot ninot--' . $lloc,
			'peu'    => $globus,
		)
	);
}

/** Galeria nativa: fitxers com a llista o com a fitxer => peu. */
function tb_galeria( array $fitxers, string $classe = 'galeria-arxiu', int $columnes = 3, string $align = 'wide' ): string {
	$h = '';
	foreach ( $fitxers as $f => $peu ) {
		$h .= is_int( $f ) ? tb_img( $peu, array( 'mida' => 'medium_large', 'media' => true ) ) : tb_img( $f, array( 'mida' => 'medium_large', 'media' => true, 'peu' => $peu ) );
	}
	return tb(
		'gallery',
		array(
			'columns'   => $columnes,
			'imageCrop' => false,
			'linkTo'    => 'media',
			'sizeSlug'  => 'medium_large',
			'align'     => $align,
			'className' => $classe,
		),
		"<figure class=\"wp-block-gallery align$align has-nested-images columns-$columnes $classe\">" . trim( $h ) . '</figure>'
	);
}

/** Vídeo de YouTube o Vimeo com a bloc d'inserció natiu. */
function tb_video( string $url, string $peu = '', string $align = '' ): string {
	$p   = str_contains( $url, 'vimeo' ) ? 'vimeo' : 'youtube';
	$cl  = "wp-block-embed" . ( $align ? " align$align" : '' ) . " is-type-video is-provider-$p wp-block-embed-$p wp-embed-aspect-16-9 wp-has-aspect-ratio";
	$peu = $peu ? '<figcaption class="wp-element-caption">' . $peu . '</figcaption>' : '';
	return tb(
		'embed',
		array(
			'url'              => $url,
			'type'             => 'video',
			'providerNameSlug' => $p,
			'responsive'       => true,
		) + ( $align ? array( 'align' => $align ) : array() ) + array( 'className' => 'wp-embed-aspect-16-9 wp-has-aspect-ratio' ),
		"<figure class=\"$cl\"><div class=\"wp-block-embed__wrapper\">\n$url\n</div>$peu</figure>"
	);
}

/** Cita del llibret. */
function tb_cita( array $versos, string $font = '' ): string {
	return tb(
		'quote',
		array( 'className' => 'is-style-llibret' ),
		'<blockquote class="wp-block-quote is-style-llibret">' . trim( tb_p( implode( '<br>', $versos ) ) ) . ( $font ? '<cite>' . $font . '</cite>' : '' ) . '</blockquote>'
	);
}

/** Línia de frontera amb les dos mans al mig. */
function tb_frontera(): string {
	return tb( 'separator', array( 'className' => 'is-style-frontera' ), '<hr class="wp-block-separator has-alpha-channel-opacity is-style-frontera"/>' );
}

/** Columnes: llista de [contingut, amplària?]. */
function tb_cols( array $cols, array $attrs = array() ): string {
	$h = '';
	foreach ( $cols as [ $dins, $ample ] ) {
		$h .= tb( 'column', $ample ? array( 'width' => $ample ) : array(), '<div class="wp-block-column"' . ( $ample ? " style=\"flex-basis:$ample\"" : '' ) . '>' . trim( $dins ) . '</div>' );
	}
	$cl = 'wp-block-columns' . ( isset( $attrs['align'] ) ? ' align' . $attrs['align'] : '' ) . ( isset( $attrs['className'] ) ? ' ' . $attrs['className'] : '' );
	return tb( 'columns', $attrs, "<div class=\"$cl\">" . trim( $h ) . '</div>' );
}

/** Paràgraf vinculat a una dada d'Ajustos → Dades del Tractat. */
function tb_dada( string $clau, string $origen = 'tractat/dada', string $classe = '' ): string {
	$valor = 'tractat/dada' === $origen ? esc_html( str_replace( "'", '’', tractat_dada( $clau ) ) ) : '…';
	return tb_p(
		$valor,
		array(
			'metadata' => array(
				'bindings' => array(
					'content' => array(
						'source' => $origen,
						'args'   => array( 'clau' => $clau ),
					),
				),
			),
		) + ( $classe ? array( 'className' => $classe ) : array() )
	);
}

/** Converteix HTML clàssic net (paràgrafs separats per línies en blanc) en blocs de paràgraf. */
function tb_de_text( string $html ): string {
	$html = str_replace( array( '&nbsp;', "\r" ), array( ' ', '' ), $html );
	$html = preg_replace( '#</?(span|div)[^>]*>#', '', $html );
	$h    = '';
	foreach ( preg_split( '/\n\s*\n/', trim( $html ) ) as $p ) {
		$p = trim( preg_replace( '/\s*\n\s*/', ' ', $p ) );
		if ( '' !== $p ) {
			$h .= tb_p( $p );
		}
	}
	return $h;
}
