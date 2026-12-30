<?php
/**
 * El Tractat → Textos i imatges: tots els textos, vinyetes, botons i imatges d'una pàgina en caselles.
 *
 * No guarda res a banda: llig els blocs de la pàgina i escriu damunt d'ells. Per això l'editor de blocs i
 * esta pantalla sempre diuen el mateix, i cada canvi queda en les revisions de la pàgina.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

const TRACTAT_TEXTOS_PAGINA = 'tractat-textos';

/** On és el text de cada bloc: etiqueta, patró (obertura, text, tancament). */
function tractat_textos_patrons(): array {
	return array(
		'core/heading'   => array( __( 'Títol', 'tractat-core' ), '#^(\s*<h[1-6]\b[^>]*>)(.*)(</h[1-6]>\s*)$#su' ),
		'core/paragraph' => array( __( 'Text', 'tractat-core' ), '#^(\s*<p\b[^>]*>)(.*)(</p>\s*)$#su' ),
		'core/list-item' => array( __( 'Punt de la llista', 'tractat-core' ), '#^(\s*<li\b[^>]*>)(.*?)((?:</li>\s*)?)$#su' ),
		'core/button'    => array( __( 'Botó', 'tractat-core' ), '#^(.*<a\b[^>]*>)(.*)(</a>.*)$#su' ),
		'core/details'   => array( __( 'Títol del desplegable', 'tractat-core' ), '#(<summary\b[^>]*>)(.*?)(</summary>)#su' ),
		'core/quote'     => array( __( 'Qui ho diu', 'tractat-core' ), '#(<cite\b[^>]*>)(.*?)(</cite>)#su' ),
		'core/image'     => array( __( 'Peu de la imatge', 'tractat-core' ), '#(<figcaption\b[^>]*>)(.*?)(</figcaption>)#su' ),
	);
}

/** Marques que es poden posar dins d'un text. */
function tractat_textos_marques(): array {
	$comu = array( 'class' => true, 'lang' => true );
	return array(
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true ) + $comu,
		'br'     => array(),
		'strong' => $comu,
		'b'      => $comu,
		'em'     => $comu,
		'i'      => $comu,
		'span'   => $comu,
		'abbr'   => array( 'title' => true ) + $comu,
		'sup'    => $comu,
		'sub'    => $comu,
	);
}

/** Del bloc a la casella: els salts de línia es veuen com a salts de línia. */
function tractat_textos_mostra( string $html ): string {
	return trim( str_replace( array( '&nbsp;', '&amp;' ), array( "\u{00A0}", '&' ), (string) preg_replace( '#\s*<br\s*/?>\s*#i', "\n", $html ) ) );
}

/** De la casella al bloc. */
function tractat_textos_neteja( string $text ): string {
	return str_replace( "\n", '<br>', trim( wp_kses( $text, tractat_textos_marques() ) ) );
}

/** Posició del text dins d'un bloc: [índex del tros, coincidències] o null. */
function tractat_textos_troba( array $bloc ): ?array {
	$patro = tractat_textos_patrons()[ $bloc['blockName'] ][1] ?? '';
	if ( ! $patro ) {
		return null;
	}
	foreach ( $bloc['innerContent'] as $i => $tros ) {
		if ( is_string( $tros ) && preg_match( $patro, $tros, $m, PREG_OFFSET_CAPTURE ) ) {
			return array( $i, $m );
		}
	}
	return null;
}

/** Primer valor d'un atribut HTML del bloc. */
function tractat_textos_atribut( array $bloc, string $etiqueta, string $atribut ): string {
	$p = new WP_HTML_Tag_Processor( implode( '', array_filter( $bloc['innerContent'], 'is_string' ) ) );
	return $p->next_tag( $etiqueta ) ? (string) $p->get_attribute( $atribut ) : '';
}

/** Canvia atributs de la primera etiqueta que coincidix. */
function tractat_textos_canvia_atributs( array $bloc, string $etiqueta, array $atributs ): array {
	foreach ( $bloc['innerContent'] as $i => $tros ) {
		if ( ! is_string( $tros ) ) {
			continue;
		}
		$p = new WP_HTML_Tag_Processor( $tros );
		if ( $p->next_tag( $etiqueta ) ) {
			foreach ( $atributs as $k => $v ) {
				$p->set_attribute( $k, $v );
			}
			$bloc['innerContent'][ $i ] = $p->get_updated_html();
			break;
		}
	}
	return $bloc;
}

/** Caselles d'un bloc: clau => [etiqueta, tipus (text|url|imatge), valor]. */
function tractat_textos_camps( array $bloc ): array {
	$nom = (string) $bloc['blockName'];
	$c   = array();
	if ( isset( $bloc['attrs']['metadata']['bindings'] ) ) {
		return $c; // Ix de «Dades del Tractat».
	}
	if ( 'core/image' === $nom || 'core/cover' === $nom ) {
		$c['imatge'] = array( __( 'Imatge', 'tractat-core' ), 'imatge', (string) ( $bloc['attrs']['id'] ?? 0 ) );
	}
	$t = tractat_textos_troba( $bloc );
	if ( $t || 'core/image' === $nom ) {
		$vinyeta   = str_contains( $bloc['attrs']['className'] ?? '', 'vinyeta' );
		$globus    = 1 === preg_match( '/\b(?:vinyeta--globus|ninot)\b/', $bloc['attrs']['className'] ?? '' );
		$etiqueta  = $globus ? __( 'Text del globus', 'tractat-core' ) : ( $vinyeta ? __( 'Text de la cartel·la', 'tractat-core' ) : tractat_textos_patrons()[ $nom ][0] );
		$c['text'] = array( $etiqueta, 'text', tractat_textos_mostra( $t ? $t[1][2][0] : '' ) );
	}
	if ( 'core/image' === $nom || 'core/cover' === $nom ) {
		$c['alt'] = array( __( 'Descripció per a qui no la veu', 'tractat-core' ), 'linia', tractat_textos_atribut( $bloc, 'img', 'alt' ) );
	}
	if ( 'core/button' === $nom ) {
		$c['url'] = array( __( 'Enllaç del botó', 'tractat-core' ), 'url', tractat_textos_atribut( $bloc, 'a', 'href' ) );
	}
	if ( 'core/embed' === $nom ) {
		$c['video'] = array( __( 'Enllaç del vídeo (YouTube o Vimeo)', 'tractat-core' ), 'url', (string) ( $bloc['attrs']['url'] ?? '' ) );
	}
	return $c;
}

/** Posa un text en el seu lloc. En una imatge sense peu, el crea; si es deixa buit, el lleva. */
function tractat_textos_posa_text( array $bloc, string $text ): array {
	$net = tractat_textos_neteja( $text );
	$t   = tractat_textos_troba( $bloc );
	if ( $t ) {
		[ $i, $m ] = $t;
		$tros      = $bloc['innerContent'][ $i ];
		if ( 'core/image' === $bloc['blockName'] && '' === $net ) {
			$bloc['innerContent'][ $i ] = substr_replace( $tros, '', $m[0][1], strlen( $m[0][0] ) );
		} else {
			$bloc['innerContent'][ $i ] = substr_replace( $tros, $net, $m[2][1], strlen( $m[2][0] ) );
		}
	} elseif ( 'core/image' === $bloc['blockName'] && '' !== $net ) {
		$bloc['innerContent'][0] = preg_replace( '#</figure>\s*$#', '<figcaption class="wp-element-caption">' . strtr( $net, array( '\\' => '\\\\', '$' => '\$' ) ) . '</figcaption>$0', $bloc['innerContent'][0] );
	}
	return $bloc;
}

/** Canvia la imatge d'un bloc per una altra de la Galeria. */
function tractat_textos_posa_imatge( array $bloc, int $id ): array {
	if ( ! wp_attachment_is_image( $id ) ) {
		return $bloc;
	}
	$portada = 'core/cover' === $bloc['blockName'];
	$url     = (string) wp_get_attachment_image_url( $id, $portada ? 'full' : ( $bloc['attrs']['sizeSlug'] ?? 'full' ) );
	$classe  = preg_replace( '/\bwp-image-\d+\b/', 'wp-image-' . $id, tractat_textos_atribut( $bloc, 'img', 'class' ) );
	$alt     = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	$bloc    = tractat_textos_canvia_atributs( $bloc, 'img', array( 'src' => $url, 'class' => $classe ) + ( $alt ? array( 'alt' => $alt ) : array() ) );

	$bloc['attrs']['id'] = $id;
	if ( $portada ) {
		$bloc['attrs']['url'] = $url;
		if ( $alt ) {
			$bloc['attrs']['alt'] = $alt;
		}
	} elseif ( 'media' === ( $bloc['attrs']['linkDestination'] ?? '' ) ) {
		$bloc = tractat_textos_canvia_atributs( $bloc, 'a', array( 'href' => (string) wp_get_attachment_url( $id ) ) );
	}
	return $bloc;
}

/** Canvia un vídeo. Només YouTube i Vimeo, que són els que la web sap mostrar sense galetes prèvies. */
function tractat_textos_posa_video( array $bloc, string $url ): array {
	$amfitrio = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( ! preg_match( '/(^|\.)(vimeo\.com|youtube\.com|youtu\.be)$/', $amfitrio ) ) {
		return $bloc;
	}
	$nou  = str_contains( $amfitrio, 'vimeo' ) ? 'vimeo' : 'youtube';
	$vell = $bloc['attrs']['providerNameSlug'] ?? $nou;
	$html = str_replace( array( "is-provider-$vell", "wp-block-embed-$vell" ), array( "is-provider-$nou", "wp-block-embed-$nou" ), $bloc['innerContent'][0] );

	$bloc['innerContent'][0]           = preg_replace_callback( '#(<div class="wp-block-embed__wrapper">)(.*?)(</div>)#s', static fn( $m ) => $m[1] . "\n" . esc_url( $url ) . "\n" . $m[3], $html );
	$bloc['attrs']['url']              = $url;
	$bloc['attrs']['providerNameSlug'] = $nou;
	return $bloc;
}

/** Aplica el valor d'una casella. */
function tractat_textos_aplica( array $bloc, string $clau, string $valor ): array {
	switch ( $clau ) {
		case 'text':
			return tractat_textos_posa_text( $bloc, $valor );
		case 'imatge':
			return tractat_textos_posa_imatge( $bloc, (int) $valor );
		case 'alt':
			$valor = sanitize_text_field( $valor );
			if ( 'core/cover' === $bloc['blockName'] ) {
				$bloc['attrs']['alt'] = $valor;
			}
			return tractat_textos_canvia_atributs( $bloc, 'img', array( 'alt' => $valor ) );
		case 'url':
			return tractat_textos_canvia_atributs( $bloc, 'a', array( 'href' => esc_url_raw( $valor ) ) );
		case 'video':
			return tractat_textos_posa_video( $bloc, esc_url_raw( $valor ) );
	}
	return $bloc;
}

/** Recorre els blocs i aplica una funció a cada un, amb el seu camí («0.2.1»). */
function tractat_textos_recorre( array $blocs, callable $f, string $cami = '' ): array {
	foreach ( $blocs as $i => $b ) {
		if ( $b['blockName'] ) {
			$c           = '' === $cami ? (string) $i : $cami . '.' . $i;
			$blocs[ $i ] = $f( $b, $c );
			if ( $b['innerBlocks'] ) {
				$blocs[ $i ]['innerBlocks'] = tractat_textos_recorre( $b['innerBlocks'], $f, $c );
			}
		}
	}
	return $blocs;
}

/** Pàgines i textos compartits que es poden editar. */
function tractat_textos_llista(): array {
	$tots = get_posts(
		array(
			'post_type'   => array( 'page', 'wp_block' ),
			'post_status' => array( 'publish', 'draft' ),
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		)
	);
	$l    = array( 'page' => array(), 'wp_block' => array() );
	$ini  = (int) get_option( 'page_on_front' );
	foreach ( $tots as $p ) {
		if ( has_blocks( $p->post_content ) && current_user_can( 'edit_post', $p->ID ) ) {
			$l[ $p->post_type ][ $p->ID ] = $p->ID === $ini ? __( 'Portada', 'tractat-core' ) : $p->post_title . ( 'draft' === $p->post_status ? ' (' . __( 'esborrany', 'tractat-core' ) . ')' : '' );
		}
	}
	if ( isset( $l['page'][ $ini ] ) ) {
		$l['page'] = array( $ini => $l['page'][ $ini ] ) + $l['page'];
	}
	return $l;
}

/** Desa els canvis d'una pàgina. Torna quantes caselles han canviat, o -1 si la pàgina ja no és la mateixa. */
function tractat_textos_desa( WP_Post $post, array $valors, string $empremta ): int {
	if ( ! hash_equals( md5( $post->post_content ), $empremta ) ) {
		return -1;
	}
	$n     = 0;
	$blocs = tractat_textos_recorre(
		parse_blocks( $post->post_content ),
		static function ( array $b, string $cami ) use ( $valors, &$n ): array {
			foreach ( tractat_textos_camps( $b ) as $clau => $camp ) {
				$nou = $valors[ $cami ][ $clau ] ?? null;
				if ( ! is_string( $nou ) ) {
					continue;
				}
				$nou = trim( str_replace( "\r\n", "\n", $nou ) );
				if ( $nou !== $camp[2] ) {
					$b = tractat_textos_aplica( $b, $clau, $nou );
					++$n;
				}
			}
			return $b;
		}
	);
	if ( $n ) {
		wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => serialize_blocks( $blocs ) ) ) );
	}
	return $n;
}

add_action(
	'admin_menu',
	static function () {
		$t = __( 'Textos i imatges', 'tractat-core' );
		$p = add_menu_page( $t, __( 'El Tractat', 'tractat-core' ), 'edit_pages', TRACTAT_TEXTOS_PAGINA, 'tractat_pantalla_textos', 'dashicons-book-alt', 4 );
		add_submenu_page( TRACTAT_TEXTOS_PAGINA, $t, $t, 'edit_pages', TRACTAT_TEXTOS_PAGINA, 'tractat_pantalla_textos' );
		add_submenu_page( TRACTAT_TEXTOS_PAGINA, __( 'Dades i quotes', 'tractat-core' ), __( 'Dades i quotes', 'tractat-core' ), 'edit_pages', 'options-general.php?page=tractat-dades' );
		add_action( 'load-' . $p, 'tractat_textos_rep' );
		add_action(
			'admin_print_styles-' . $p,
			static function () {
				wp_enqueue_media();
				wp_enqueue_style( 'tractat-textos', TRACTAT_CORE_URL . 'assets/textos.css', array(), TRACTAT_CORE_VERSIO );
				wp_enqueue_script( 'tractat-textos', TRACTAT_CORE_URL . 'assets/textos.js', array( 'media-editor' ), TRACTAT_CORE_VERSIO, true );
				wp_localize_script(
					'tractat-textos',
					'tractatTextos',
					array(
						'tria'  => __( 'Tria una imatge', 'tractat-core' ),
						'posa'  => __( 'Posa esta imatge', 'tractat-core' ),
						'nova'  => __( 'Imatge nova: prem «Desa els canvis»', 'tractat-core' ),
					)
				);
			}
		);
	}
);

/** Imatges de fons que es trien en cada pantalla: clau => [etiqueta, ID]. */
function tractat_textos_fons( ?WP_Post $post ): array {
	if ( $post ) {
		// La portada té la coberta de còmic: la seua imatge destacada és la que ensenyen WhatsApp o Facebook.
		$ini = (int) get_option( 'page_on_front' ) === $post->ID;
		return 'page' === $post->post_type
			? array( $ini ? 'compartir' : 'pagina' => array( $ini ? __( 'Imatge que ix en compartir la web', 'tractat-core' ) : __( 'Capçalera de la pàgina', 'tractat-core' ), (int) get_post_thumbnail_id( $post ) ) )
			: array();
	}
	$f = array();
	foreach ( tractat_fons_llocs() as $clau => $nom ) {
		$f[ $clau ] = array( $nom, tractat_fons( $clau ) );
	}
	return $f;
}

/** Desa les imatges de fons. Torna quantes han canviat. */
function tractat_textos_desa_fons( ?WP_Post $post, array $valors ): int {
	$n   = 0;
	$tot = (array) get_option( 'tractat_fons', array() );
	foreach ( tractat_textos_fons( $post ) as $clau => [ , $ara ] ) {
		$nou = isset( $valors[ $clau ] ) && is_scalar( $valors[ $clau ] ) ? absint( $valors[ $clau ] ) : $ara;
		if ( $nou === $ara || ( $nou && ! wp_attachment_is_image( $nou ) ) ) {
			continue;
		}
		++$n;
		if ( $post ) {
			$nou ? update_post_meta( $post->ID, '_thumbnail_id', $nou ) : delete_post_meta( $post->ID, '_thumbnail_id' );
		} else {
			$tot[ $clau ] = $nou;
		}
	}
	if ( $n && ! $post ) {
		update_option( 'tractat_fons', array_filter( $tot ) );
	}
	return $n;
}

/** Rep el formulari i torna a la mateixa pantalla. */
function tractat_textos_rep(): void {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['tractat_post'] ) ) {
		return;
	}
	$id = absint( $_POST['tractat_post'] );
	check_admin_referer( 'tractat_textos_' . $id );
	$fons = (array) wp_unslash( $_POST['f'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint() en desar.
	if ( ! $id ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'No tens permís per a canviar estes imatges.', 'tractat-core' ), 403 );
		}
		$n = tractat_textos_desa_fons( null, $fons );
		wp_safe_redirect( add_query_arg( array( 'page' => TRACTAT_TEXTOS_PAGINA, 'que' => 'fons', 'fet' => $n ), admin_url( 'admin.php' ) ) );
		exit;
	}
	$post = get_post( $id );
	if ( ! $post || ! in_array( $post->post_type, array( 'page', 'wp_block' ), true ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'No tens permís per a canviar esta pàgina.', 'tractat-core' ), 403 );
	}
	// Cada valor es neteja segons el seu camp en tractat_textos_aplica().
	$valors = (array) wp_unslash( $_POST['t'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$n      = tractat_textos_desa( $post, $valors, sanitize_key( $_POST['empremta'] ?? '' ) );
	if ( $n >= 0 ) {
		$n += tractat_textos_desa_fons( $post, $fons );
	}
	wp_safe_redirect( add_query_arg( array( 'page' => TRACTAT_TEXTOS_PAGINA, 'que' => $id, 'fet' => $n ), admin_url( 'admin.php' ) ) );
	exit;
}

/** Agrupa les caselles per seccions: cada títol de primer o segon nivell (o franja) n'obri una. */
function tractat_textos_seccions( WP_Post $post ): array {
	$s      = array();
	$actual = -1;
	$franja = '';
	tractat_textos_recorre(
		parse_blocks( $post->post_content ),
		static function ( array $b, string $cami ) use ( &$s, &$actual, &$franja ): array {
			$classe = $b['attrs']['className'] ?? '';
			$arrel  = strtok( $cami, '.' );
			$camps  = tractat_textos_camps( $b );
			if ( ! $camps ) {
				return $b;
			}
			$titol = 'core/heading' === $b['blockName'] && ( $b['attrs']['level'] ?? 2 ) <= 2;
			$nova  = $actual < 0 || ( $arrel !== $franja && ( str_contains( $cami, '.' ) || 'core/cover' === $b['blockName'] ) );
			$dalt   = $titol && ! str_contains( $cami, '.' ); // Títol solt en la pàgina: el que hi ha abans és l'entrada.
			$h1     = $titol && 1 === ( $b['attrs']['level'] ?? 2 );
			if ( $nova || $dalt || ( $titol && ! $h1 && $s[ $actual ]['titol'] ) ) {
				$s[ ++$actual ] = array( 'titol' => 'core/cover' === $b['blockName'] ? __( 'Coberta', 'tractat-core' ) : '', 'camps' => array() );
				$franja         = $arrel;
			}
			if ( $titol && ! $s[ $actual ]['titol'] ) {
				$s[ $actual ]['titol'] = wp_strip_all_tags( str_replace( "\n", ' ', $camps['text'][2] ) );
			}
			$s[ $actual ]['camps'][ $cami ] = array( $b['blockName'], $classe, $camps );
			return $b;
		}
	);
	foreach ( $s as $i => $x ) {
		if ( ! $x['titol'] ) {
			$primer           = array_values( array_filter( array_column( array_merge( ...array_map( 'array_values', array_column( $x['camps'], 2 ) ) ), 2 ), static fn( $v ) => $v && ! is_numeric( $v ) ) );
			$s[ $i ]['titol'] = $primer ? wp_trim_words( wp_strip_all_tags( $primer[0] ), 7, '…' ) : __( 'Imatges', 'tractat-core' );
		}
	}
	return $s;
}

/** Pinta una casella. */
function tractat_textos_casella( string $cami, string $clau, array $camp ): void {
	[ $etiqueta, $tipus, $valor ] = $camp;
	$id  = 't-' . str_replace( '.', '-', $cami ) . '-' . $clau;
	$nom = 't[' . $cami . '][' . $clau . ']';
	if ( 'imatge' === $tipus ) {
		printf(
			'<div class="tt-imatge"><img src="%s" alt=""><input type="hidden" name="%s" value="%s"><button type="button" class="button">%s</button></div>',
			esc_url( (string) wp_get_attachment_image_url( (int) $valor, 'medium' ) ),
			esc_attr( $nom ),
			esc_attr( $valor ),
			esc_html__( 'Canvia la imatge', 'tractat-core' )
		);
		return;
	}
	printf( '<p class="tt-camp tt-camp--%s"><label for="%s">%s</label>', esc_attr( $clau ), esc_attr( $id ), esc_html( $etiqueta ) );
	if ( 'text' === $tipus ) {
		$linies = max( 1, substr_count( $valor, "\n" ) + (int) ceil( mb_strlen( $valor ) / 80 ) );
		printf( '<textarea id="%s" name="%s" rows="%d">%s</textarea>', esc_attr( $id ), esc_attr( $nom ), (int) min( 14, $linies ), esc_textarea( $valor ) );
	} else {
		printf( '<input type="text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $nom ), esc_attr( $valor ) );
	}
	echo '</p>';
}

/** Pinta la tria d'una imatge de fons. */
function tractat_textos_casella_fons( string $clau, string $etiqueta, int $id ): void {
	$xarxes = 'compartir' === $clau;
	?>
	<div class="tt-bloc tt-bloc--image">
		<h3><?php echo esc_html( $etiqueta ); ?></h3>
		<div class="tt-imatge<?php echo $id ? '' : ' es-buida'; ?>">
			<img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $id, 'medium' ) ); ?>" alt="">
			<span class="tt-buida"><?php $xarxes ? esc_html_e( 'Ara ix la primera imatge de la portada', 'tractat-core' ) : esc_html_e( 'Ara ix el dibuix de sèrie', 'tractat-core' ); ?></span>
			<input type="hidden" name="f[<?php echo esc_attr( $clau ); ?>]" value="<?php echo (int) $id; ?>">
			<button type="button" class="button"><?php esc_html_e( 'Tria una imatge', 'tractat-core' ); ?></button>
			<button type="button" class="button-link tt-lleva"><?php $xarxes ? esc_html_e( 'Lleva-la', 'tractat-core' ) : esc_html_e( 'Torna al dibuix de sèrie', 'tractat-core' ); ?></button>
		</div>
		<?php if ( $xarxes ) : ?>
			<p class="description"><?php esc_html_e( 'És la que ensenyen WhatsApp o Facebook quan algú envia l\'adreça de la web. Millor un JPG de 1200 × 630.', 'tractat-core' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/** Pantalla. */
function tractat_pantalla_textos(): void {
	$llista = tractat_textos_llista();
	$tots   = $llista['page'] + $llista['wp_block'];
	$fons   = 'fons' === ( $_GET['que'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$que    = absint( $_GET['que'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$que    = isset( $tots[ $que ] ) ? $que : (int) array_key_first( $tots );
	$post   = $fons || ! $que ? null : get_post( $que );
	$fet    = isset( $_GET['fet'] ) ? (int) $_GET['fet'] : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap tractat-textos">
		<h1><?php esc_html_e( 'Textos i imatges', 'tractat-core' ); ?></h1>
		<?php if ( ! $post && ! $fons ) : ?>
			<p><?php esc_html_e( 'Encara no hi ha cap pàgina nova. Primer, prepara el contingut en Eines → Migració del Tractat.', 'tractat-core' ); ?></p></div>
			<?php
			return;
		endif;
		if ( null !== $fet ) :
			$revisions = $fet > 0 && $post ? wp_get_post_revisions_url( $que ) : '';
			?>
			<div class="notice notice-<?php echo $fet < 0 ? 'error' : 'success'; ?> is-dismissible"><p>
				<?php
				if ( $fet < 0 ) {
					esc_html_e( 'No s\'ha desat res: algú ha canviat esta pàgina mentres l\'editaves. Torna a fer el canvi sobre la versió d\'ara.', 'tractat-core' );
				} elseif ( 0 === $fet ) {
					esc_html_e( 'No hi havia cap canvi per a desar.', 'tractat-core' );
				} else {
					/* translators: %d: nombre de canvis */
					echo esc_html( sprintf( _n( '%d canvi desat.', '%d canvis desats.', $fet, 'tractat-core' ), $fet ) );
				}
				if ( $revisions ) {
					printf( ' <a href="%s">%s</a>', esc_url( $revisions ), esc_html__( 'Torna a una versió anterior', 'tractat-core' ) );
				}
				?>
			</p></div>
		<?php endif; ?>
		<form method="get" class="tt-tria">
			<input type="hidden" name="page" value="<?php echo esc_attr( TRACTAT_TEXTOS_PAGINA ); ?>">
			<label for="tt-que"><?php esc_html_e( 'Què vols canviar?', 'tractat-core' ); ?></label>
			<select id="tt-que" name="que">
				<?php foreach ( array( 'page' => __( 'Pàgines', 'tractat-core' ), 'wp_block' => __( 'Textos que es repetixen', 'tractat-core' ) ) as $tipus => $grup ) : ?>
					<optgroup label="<?php echo esc_attr( $grup ); ?>">
						<?php foreach ( $llista[ $tipus ] as $id => $nom ) : ?>
							<option value="<?php echo (int) $id; ?>" <?php selected( $id, $que ); ?>><?php echo esc_html( $nom ); ?></option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
				<optgroup label="<?php esc_attr_e( 'Il·lustracions', 'tractat-core' ); ?>">
					<option value="fons" <?php selected( $fons ); ?>><?php esc_html_e( 'Peu, llistes i pàgina no trobada', 'tractat-core' ); ?></option>
				</optgroup>
			</select>
			<button class="button"><?php esc_html_e( 'Obri', 'tractat-core' ); ?></button>
			<?php if ( $post && 'page' === $post->post_type ) : ?>
				<a href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Mira la pàgina', 'tractat-core' ); ?></a>
			<?php endif; ?>
		</form>
		<p class="description"><?php esc_html_e( 'Canvia el que vullgues i prem «Desa els canvis». Per a posar una paraula en negreta, <strong>així</strong>; en cursiva, <em>així</em>. El telèfon, l\'horari i les quotes estan en «Dades i quotes»; les persones, en «Qui ho fem», i els cartells, en «Cartells».', 'tractat-core' ); ?></p>
		<form method="post" id="tt-formulari">
			<?php wp_nonce_field( 'tractat_textos_' . ( $post->ID ?? 0 ) ); ?>
			<input type="hidden" name="tractat_post" value="<?php echo (int) ( $post->ID ?? 0 ); ?>">
			<input type="hidden" name="empremta" value="<?php echo esc_attr( $post ? md5( $post->post_content ) : '' ); ?>">
			<?php
			$imatges = tractat_textos_fons( $post );
			if ( $imatges ) :
				?>
				<details class="tt-seccio" open>
					<summary><?php echo esc_html( isset( $imatges['compartir'] ) ? __( 'Xarxes socials', 'tractat-core' ) : ( $post ? __( 'Capçalera', 'tractat-core' ) : __( 'Il·lustracions', 'tractat-core' ) ) ); ?></summary>
					<div class="tt-graella">
						<?php
						foreach ( $imatges as $clau => [ $etiqueta, $imatge ] ) {
							tractat_textos_casella_fons( $clau, $etiqueta, $imatge );
						}
						?>
					</div>
				</details>
				<?php
			endif;
			foreach ( $post ? tractat_textos_seccions( $post ) : array() as $i => $s ) :
				$v = 0;
				?>
				<details class="tt-seccio" <?php echo $i < 2 ? 'open' : ''; ?>>
					<summary><?php echo esc_html( $s['titol'] ); ?></summary>
					<div class="tt-graella">
						<?php
						foreach ( $s['camps'] as $cami => [ $nom, $classe, $camps ] ) :
							$tipus = str_replace( 'core/', '', $nom );
							if ( str_contains( $classe, 'vinyeta' ) ) {
								$tipus .= ' tt-bloc--vinyeta';
								/* translators: %d: número de vinyeta */
								$rotul = sprintf( __( 'Vinyeta %d', 'tractat-core' ), ++$v );
							} else {
								$rotul = '';
							}
							?>
							<div class="tt-bloc tt-bloc--<?php echo esc_attr( $tipus ); ?>">
								<?php
								if ( $rotul ) {
									echo '<h3>' . esc_html( $rotul ) . '</h3>';
								}
								foreach ( $camps as $clau => $camp ) {
									tractat_textos_casella( (string) $cami, $clau, $camp );
								}
								?>
							</div>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endforeach; ?>
			<div class="tt-desa"><?php submit_button( __( 'Desa els canvis', 'tractat-core' ), 'primary large', 'submit', false ); ?> <span class="tt-pendent" role="status" hidden><?php esc_html_e( 'Tens canvis sense desar', 'tractat-core' ); ?></span></div>
		</form>
	</div>
	<?php
}
