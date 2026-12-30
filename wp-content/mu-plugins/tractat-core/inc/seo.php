<?php
/**
 * SEO: títols, descripcions, robots, sitemap, Open Graph i dades estructurades.
 *
 * Amb Yoast SEO actiu només completa el que Yoast deixa buit i afig peces al seu graf.
 * Sense Yoast, ho genera tot. En els dos casos les descripcions es guarden en els camps de Yoast.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static fn() => add_post_type_support( 'page', 'excerpt' ) );

/** Yoast SEO està actiu? */
function tractat_yoast(): bool {
	return defined( 'WPSEO_VERSION' );
}

/** Rang d'anys de la col·lecció de cartells. */
function tractat_rang_cartells(): string {
	static $rang = null;
	if ( null === $rang ) {
		global $wpdb;
		$r    = $wpdb->get_row( "SELECT MIN(m.meta_value+0) a, MAX(m.meta_value+0) b FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID=m.post_id WHERE m.meta_key='any_edicio' AND m.meta_value+0>0 AND p.post_status='publish'" ); // phpcs:ignore WordPress.DB
		$rang = $r && $r->a ? $r->a . '–' . $r->b : '';
	}
	return $rang;
}

/** Noms dels autors d'un cartell, units amb «i». */
function tractat_autoria( int $id ): string {
	$noms = wp_get_post_terms( $id, 'autor_cartell', array( 'fields' => 'names' ) );
	return is_wp_error( $noms ) || ! $noms ? '' : implode( ' i ', $noms );
}

/** Títol propi de la vista actual, o cadena buida si s'ha de fer servir l'habitual. */
function tractat_titol_seo(): string {
	$web = "El Tractat d'Almisrà";
	if ( is_front_page() ) {
		return $web . ' | Teatre històric al Camp de Mirra';
	}
	if ( is_post_type_archive( 'actor' ) ) {
		return "Qui ho fem: l'elenc | " . $web;
	}
	if ( is_post_type_archive( 'cartell' ) ) {
		return trim( 'Cartelleria ' . tractat_rang_cartells() ) . ' | ' . $web;
	}
	if ( is_tax( 'autor_cartell' ) ) {
		return 'Cartells ' . tractat_de( single_term_title( '', false ) ) . ' | ' . $web;
	}
	if ( is_singular( 'actor' ) ) {
		$p = (string) get_post_meta( get_the_ID(), 'personatge', true );
		return get_the_title() . ( $p ? ', ' . $p : '' ) . ' | ' . $web;
	}
	if ( is_singular( 'cartell' ) ) {
		$a = tractat_autoria( get_the_ID() );
		return 'Cartell de ' . get_post_meta( get_the_ID(), 'any_edicio', true ) . ( $a ? ', ' . $a : '' ) . ' | ' . $web;
	}
	if ( is_tag() ) {
		return 'Notícies sobre ' . single_term_title( '', false ) . ' | ' . $web; // Que no es confonga amb la pàgina del mateix nom.
	}
	return '';
}

/** Un títol que Google tallaria no porta el nom de la web al final: el lloc és per a la notícia. */
function tractat_titol_curt( $titol ) {
	return is_string( $titol ) && mb_strlen( html_entity_decode( $titol, ENT_QUOTES, 'UTF-8' ) ) > 65
		? preg_replace( "/\s+(?:\||–|-|&#8211;)\s+El Tractat d(?:'|’|&#039;|&#8217;)Almisrà$/u", '', $titol )
		: $titol;
}
add_filter( 'document_title', 'tractat_titol_curt', 20 );
add_filter( 'wpseo_title', 'tractat_titol_curt', 30 );

/** Posa punt als subtítols i paràgrafs que no en porten, perquè en els resums no s'enganxen amb la frase següent. */
function tractat_tanca_paragrafs( string $html ): string {
	return (string) preg_replace( '#([\p{L}\p{N}»")\]])((?:\s|&nbsp;|</(?:strong|b|em|i|span)>)*</(?:p|h[1-6])>)#u', '$1.$2', $html );
}

/** Els títols de dins d'una notícia van en orde (2, 3, 4…) encara que s'hagen escrit en «Títol 6» perquè ixen menuts. */
function tractat_ordena_titols( string $html ): string {
	$pila = array( array( 1, 1 ) );
	return (string) preg_replace_callback(
		'#<(/?)h([2-6])\b#i',
		static function ( array $m ) use ( &$pila ): string {
			if ( '' === $m[1] ) {
				while ( end( $pila )[0] >= (int) $m[2] ) {
					array_pop( $pila );
				}
				$pila[] = array( (int) $m[2], end( $pila )[1] + 1 );
			}
			return '<' . $m[1] . 'h' . max( 2, end( $pila )[1] );
		},
		$html
	);
}
add_filter( 'the_content', static fn( $html ) => is_singular( 'post' ) && in_the_loop() ? tractat_ordena_titols( (string) $html ) : $html, 30 );

// Resums automàtics de les notícies (la portada, l'arxiu i la cerca).
add_filter( 'the_content', static fn( $html ) => doing_filter( 'get_the_excerpt' ) ? tractat_tanca_paragrafs( (string) $html ) : $html, 30 );
// «25 d'agost.…» o «Almisrà,…» queden malament: el signe d'abans dels punts suspensius se'n va.
add_filter( 'wp_trim_words', static fn( $text ) => preg_replace( '/[\s.,;:]+(…|&hellip;|\[…\]|\[&hellip;\])\s*$/u', '$1', (string) $text ) );

/** Descripció de la vista actual a partir de contingut real. */
function tractat_descripcio_seo(): string {
	if ( is_post_type_archive( 'actor' ) ) {
		return "Els actors, actrius, músics i dansants que fan possible la representació del Tractat d'Almisrà al Camp de Mirra, i la Comissió Consultiva de l'Associació.";
	}
	if ( is_post_type_archive( 'cartell' ) ) {
		$n = (int) ( wp_count_posts( 'cartell' )->publish ?? 0 );
		return sprintf( "Els %d cartells del Tractat d'Almisrà (%s), amb l'autoria de cada un i un assaig de Sergi Gómez i Soler sobre la col·lecció.", $n, tractat_rang_cartells() );
	}
	if ( is_tax( 'autor_cartell' ) ) {
		return sprintf( "Cartells %s per a la representació del Tractat d'Almisrà, al Camp de Mirra.", tractat_de( single_term_title( '', false ) ) );
	}
	if ( is_home() ) {
		return "Notícies del Tractat d'Almisrà: representacions, actes commemoratius, articles i vídeos de l'Associació Cultural.";
	}
	if ( is_category() || is_tag() ) {
		return wp_strip_all_tags( term_description() ) ?: sprintf( "Publicacions sobre «%s» en la web del Tractat d'Almisrà.", single_term_title( '', false ) );
	}
	if ( ! is_singular() ) {
		return '';
	}
	$post = get_queried_object();
	$meta = (string) get_post_meta( $post->ID, '_yoast_wpseo_metadesc', true );
	if ( '' !== $meta ) {
		return $meta;
	}
	if ( 'actor' === $post->post_type ) {
		$p = (string) get_post_meta( $post->ID, 'personatge', true );
		return sprintf( "%s%s en la representació del Tractat d'Almisrà, al Camp de Mirra.", get_the_title( $post ), $p ? ', ' . $p . ',' : '' );
	}
	if ( 'cartell' === $post->post_type ) {
		$a = tractat_autoria( $post->ID );
		return sprintf( "Cartell de la representació del Tractat d'Almisrà de l'any %s%s. Col·lecció de l'Associació Cultural, al Camp de Mirra.", get_post_meta( $post->ID, 'any_edicio', true ), $a ? ' (' . $a . ')' : '' );
	}
	$text = $post->post_excerpt ?: $post->post_content;
	$text = tractat_tanca_paragrafs( $post->post_excerpt ? $text : wpautop( $text ) );
	$text = preg_replace( '#\[embed\].*?\[/embed\]#s', ' ', $text );
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $text ) ) ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( mb_strlen( $text ) <= 155 ) {
		return $text;
	}
	$tall = mb_substr( $text, 0, 154 );
	return rtrim( mb_substr( $tall, 0, (int) mb_strrpos( $tall, ' ' ) ), ' ,;:.–-' ) . '…';
}

/** Vistes que no han d'aparéixer en els cercadors. */
function tractat_no_indexar(): bool {
	return ( is_singular( 'actor' ) && get_post_meta( get_the_ID(), 'no_indexar', true ) )
		|| is_search() || is_author() || is_date()
		|| is_category( 'noticies' ) // És la mateixa llista que la pàgina de Notícies.
		|| ( is_tag() && (int) ( get_queried_object()->count ?? 0 ) < 3 )
		|| ( is_tax( 'autor_cartell' ) && (int) ( get_queried_object()->count ?? 0 ) < 2 );
}

/** Etiquetes amb menys de 3 entrades, autories amb un sol cartell i la categoria que repetix la pàgina de Notícies. */
function tractat_termes_prims( array $taxonomies = array( 'post_tag', 'autor_cartell', 'category' ) ): array {
	$ids = array();
	if ( in_array( 'category', $taxonomies, true ) ) {
		$taxonomies = array_diff( $taxonomies, array( 'category' ) );
		$noticies   = get_category_by_slug( 'noticies' );
		$ids        = $noticies ? array( $noticies->term_id ) : array();
	}
	foreach ( $taxonomies as $tax ) {
		$termes = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
			)
		);
		foreach ( is_array( $termes ) ? $termes : array() as $t ) {
			if ( $t->count < ( 'post_tag' === $tax ? 3 : 2 ) ) {
				$ids[] = $t->term_id;
			}
		}
	}
	return $ids;
}

/** Fitxes de l'elenc que no s'indexen. */
function tractat_fitxes_ocultes(): array {
	return get_posts(
		array(
			'post_type'   => 'actor',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => 'no_indexar', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/* ---------- Robots i sitemap ---------- */

add_filter(
	'wp_robots',
	static function ( array $r ) {
		if ( tractat_no_indexar() ) {
			$r['noindex'] = true;
			$r['follow']  = true;
			unset( $r['max-image-preview'] );
		}
		return $r;
	}
);
add_filter(
	'wpseo_robots_array',
	static function ( $r ) {
		if ( is_array( $r ) && tractat_no_indexar() ) {
			$r['index'] = 'noindex';
		}
		return $r;
	}
);
add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array' );
add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', static fn( $ids ) => array_merge( (array) $ids, tractat_termes_prims() ) );
add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', static fn( $ids ) => array_merge( (array) $ids, tractat_fitxes_ocultes() ) );

add_filter( 'wp_sitemaps_add_provider', static fn( $p, string $nom ) => 'users' === $nom ? false : $p, 10, 2 );
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( array $args, string $tipus ) {
		if ( 'actor' === $tipus ) {
			$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), tractat_fitxes_ocultes() ); // phpcs:ignore WordPressVIPMinimum
		}
		return $args;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_taxonomies_query_args',
	static function ( array $args, string $tax ) {
		$args['exclude'] = tractat_termes_prims( array_intersect( array( 'post_tag', 'autor_cartell', 'category' ), array( $tax ) ) );
		return $args;
	},
	10,
	2
);
// El sitemap natiu no inclou els arxius de l'elenc ni de la cartelleria.
add_action(
	'wp_sitemaps_init',
	static function () {
		if ( ! tractat_en_marxa() ) {
			return;
		}
		wp_register_sitemap_provider(
			'arxius',
			new class() extends WP_Sitemaps_Provider {
				public function __construct() {
					$this->name        = 'arxius';
					$this->object_type = 'arxius';
				}
				public function get_url_list( $page_num, $object_subtype = '' ) {
					return array_map( static fn( $t ) => array( 'loc' => get_post_type_archive_link( $t ) ), array( 'actor', 'cartell' ) );
				}
				public function get_max_num_pages( $object_subtype = '' ) {
					return 1;
				}
			}
		);
	}
);

/* ---------- Títol i descripció ---------- */

add_filter(
	'pre_get_document_title',
	static function ( $t ) {
		if ( tractat_yoast() ) {
			return $t;
		}
		$meta = is_singular() ? (string) get_post_meta( get_queried_object_id(), '_yoast_wpseo_title', true ) : '';
		if ( '' !== $meta && ! str_contains( $meta, '%%' ) ) {
			return $meta;
		}
		return tractat_titol_seo() ?: $t;
	},
	20
);
add_filter(
	'wpseo_title',
	static function ( $t ) {
		$propi = is_singular() || is_front_page() ? (string) get_post_meta( get_queried_object_id(), '_yoast_wpseo_title', true ) : '';
		return '' !== $propi ? $t : ( tractat_titol_seo() ?: $t );
	}
);
$tractat_desc_yoast = static fn( $d ) => is_string( $d ) && '' !== trim( $d ) ? $d : tractat_descripcio_seo();
add_filter( 'wpseo_metadesc', $tractat_desc_yoast );
add_filter( 'wpseo_opengraph_desc', $tractat_desc_yoast );

/** Primera imatge del contingut d'una entrada (portada, imatge o galeria). */
function tractat_primera_imatge( int $post_id ): int {
	$text = (string) get_post_field( 'post_content', $post_id );
	return preg_match( '/<!-- wp:(?:cover|image) \{[^}]*?"id":(\d+)/', $text, $m ) || preg_match( '/\bwp-image-(\d+)/', $text, $m ) ? (int) $m[1] : 0;
}

/** Imatge per a compartir la vista actual: destacada, primera del contingut o la de la portada. */
function tractat_imatge_seo_id(): int {
	$id = 0;
	if ( is_singular() || is_home() ) {
		$q  = get_queried_object_id();
		$id = (int) get_post_thumbnail_id( $q ) ?: tractat_primera_imatge( $q ) ?: ( is_home() ? tractat_fons( 'noticies' ) : 0 );
	} elseif ( is_post_type_archive( 'cartell' ) || is_tax( 'autor_cartell' ) ) {
		global $wp_query;
		$ultim = end( $wp_query->posts );
		$id    = $ultim ? (int) get_post_thumbnail_id( $ultim ) : 0;
	} elseif ( is_post_type_archive( 'actor' ) ) {
		$grup = get_page_by_path( 'intro-qui-ho-fem', OBJECT, 'wp_block' );
		$id   = $grup ? tractat_primera_imatge( $grup->ID ) : 0;
	}
	$ini = (int) get_option( 'page_on_front' );
	return $id ?: (int) get_post_thumbnail_id( $ini ) ?: tractat_primera_imatge( $ini );
}

/** Dades de la imatge per a compartir: l'original si és JPG o PNG; de les WebP, la còpia JPG de 1200 × 630. */
function tractat_imatge_seo(): ?array {
	$id   = tractat_imatge_seo_id();
	$url  = $id ? wp_get_attachment_url( $id ) : false;
	$meta = $id ? wp_get_attachment_metadata( $id ) : false;
	if ( $url && ! empty( $meta['sizes']['tractat-compartir']['file'] ) ) {
		$meta = $meta['sizes']['tractat-compartir'];
		$url  = path_join( dirname( $url ), $meta['file'] );
	}
	return $url && ! empty( $meta['width'] ) ? array(
		'url' => $url,
		'w'   => (int) $meta['width'],
		'h'   => (int) $meta['height'],
		'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
	) : null;
}

/** Amb Yoast actiu: la mateixa imatge i la primera, si no se n'ha triat una de pròpia en la caixa de Yoast. */
add_filter(
	'wpseo_add_opengraph_images',
	static function ( $imatges ) {
		$propia = is_singular() && get_post_meta( get_queried_object_id(), '_yoast_wpseo_opengraph-image', true );
		if ( ! $propia && is_object( $imatges ) && method_exists( $imatges, 'has_images' ) && method_exists( $imatges, 'add_image' ) && ! $imatges->has_images() ) {
			$img = tractat_imatge_seo();
			if ( $img ) {
				$imatges->add_image( array( 'url' => $img['url'], 'width' => $img['w'], 'height' => $img['h'], 'alt' => $img['alt'], 'type' => wp_check_filetype( $img['url'] )['type'] ) );
			}
		}
		return $imatges;
	}
);

/** «de» o «d'» segons com comença el nom. */
function tractat_de( string $nom ): string {
	return ( preg_match( '/^h?[aeiouàèéíòóú]/iu', $nom ) ? "d'" : 'de ' ) . $nom;
}

/** Adreça canònica de la vista actual. */
function tractat_canonica(): string {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}
	$url = match ( true ) {
		is_front_page()                       => home_url( '/' ),
		is_home()                             => get_permalink( (int) get_option( 'page_for_posts' ) ),
		is_post_type_archive()                => get_post_type_archive_link( (string) get_query_var( 'post_type' ) ),
		is_category(), is_tag(), is_tax()     => get_term_link( get_queried_object() ),
		default                               => '',
	};
	if ( is_string( $url ) && $url && is_paged() ) {
		$url = get_pagenum_link( (int) get_query_var( 'paged' ), false );
	}
	return is_string( $url ) ? $url : '';
}

add_action(
	'wp_head',
	static function () {
		if ( tractat_yoast() || is_404() ) {
			return;
		}
		$desc = tractat_descripcio_seo();
		$url  = tractat_canonica();
		$tit  = wp_get_document_title();
		$img  = tractat_imatge_seo();
		if ( $desc ) {
			printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
		}
		if ( $url && ! is_singular() && ! tractat_no_indexar() ) {
			printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
		}
		$og = array(
			'og:locale'      => 'ca_ES',
			'og:site_name'   => get_bloginfo( 'name', 'display' ),
			'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
			'og:title'       => $tit,
			'og:description' => $desc,
			'og:url'         => $url,
		);
		if ( $img ) {
			$og += array(
				'og:image'        => $img['url'],
				'og:image:width'  => $img['w'],
				'og:image:height' => $img['h'],
				'og:image:alt'    => $img['alt'],
			);
		}
		foreach ( array_filter( $og ) as $p => $v ) {
			printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $p ), esc_attr( wp_specialchars_decode( (string) $v, ENT_QUOTES ) ) );
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	},
	2
);

/* ---------- Molles de pa (compartides entre el tema i el graf) ---------- */

/** Camí fins a la vista actual: llista de [text, url]. L'últim element és la pàgina actual. */
function tractat_molles(): array {
	if ( is_front_page() || is_404() ) {
		return array();
	}
	$m     = array( array( __( 'Inici', 'tractat-core' ), home_url( '/' ) ) );
	$arxiu = array( __( 'Arxiu', 'tractat-core' ), tractat_url( 'arxiu' ) );
	$cart  = array( __( 'Cartelleria', 'tractat-core' ), (string) get_post_type_archive_link( 'cartell' ) );
	$not   = (int) get_option( 'page_for_posts' );
	$not   = array( $not ? get_the_title( $not ) : __( 'Notícies', 'tractat-core' ), $not ? get_permalink( $not ) : home_url( '/' ) );

	if ( is_home() ) {
		$m[] = $not;
	} elseif ( is_post_type_archive( 'actor' ) ) {
		$m[] = array( __( 'Qui ho fem', 'tractat-core' ), get_post_type_archive_link( 'actor' ) );
	} elseif ( is_post_type_archive( 'cartell' ) ) {
		array_push( $m, $arxiu, $cart );
	} elseif ( is_tax( 'autor_cartell' ) ) {
		array_push( $m, $arxiu, $cart, array( single_term_title( '', false ), get_term_link( get_queried_object() ) ) );
	} elseif ( is_singular( 'actor' ) ) {
		array_push( $m, array( __( 'Qui ho fem', 'tractat-core' ), get_post_type_archive_link( 'actor' ) ), array( get_the_title(), get_permalink() ) );
	} elseif ( is_singular( 'cartell' ) ) {
		array_push( $m, $arxiu, $cart, array( get_the_title(), get_permalink() ) );
	} elseif ( is_singular( 'post' ) ) {
		array_push( $m, $not, array( get_the_title(), get_permalink() ) );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $p ) {
			$m[] = array( get_the_title( $p ), get_permalink( $p ) );
		}
		$m[] = array( get_the_title(), get_permalink() );
	} elseif ( is_category() || is_tag() ) {
		array_push( $m, $not, array( single_term_title( '', false ), get_term_link( get_queried_object() ) ) );
	} elseif ( is_search() ) {
		$m[] = array( __( 'Resultats de la cerca', 'tractat-core' ), get_search_link() );
	} else {
		$m[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
	}
	return $m;
}

/* ---------- Dades estructurades ---------- */

/** Peces pròpies del Tractat per a la vista actual. */
function tractat_peces_schema(): array {
	$home  = home_url( '/' );
	$id_as = $home . '#associacio';
	$lloc  = array(
		'@type'   => 'Place',
		'name'    => tractat_dada( 'proxima_lloc' ) . ', ' . tractat_dada( 'municipi' ),
		'address' => array(
			'@type'           => 'PostalAddress',
			'addressLocality' => tractat_dada( 'municipi' ),
			'postalCode'      => tractat_dada( 'codi_postal' ),
			'addressRegion'   => 'Alacant',
			'addressCountry'  => 'ES',
		),
	);
	$peces = array();

	if ( is_front_page() || is_post_type_archive( 'actor' ) ) {
		$logo    = (int) get_option( 'site_icon' );
		$peces[] = array_filter(
			array(
				'@type'     => array( 'PerformingGroup', 'Organization' ),
				'@id'       => $id_as,
				'name'      => "Associació Cultural del Tractat d'Almisrà",
				'url'       => $home,
				'logo'      => $logo ? wp_get_attachment_image_url( $logo, 'full' ) : null,
				'telephone' => '+34 ' . tractat_dada( 'telefon' ),
				'email'     => tractat_dada( 'correu' ),
				'address'   => $lloc['address'],
				'sameAs'    => array_values( array_filter( array( tractat_dada( 'facebook' ), tractat_dada( 'youtube' ), tractat_dada( 'x' ) ) ) ),
			)
		);
	}

	if ( is_front_page() ) {
		$obra = array(
			'name'        => "Representació del Tractat d'Almisrà",
			'description' => "Teatre històric que recrea la signatura del tractat de 1244 entre Jaume I i l'infant Alfons de Castella.",
			'location'    => $lloc,
			'organizer'   => array( '@id' => $id_as ),
			'performer'   => array( '@id' => $id_as ),
			'inLanguage'  => 'ca',
		);
		$img = tractat_imatge_seo();
		if ( $img ) {
			$obra['image'] = $img['url'];
		}
		$data = tractat_dada( 'proxima_data' );
		$quan = $data ? date_create_immutable( $data, wp_timezone() ) : false;
		if ( $quan && $quan->getTimestamp() > time() ) {
			$peces[] = array(
				'@type'               => 'TheaterEvent',
				'@id'                 => $home . '#representacio',
				'startDate'           => $quan->format( 'c' ),
				'eventStatus'         => 'https://schema.org/EventScheduled',
				'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			) + $obra;
		} else {
			// Sense data confirmada declarem només la periodicitat, que és pública.
			$peces[] = array(
				'@type'         => 'EventSeries',
				'@id'           => $home . '#representacio',
				'eventSchedule' => array(
					'@type'           => 'Schedule',
					'repeatFrequency' => 'P1Y',
					'byMonth'         => 8,
					'byMonthDay'      => 25,
				),
			) + $obra;
		}
	}

	if ( is_page( 'centre-dinterpretacio' ) ) {
		$img     = tractat_imatge_seo();
		$peces[] = array_filter(
			array(
				'@type'              => 'Museum',
				'@id'                => get_permalink() . '#museu',
				'name'               => "Centre d'Interpretació del Tractat d'Almisrà",
				'url'                => get_permalink(),
				'image'              => $img['url'] ?? null,
				'telephone'          => '+34 ' . tractat_dada( 'telefon' ),
				'address'            => array( 'streetAddress' => tractat_dada( 'museu_adreca' ) ) + $lloc['address'],
				'openingHours'       => tractat_dada( 'museu_horari_seo' ),
				'parentOrganization' => array(
					'@type' => 'Organization',
					'@id'   => $id_as,
					'name'  => "Associació Cultural del Tractat d'Almisrà",
				),
			)
		);
	}

	if ( is_singular( 'cartell' ) ) {
		$id      = get_the_ID();
		$autors  = wp_get_post_terms( $id, 'autor_cartell' );
		$peces[] = array_filter(
			array(
				'@type'       => 'VisualArtwork',
				'@id'         => get_permalink() . '#cartell',
				'name'        => 'Cartell de ' . get_the_title(),
				'artform'     => 'Cartell',
				'dateCreated' => (string) get_post_meta( $id, 'any_edicio', true ),
				'creator'     => is_array( $autors ) ? array_map(
					static fn( $t ) => array(
						'@type' => get_term_meta( $t->term_id, 'entitat', true ) ? 'Organization' : 'Person',
						'name'  => $t->name,
					),
					$autors
				) : null,
				'image'       => get_the_post_thumbnail_url( $id, 'full' ) ?: null,
				'url'         => get_permalink(),
				'about'       => "Tractat d'Almisrà",
			)
		);
	}
	return tractat_text_pla( $peces );
}

/** Les dades estructurades són text pla: sense entitats HTML (&#8217;). */
function tractat_text_pla( array $dades ): array {
	array_walk_recursive(
		$dades,
		static function ( &$v ) {
			$v = is_string( $v ) ? html_entity_decode( $v, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $v;
		}
	);
	return $dades;
}

// Amb Yoast: afegim les peces al seu graf.
add_filter( 'wpseo_schema_graph', static fn( $graf ) => array_merge( (array) $graf, tractat_peces_schema() ) );

// Sense Yoast: graf complet.
add_action(
	'wp_head',
	static function () {
		if ( tractat_yoast() || is_404() || is_search() ) {
			return;
		}
		$home = home_url( '/' );
		$graf = array(
			array(
				'@type'      => 'WebSite',
				'@id'        => $home . '#web',
				'url'        => $home,
				'name'       => get_bloginfo( 'name', 'display' ),
				'inLanguage' => 'ca',
				'publisher'  => array( '@id' => $home . '#associacio' ),
			),
			...tractat_peces_schema(),
		);
		$molles = tractat_molles();
		if ( count( $molles ) > 1 ) {
			$graf[] = array(
				'@type'           => 'BreadcrumbList',
				'itemListElement' => array_map(
					static fn( $i, $m ) => array_filter(
						array(
							'@type'    => 'ListItem',
							'position' => $i + 1,
							'name'     => wp_specialchars_decode( $m[0], ENT_QUOTES ),
							'item'     => is_string( $m[1] ) ? $m[1] : '',
						)
					),
					array_keys( $molles ),
					$molles
				),
			);
		}
		if ( is_singular( 'post' ) ) {
			$img    = tractat_imatge_seo();
			$graf[] = array_filter(
				array(
					'@type'            => 'NewsArticle',
					'headline'         => wp_specialchars_decode( get_the_title(), ENT_QUOTES ),
					'description'      => tractat_descripcio_seo(),
					'datePublished'    => get_the_date( 'c' ),
					'dateModified'     => get_the_modified_date( 'c' ),
					'mainEntityOfPage' => get_permalink(),
					'image'            => $img['url'] ?? null,
					'inLanguage'       => 'ca',
					'author'           => array(
						'@type' => 'Organization',
						'@id'   => $home . '#associacio',
						'name'  => "Associació Cultural del Tractat d'Almisrà",
						'url'   => $home,
					),
					'publisher'        => array( '@id' => $home . '#associacio' ),
				)
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => tractat_text_pla( $graf ),
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		) . "</script>\n";
	},
	20
);
