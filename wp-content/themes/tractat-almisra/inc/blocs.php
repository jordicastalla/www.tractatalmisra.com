<?php
/**
 * Blocs del tema: menú, molles de pa, filtres i xarxes.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		wp_register_script(
			'tractat-tema-blocs',
			get_theme_file_uri( 'assets/js/editor.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			TRACTAT_TEMA_VERSIO,
			true
		);
		$comu = array(
			'api_version'           => 3,
			'category'              => 'theme',
			'editor_script_handles' => array( 'tractat-tema-blocs' ),
			'supports'              => array( 'html' => false ),
		);
		register_block_type(
			'tractat/menu',
			$comu + array(
				'title'           => __( 'Menú del Tractat', 'tractat-almisra' ),
				'description'     => __( 'Mostra un menú de navegació pel seu nom curt. Els enllaços s\'editen en Aparença → Editor → Navegació.', 'tractat-almisra' ),
				'icon'            => 'menu',
				'attributes'      => array(
					'menu' => array( 'type' => 'string', 'default' => 'menu-principal' ),
					'part' => array( 'type' => 'string', 'enum' => array( 'esquerra', 'dreta', 'mobil', 'llista' ), 'default' => 'llista' ),
				),
				'render_callback' => 'tractat_bloc_menu',
			)
		);
		register_block_type( 'tractat/molles', $comu + array( 'title' => __( 'Molles de pa', 'tractat-almisra' ), 'icon' => 'arrow-right-alt2', 'render_callback' => 'tractat_bloc_molles' ) );
		register_block_type( 'tractat/xarxes', $comu + array( 'title' => __( 'Xarxes del Tractat', 'tractat-almisra' ), 'icon' => 'share', 'render_callback' => 'tractat_bloc_xarxes' ) );
		register_block_type( 'tractat/manetes', $comu + array( 'title' => __( 'Les dos mans del pacte', 'tractat-almisra' ), 'icon' => 'heart', 'render_callback' => 'tractat_bloc_manetes' ) );
		register_block_type(
			'tractat/filtres',
			$comu + array(
				'title'           => __( 'Filtres de l\'arxiu', 'tractat-almisra' ),
				'icon'            => 'filter',
				'attributes'      => array( 'tipus' => array( 'type' => 'string', 'enum' => array( 'cartell', 'actor' ), 'default' => 'cartell' ) ),
				'render_callback' => 'tractat_bloc_filtres',
			)
		);
	}
);

/* ---------- Menú ---------- */

/** Llig un menú de navegació (wp_navigation) pel seu slug i en torna els enllaços. */
function tractat_llig_menu( string $slug ): array {
	static $cau = array();
	if ( isset( $cau[ $slug ] ) ) {
		return $cau[ $slug ];
	}
	$menu    = get_page_by_path( $slug, OBJECT, 'wp_navigation' );
	$extrau  = static function ( array $blocs ) use ( &$extrau ): array {
		$t = array();
		foreach ( $blocs as $b ) {
			if ( ! in_array( $b['blockName'], array( 'core/navigation-link', 'core/navigation-submenu', 'core/home-link' ), true ) ) {
				continue;
			}
			$a   = $b['attrs'];
			$url = $a['url'] ?? home_url( '/' );
			// Si la pàgina enllaçada canvia d'adreça, el menú la seguix. Si s'esborra o és un esborrany, no ix.
			if ( 'post-type' === ( $a['kind'] ?? '' ) && ! empty( $a['id'] ) ) {
				if ( 'publish' !== get_post_status( (int) $a['id'] ) ) {
					if ( tractat_menu_estricte() ) {
						continue;
					}
				} else {
					$url = (string) get_permalink( (int) $a['id'] );
				}
			}
			$t[] = array(
				'text'  => wp_strip_all_tags( $a['label'] ?? __( 'Inici', 'tractat-almisra' ) ),
				'url'   => $url,
				'nova'  => ! empty( $a['opensInNewTab'] ),
				'fills' => $extrau( $b['innerBlocks'] ),
			);
		}
		return $t;
	};
	$cau[ $slug ] = $menu && 'publish' === $menu->post_status ? $extrau( parse_blocks( $menu->post_content ) ) : array();
	return $cau[ $slug ];
}

/** Durant la preparació les pàgines noves són esborranys: en la vista prèvia del tema, el menú es mostra sencer. */
function tractat_menu_estricte(): bool {
	return ! function_exists( 'tractat_en_marxa' ) || tractat_en_marxa();
}

/** L'enllaç és el de la pàgina actual (o d'un avantpassat)? */
function tractat_es_actual( string $url ): string {
	if ( is_search() || is_404() ) {
		return '';
	}
	static $ara = null;
	$ara ??= untrailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ) );
	$cami = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	return $cami === $ara ? 'page' : ( '' !== $cami && str_starts_with( $ara . '/', $cami . '/' ) ? 'true' : '' );
}

/** Enllaços d'un nivell. */
function tractat_pinta_enllacos( array $items, string $prefix, bool $desplegable ): string {
	$h = '';
	foreach ( $items as $i => $it ) {
		$actual = tractat_es_actual( $it['url'] );
		$a      = sprintf(
			'<a href="%s"%s%s>%s</a>',
			esc_url( $it['url'] ),
			$actual ? ' aria-current="' . $actual . '"' : '',
			$it['nova'] ? ' target="_blank" rel="noopener"' : '',
			esc_html( $it['text'] )
		);
		if ( ! $it['fills'] ) {
			$h .= "<li>$a</li>";
			continue;
		}
		$fills = tractat_pinta_enllacos( $it['fills'], $prefix, false );
		if ( $desplegable ) {
			$id = $prefix . '-' . $i;
			$h .= sprintf(
				'<li class="te-fills">%s<button type="button" aria-expanded="false" aria-controls="%s"><span class="screen-reader-text">%s</span></button><ul id="%s">%s</ul></li>',
				$a,
				esc_attr( $id ),
				/* translators: %s: secció del menú */
				esc_html( sprintf( __( 'Submenú de %s', 'tractat-almisra' ), $it['text'] ) ),
				esc_attr( $id ),
				$fills
			);
		} else {
			$h .= "<li>$a<ul>$fills</ul></li>";
		}
	}
	return $h;
}

/** Renderitza el menú sencer, una mitat o la versió mòbil. */
function tractat_bloc_menu( array $atributs ): string {
	$slug  = sanitize_title( $atributs['menu'] );
	$items = tractat_llig_menu( $slug );
	if ( ! $items ) {
		return '';
	}
	$part = $atributs['part'];
	if ( 'llista' === $part ) {
		return '<ul class="menu-llista">' . tractat_pinta_enllacos( $items, $slug, false ) . '</ul>';
	}
	wp_enqueue_script( 'tractat-menu' );

	if ( 'mobil' === $part ) {
		return sprintf(
			'<button type="button" class="menu-obri" aria-haspopup="dialog" aria-controls="menu-mobil">%1$s</button><dialog class="menu-mobil" id="menu-mobil" aria-label="%1$s"><button type="button" class="menu-tanca">%2$s</button><nav aria-label="%3$s"><ul>%4$s</ul></nav></dialog>',
			esc_html__( 'Menú', 'tractat-almisra' ),
			esc_html__( 'Tanca', 'tractat-almisra' ),
			esc_attr__( 'Principal, versió mòbil', 'tractat-almisra' ),
			tractat_pinta_enllacos( $items, 'mobil', false )
		);
	}
	$mig   = (int) ceil( count( $items ) / 2 );
	$costat = 'esquerra' === $part ? array_slice( $items, 0, $mig ) : array_slice( $items, $mig );
	return sprintf(
		'<nav class="menu menu--%1$s" aria-label="%2$s"><ul>%3$s</ul></nav>',
		esc_attr( $part ),
		'esquerra' === $part ? esc_attr__( 'Principal', 'tractat-almisra' ) : esc_attr__( 'Principal, continuació', 'tractat-almisra' ),
		tractat_pinta_enllacos( $costat, 'sub-' . $part, true )
	);
}

/* ---------- Molles de pa i xarxes ---------- */

/** Molles de pa: les mateixes que van en les dades estructurades. */
function tractat_bloc_molles(): string {
	if ( ! function_exists( 'tractat_molles' ) || is_front_page() ) {
		return '';
	}
	$molles = tractat_molles();
	if ( count( $molles ) < 2 ) {
		return '';
	}
	$h      = '';
	$ultima = array_key_last( $molles );
	foreach ( $molles as $i => [ $nom, $url ] ) {
		$h .= $i === $ultima
			? '<li aria-current="page">' . esc_html( $nom ) . '</li>'
			: '<li><a href="' . esc_url( $url ) . '">' . esc_html( $nom ) . '</a></li>';
	}
	return '<nav class="molles" aria-label="' . esc_attr__( 'Molles de pa', 'tractat-almisra' ) . '"><ol>' . $h . '</ol></nav>';
}

/** Xarxes actives segons les Dades del Tractat. */
function tractat_bloc_xarxes(): string {
	if ( ! function_exists( 'tractat_dada' ) ) {
		return '';
	}
	$h = '';
	foreach ( array( 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'x' => 'X' ) as $clau => $nom ) {
		$url = tractat_dada( $clau );
		if ( $url ) {
			$h .= '<li><a href="' . esc_url( $url ) . '" rel="me">' . esc_html( $nom ) . '</a></li>';
		}
	}
	return $h ? '<ul class="menu-llista">' . $h . '</ul>' : '';
}

/* ---------- Filtres ---------- */

/** Filtres instantanis. Sense JavaScript no es mostren i es veu tot l'arxiu. */
function tractat_bloc_filtres( array $atributs ): string {
	$actor = 'actor' === $atributs['tipus'];
	$tipus = $actor ? 'actor' : 'cartell';
	$ids   = get_posts( array( 'post_type' => $tipus, 'numberposts' => -1, 'fields' => 'ids' ) );
	if ( count( $ids ) < 2 ) {
		return '';
	}
	wp_enqueue_script( 'tractat-filtres' );
	$total = count( $ids );

	$botons = array();
	$llista = array();
	$extra  = '';
	if ( $actor ) {
		$termes = get_terms( array( 'taxonomy' => 'grup_elenc', 'orderby' => 'term_id' ) );
		foreach ( is_array( $termes ) ? $termes : array() as $t ) {
			$botons[ 'grup-' . $t->slug ] = $t->name;
		}
		$historics = get_posts( array( 'post_type' => 'actor', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'estat', 'meta_value' => 'historic' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $historics ) {
			$extra = '<label class="filtres__historics"><input type="checkbox" data-historics> ' . esc_html__( 'Mostra també qui ja no hi participa', 'tractat-almisra' ) . '</label>';
		}
	} else {
		$decades = array();
		foreach ( $ids as $id ) {
			$any = (int) get_post_meta( $id, 'any_edicio', true );
			if ( $any ) {
				$decades[ intdiv( $any, 10 ) * 10 ] = true;
			}
		}
		ksort( $decades );
		foreach ( array_keys( $decades ) as $d ) {
			/* translators: %s: dècada en quatre xifres */
			$botons[ 'decada-' . $d ] = sprintf( __( 'Anys %s', 'tractat-almisra' ), $d );
		}
		$termes = get_terms( array( 'taxonomy' => 'autor_cartell', 'orderby' => 'name' ) );
		foreach ( is_array( $termes ) ? $termes : array() as $t ) {
			$llista[ 'autor-' . $t->slug ] = $t->name . ( $t->count > 1 ? ' (' . $t->count . ')' : '' );
		}
	}

	$h = '<noscript><style>.filtres{display:none!important}</style></noscript><div class="filtres" data-total="' . $total . '"><div class="filtres__botons" role="group" aria-label="' . ( $actor ? esc_attr__( 'Filtra per grup', 'tractat-almisra' ) : esc_attr__( 'Filtra per dècada', 'tractat-almisra' ) ) . '">';
	$h .= '<button type="button" data-filtre="" aria-pressed="true">' . esc_html__( 'Tots', 'tractat-almisra' ) . '</button>';
	foreach ( $botons as $classe => $nom ) {
		$h .= '<button type="button" data-filtre="' . esc_attr( $classe ) . '" aria-pressed="false">' . esc_html( wptexturize( $nom ) ) . '</button>';
	}
	$h .= '</div>';
	if ( $llista ) {
		$h .= '<label class="filtres__autor">' . esc_html__( 'Autoria', 'tractat-almisra' ) . ' <select data-autoria><option value="">' . esc_html__( 'Totes', 'tractat-almisra' ) . '</option>';
		foreach ( $llista as $classe => $nom ) {
			$h .= '<option value="' . esc_attr( $classe ) . '">' . esc_html( wptexturize( $nom ) ) . '</option>';
		}
		$h .= '</select></label>';
	}
	$una  = $actor ? __( '1 fitxa', 'tractat-almisra' ) : __( '1 cartell', 'tractat-almisra' );
	$mes  = $actor ? __( '%d fitxes', 'tractat-almisra' ) : __( '%d cartells', 'tractat-almisra' ); // phpcs:ignore WordPress.WP.I18n
	$res  = $actor ? __( 'Cap fitxa amb este filtre.', 'tractat-almisra' ) : __( 'Cap cartell amb estos filtres. Tria una altra dècada o autoria.', 'tractat-almisra' );
	$h   .= $extra . '<p class="filtres__compte" role="status" data-una="' . esc_attr( $una ) . '" data-mes="' . esc_attr( $mes ) . '" data-res="' . esc_attr( $res ) . '">' . esc_html( sprintf( $mes, $total ) ) . '</p></div>';
	return $h;
}
