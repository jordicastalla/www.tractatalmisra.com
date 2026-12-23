<?php
/**
 * Blocs dinàmics: contingut sincronitzat, mapa web, formularis i mapa sota demanda.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script(
			'tractat-core-blocs',
			TRACTAT_CORE_URL . 'assets/blocs.js',
			array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			TRACTAT_CORE_VERSIO,
			true
		);

		$comu = array(
			'api_version'           => 3,
			'category'              => 'widgets',
			'editor_script_handles' => array( 'tractat-core-blocs' ),
		);

		register_block_type(
			'tractat/sincronitzat',
			$comu + array(
				'title'           => __( 'Text compartit del Tractat', 'tractat-core' ),
				'description'     => __( 'Mostra un patró sincronitzat pel seu nom curt. S\'edita en Aparença → Patrons.', 'tractat-core' ),
				'icon'            => 'media-text',
				'attributes'      => array(
					'slug' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => 'tractat_bloc_sincronitzat',
			)
		);

		register_block_type(
			'tractat/mapa-web',
			$comu + array(
				'title'           => __( 'Mapa web', 'tractat-core' ),
				'icon'            => 'networking',
				'supports'        => array( 'html' => false ),
				'render_callback' => 'tractat_bloc_mapa_web',
			)
		);

		register_block_type(
			'tractat/formulari',
			$comu + array(
				'title'           => __( 'Formulari del Tractat', 'tractat-core' ),
				'icon'            => 'email',
				'attributes'      => array(
					'tipus' => array(
						'type'    => 'string',
						'enum'    => array( 'contacte', 'soci' ),
						'default' => 'contacte',
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => 'tractat_bloc_formulari',
			)
		);

		register_block_type(
			'tractat/mapa',
			$comu + array(
				'title'           => __( 'Mapa sota demanda', 'tractat-core' ),
				'description'     => __( 'El mapa de Google només es carrega si la persona el demana.', 'tractat-core' ),
				'icon'            => 'location-alt',
				'attributes'      => array(
					'lloc' => array(
						'type'    => 'string',
						'enum'    => array( 'poble', 'museu' ),
						'default' => 'poble',
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => 'tractat_bloc_mapa',
			)
		);
	}
);

/** La franja del butlletí només es mostra si el plugin de Mailchimp (MC4WP) està actiu. */
add_filter(
	'render_block_core/group',
	static fn( string $html, array $bloc ) => str_contains( $bloc['attrs']['className'] ?? '', 'franja--butlleti' ) && ! shortcode_exists( 'mc4wp_form' ) ? '' : $html,
	10,
	2
);

/**
 * Renderitza un patró sincronitzat (wp_block) buscant-lo per slug.
 *
 * Les plantilles del tema no poden saber l'ID que tindrà el patró en cada instal·lació; el slug sí.
 */
function tractat_bloc_sincronitzat( array $atributs ): string {
	static $en_curs = array();
	$slug = sanitize_title( $atributs['slug'] ?? '' );
	if ( '' === $slug || isset( $en_curs[ $slug ] ) ) {
		return '';
	}
	$post = get_page_by_path( $slug, OBJECT, 'wp_block' );
	if ( ! $post || 'publish' !== $post->post_status ) {
		return '';
	}
	$en_curs[ $slug ] = true;
	$html             = do_blocks( $post->post_content );
	unset( $en_curs[ $slug ] );

	return sprintf( '<div class="tractat-sincronitzat is-layout-flow">%s</div>', $html );
}

/** Mapa web: pàgines, elenc, cartells i notícies. */
function tractat_bloc_mapa_web(): string {
	$ordena = static function ( array $posts ): string {
		$h = '';
		foreach ( $posts as $p ) {
			$h .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_permalink( $p ) ), esc_html( get_the_title( $p ) ) );
		}
		return $h ? '<ul>' . $h . '</ul>' : '';
	};

	$html  = '<div class="tractat-mapa-web">';
	$html .= '<section><h2>' . esc_html__( 'Pàgines', 'tractat-core' ) . '</h2><ul>';
	if ( tractat_en_marxa() ) {
		$html .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_post_type_archive_link( 'actor' ) ), esc_html__( 'Qui ho fem', 'tractat-core' ) );
		$html .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( get_post_type_archive_link( 'cartell' ) ), esc_html__( 'Cartelleria', 'tractat-core' ) );
	}
	$html .= wp_list_pages(
		array(
			'title_li'    => '',
			'echo'        => false,
			'sort_column' => 'menu_order,post_title',
			'post_status' => 'publish',
		)
	);
	$html .= '</ul></section>';

	$html .= '<section><h2>' . esc_html__( 'Notícies', 'tractat-core' ) . '</h2>' . $ordena( get_posts( array( 'numberposts' => -1 ) ) ) . '</section>';

	if ( tractat_en_marxa() ) {
		$html .= '<section><h2>' . esc_html__( 'Elenc', 'tractat-core' ) . '</h2>' . $ordena(
			get_posts(
				array(
					'post_type'   => 'actor',
					'numberposts' => -1,
					'orderby'     => 'menu_order title',
					'order'       => 'ASC',
				)
			)
		) . '</section>';
		$html .= '<section><h2>' . esc_html__( 'Cartells', 'tractat-core' ) . '</h2>' . $ordena(
			get_posts(
				array(
					'post_type'   => 'cartell',
					'numberposts' => -1,
					'order'       => 'ASC',
				)
			)
		) . '</section>';
	}
	return $html . '</div>';
}
