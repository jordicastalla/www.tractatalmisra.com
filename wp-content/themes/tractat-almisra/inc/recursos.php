<?php
/**
 * Estils i scripts. La base va dins de la pàgina; cada component es carrega només on apareix.
 *
 * Els blocs es processen abans de la capçalera, de manera que el CSS de cada component arriba
 * al <head> i no hi ha salts.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

/** Component => marques (classe CSS o nom de bloc) que el necessiten. */
function tractat_components(): array {
	return array(
		'portada'    => array( 'portada', 'franja', 'franja--corones', 'franja--noticies', 'franja--arxiu', 'franja--segell', 'franja--museu', 'franja--imatges', 'franja--butlleti', 'franja--tractat' ),
		'elenc'      => array( 'corona', 'elenc', 'fitxa-actor', 'is-style-persones' ),
		'noticies'   => array( 'noticies', 'noticies-portada', 'noticia' ),
		'galeria'    => array( 'core/gallery', 'graella-arxiu', 'ampliable', 'cartells', 'fitxa-cartell' ),
		'cartells'   => array( 'cartells', 'fitxa-cartell', 'trio-cartells', 'paret-cartells', 'assaig' ),
		'filtres'    => array( 'tractat/filtres' ),
		'cronologia' => array( 'cronologia' ),
		'dades'      => array( 'dades' ),
		'cita'       => array( 'is-style-llibret' ),
		'formulari'  => array( 'tractat/formulari', 'core/search', 'butlleti' ),
		'incrustats' => array( 'core/embed', 'tractat/mapa' ),
		'mapa-web'   => array( 'tractat/mapa-web' ),
		'error'      => array( 'cap--error' ),
		'ninot'      => array( 'ninot' ),
		'frontera'   => array( 'mapa-frontera' ),
	);
}

add_action(
	'init',
	static function () {
		foreach ( array_merge( array( 'base', 'amunt' ), array_keys( tractat_components() ) ) as $c ) {
			$cami = "assets/css/$c.css";
			wp_register_style( "tractat-$c", get_theme_file_uri( $cami ), 'base' === $c ? array() : array( 'tractat-base' ), TRACTAT_TEMA_VERSIO );
			// Amb «path», WordPress inclou els fitxers menuts dins de la pàgina i s'estalvia la petició.
			wp_style_add_data( "tractat-$c", 'path', get_theme_file_path( $cami ) );
		}
		foreach ( array( 'menu', 'lightbox', 'filtres', 'amunt' ) as $s ) {
			wp_register_script(
				"tractat-$s",
				get_theme_file_uri( "assets/js/$s.js" ),
				array(),
				TRACTAT_TEMA_VERSIO,
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
		wp_localize_script(
			'tractat-lightbox',
			'tractatText',
			array(
				'tanca'    => __( 'Tanca', 'tractat-almisra' ),
				'anterior' => __( 'Anterior', 'tractat-almisra' ),
				'seguent'  => __( 'Següent', 'tractat-almisra' ),
				'visor'    => __( 'Imatge ampliada', 'tractat-almisra' ),
				/* translators: %1$s: posició, %2$s: total */
				'compte'   => __( '%1$s de %2$s', 'tractat-almisra' ),
			)
		);

		register_block_style( 'core/separator', array( 'name' => 'frontera', 'label' => __( 'Línia de frontera', 'tractat-almisra' ) ) );
		register_block_style( 'core/button', array( 'name' => 'or', 'label' => __( 'Or', 'tractat-almisra' ) ) );
		register_block_style( 'core/quote', array( 'name' => 'llibret', 'label' => __( 'Vers del llibret', 'tractat-almisra' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'entrada', 'label' => __( 'Text d\'entrada', 'tractat-almisra' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'nota', 'label' => __( 'Nota', 'tractat-almisra' ) ) );
		register_block_style( 'core/list', array( 'name' => 'persones', 'label' => __( 'Llista de persones', 'tractat-almisra' ) ) );

		register_block_pattern_category( 'tractat', array( 'label' => __( 'Tractat d\'Almisrà', 'tractat-almisra' ) ) );
	}
);

add_action(
	'after_setup_theme',
	static function () {
		load_theme_textdomain( 'tractat-almisra' );
		add_theme_support( 'responsive-embeds' );
		remove_theme_support( 'core-block-patterns' );
		add_editor_style( array_map( static fn( $c ) => "assets/css/$c.css", array_merge( array( 'base' ), array_keys( tractat_components() ) ) ) );
	}
);

// Sense patrons externs de WordPress.org en l'editor.
add_filter( 'should_load_remote_block_patterns', '__return_false' );

// Tots els estils dins de la pàgina, sense peticions que bloquegen la vista. La portada és la que més en porta: uns 160 KB amb els
// de WordPress (27 KB comprimits). El límit deixa marge: si es passa, base.css torna a anar a banda.
add_filter( 'styles_inline_size_limit', static fn( $limit ) => max( (int) $limit, 240000 ) );

add_action( 'wp_enqueue_scripts', static fn() => wp_enqueue_style( 'tractat-base' ), 5 );

/** Activa el CSS i el JS d'un component quan un dels seus blocs apareix en la pàgina. */
add_filter(
	'render_block',
	static function ( string $html, array $bloc ) {
		if ( '' === $html || is_admin() ) {
			return $html;
		}
		static $marques = null;
		if ( null === $marques ) {
			$marques = array();
			foreach ( tractat_components() as $c => $llista ) {
				foreach ( $llista as $m ) {
					$marques[ $m ][] = $c;
				}
			}
		}
		$te = array_merge( array( (string) $bloc['blockName'] ), preg_split( '/\s+/', (string) ( $bloc['attrs']['className'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY ) );
		foreach ( $te as $m ) {
			foreach ( $marques[ $m ] ?? array() as $c ) {
				wp_enqueue_style( "tractat-$c" );
				if ( 'galeria' === $c && 'graella-arxiu' !== $m ) {
					wp_enqueue_script( 'tractat-lightbox' );
				}
			}
		}
		return $html;
	},
	10,
	2
);
// Les notícies clàssiques poden portar vídeos sense bloc.
add_filter(
	'the_content',
	static function ( string $html ) {
		if ( str_contains( $html, 'tractat-video' ) ) {
			wp_enqueue_style( 'tractat-incrustats' );
		}
		return $html;
	},
	30
);
