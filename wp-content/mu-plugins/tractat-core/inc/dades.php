<?php
/**
 * Dades pràctiques de l'Associació, editables en Ajustos → Dades del Tractat.
 *
 * Es fan servir des de qualsevol bloc amb l'origen de vinculació «tractat/dada» i des del SEO,
 * de manera que un telèfon o un horari es canvia una sola vegada.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indica si la nova web ja està en marxa.
 *
 * Mentre es prepara la migració, les rutes noves (/qui-ho-fem/, /arxiu/cartelleria/) i les
 * redireccions no s'activen: així la web antiga continua funcionant sense canvis.
 */
function tractat_en_marxa(): bool {
	return 'publicat' === get_option( 'tractat_estat', 'preparacio' );
}

/**
 * Definició dels camps: clau => [etiqueta, valor per defecte, tipus, ajuda].
 * Els valors per defecte són els que publica la web actual.
 */
function tractat_camps_dades(): array {
	return array(
		'telefon'           => array( __( 'Telèfon', 'tractat-core' ), '96 582 02 57', 'text', '' ),
		'correu'            => array( __( 'Correu públic', 'tractat-core' ), 'tractatdalmisra@gmail.com', 'email', '' ),
		'correu_formularis' => array( __( 'Correu que rep els formularis', 'tractat-core' ), 'tractatdalmisra@gmail.com', 'text', __( 'Pots posar-ne més d\'un, separats per comes.', 'tractat-core' ) ),
		'municipi'          => array( __( 'Municipi', 'tractat-core' ), 'El Camp de Mirra', 'text', '' ),
		'codi_postal'       => array( __( 'Codi postal', 'tractat-core' ), '03469', 'text', '' ),
		'museu_adreca'      => array( __( 'Adreça del Centre d\'Interpretació', 'tractat-core' ), 'Carrer del Raval, 11', 'text', '' ),
		'museu_horari'      => array( __( 'Horari del Centre (text)', 'tractat-core' ), 'Divendres i dissabtes, d\'11 a 13.30 h', 'text', __( 'Este text apareix en la portada, la pàgina del museu i el peu.', 'tractat-core' ) ),
		'museu_horari_seo'  => array( __( 'Horari del Centre (format per a cercadors)', 'tractat-core' ), 'Fr,Sa 11:00-13:30', 'text', __( 'Dies en anglés abreujat: Mo, Tu, We, Th, Fr, Sa, Su. Exemple: Fr,Sa 11:00-13:30', 'tractat-core' ) ),
		'nif'               => array( __( 'NIF de l\'Associació', 'tractat-core' ), '', 'text', __( 'La llei obliga a publicar-lo en l\'avís legal.', 'tractat-core' ) ),
		'domicili'          => array( __( 'Domicili social', 'tractat-core' ), '', 'text', __( 'Ix en l\'avís legal i en la política de privadesa.', 'tractat-core' ) ),
		'registre'          => array( __( 'Registre d\'associacions', 'tractat-core' ), '', 'text', __( 'Exemple: Registre d\'Associacions de la Comunitat Valenciana, número i secció.', 'tractat-core' ) ),
		'iban'              => array( __( 'Compte bancari per a quotes i aportacions', 'tractat-core' ), '', 'text', __( 'Es mostra en «Col·labora» i «Fes-te soci o sòcia».', 'tractat-core' ) ),
		'quota_adult'       => array( __( 'Quota anual de soci: persones adultes', 'tractat-core' ), '26,03 €', 'text', __( 'Escriu només la xifra (26,03) i l\'euro s\'afig tot sol. Apareix en «Fes-te soci o sòcia».', 'tractat-core' ) ),
		'quota_jove'        => array( __( 'Quota anual de soci: jóvens', 'tractat-core' ), '12,44 €', 'text', __( 'Si la deixes buida, no es mostra.', 'tractat-core' ) ),
		'aportacio_amics'   => array( __( 'Aportació anual dels Amics del Tractat', 'tractat-core' ), '12,44 €', 'text', __( 'Apareix en «Col·labora». Si canvies l\'import, revisa la frase d\'eixa pàgina que el relaciona amb l\'any 1244.', 'tractat-core' ) ),
		'proxima_data'      => array( __( 'Pròxima representació: data i hora', 'tractat-core' ), '', 'datetime-local', __( 'Ompli-ho quan estiga confirmada. Si està buit o ja ha passat, Google no rep cap data concreta.', 'tractat-core' ) ),
		'proxima_lloc'      => array( __( 'Pròxima representació: lloc', 'tractat-core' ), 'Plaça de l\'Església', 'text', '' ),
		'facebook'          => array( 'Facebook', 'https://www.facebook.com/TractatAlmisra', 'url', '' ),
		'youtube'           => array( 'YouTube', 'https://www.youtube.com/channel/UC6LzKB3DVo8YPjPs3PFbcYw', 'url', '' ),
		'x'                 => array( 'X / Twitter', '', 'url', __( 'La web antiga enllaçava https://twitter.com/tractatalmisra. Posa-la només si el compte continua actiu.', 'tractat-core' ) ),
	);
}

/** Torna una dada (o el valor per defecte). */
function tractat_dada( string $clau ): string {
	if ( 'copyright' === $clau ) {
		/* translators: %s: any actual */
		return sprintf( __( '© %s Associació Cultural del Tractat d\'Almisrà', 'tractat-core' ), wp_date( 'Y' ) );
	}
	$camps = tractat_camps_dades();
	$desat = (array) get_option( 'tractat_dades', array() );
	return (string) ( $desat[ $clau ] ?? $camps[ $clau ][1] ?? '' );
}

add_action(
	'admin_menu',
	static function () {
		add_options_page( __( 'Dades del Tractat', 'tractat-core' ), __( 'Dades del Tractat', 'tractat-core' ), 'edit_pages', 'tractat-dades', 'tractat_pantalla_dades' );
	}
);

// El personal amb rol d'Editor també pot actualitzar estes dades.
add_filter( 'option_page_capability_tractat_dades', static fn() => 'edit_pages' );

add_action(
	'admin_init',
	static function () {
		register_setting( 'tractat_dades', 'tractat_dades', array( 'sanitize_callback' => 'tractat_neteja_dades' ) );
	}
);

/** Valida el que arriba del formulari d'ajustos. */
function tractat_neteja_dades( $entrada ): array {
	$net = array();
	foreach ( tractat_camps_dades() as $clau => $camp ) {
		if ( ! is_array( $entrada ) || ! isset( $entrada[ $clau ] ) ) {
			continue; // Un camp que no ve no és un camp buit: conserva el valor per defecte.
		}
		$valor        = trim( (string) $entrada[ $clau ] );
		$net[ $clau ] = match ( true ) {
			'url' === $camp[2]             => esc_url_raw( $valor ),
			'email' === $camp[2]           => sanitize_email( $valor ),
			'correu_formularis' === $clau  => implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', $valor ) ) ) ),
			in_array( $clau, array( 'quota_adult', 'quota_jove', 'aportacio_amics' ), true ) => tractat_import( $valor ),
			default                        => sanitize_text_field( $valor ),
		};
	}
	return $net;
}

/** «26.03», «26,03» o «26,03€» es guarden com a «26,03 €». Un text («gratuïta») es respecta. */
function tractat_import( string $valor ): string {
	$valor = sanitize_text_field( $valor );
	if ( ! preg_match( '/^(\d+)(?:[.,](\d{1,2}))?\s*(?:€|euros?)?$/iu', $valor, $m ) ) {
		return $valor;
	}
	return $m[1] . ( empty( $m[2] ) ? '' : ',' . str_pad( $m[2], 2, '0' ) ) . "\u{00A0}€";
}

/** Pantalla d'ajustos. */
function tractat_pantalla_dades(): void {
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Dades del Tractat', 'tractat-core' ); ?></h1>
		<p><?php esc_html_e( 'Estes dades apareixen en el peu, la portada, la pàgina de contacte, el museu i les pàgines de socis i col·laboració. Canvia-les ací i s\'actualitzaran pertot arreu.', 'tractat-core' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'tractat_dades' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( tractat_camps_dades() as $clau => $camp ) : ?>
					<tr>
						<th scope="row"><label for="tractat-<?php echo esc_attr( $clau ); ?>"><?php echo esc_html( $camp[0] ); ?></label></th>
						<td>
							<input class="regular-text" type="<?php echo esc_attr( $camp[2] ); ?>" id="tractat-<?php echo esc_attr( $clau ); ?>" name="tractat_dades[<?php echo esc_attr( $clau ); ?>]" value="<?php echo esc_attr( tractat_dada( $clau ) ); ?>">
							<?php if ( $camp[3] ) : ?>
								<p class="description"><?php echo esc_html( $camp[3] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Orígens de vinculació de blocs (Block Bindings).
 *
 * - tractat/dada   {"clau":"telefon"}   → una dada de la pantalla d'ajustos.
 * - tractat/compte {"clau":"cartells"}  → nombre real de peces de l'arxiu.
 *
 * Enmig d'una frase, la dada s'escriu amb un codi curt: [tractat_dada clau="quota_adult"].
 */
add_action(
	'init',
	static function () {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}
		register_block_bindings_source(
			'tractat/dada',
			array(
				'label'              => __( 'Dades del Tractat', 'tractat-core' ),
				'get_value_callback' => static function ( array $args, $bloc, string $atribut ) {
					$clau  = (string) ( $args['clau'] ?? '' );
					$valor = tractat_dada( $clau );
					if ( '' === $valor ) {
						return null;
					}
					if ( 'url' === $atribut ) {
						return esc_url( $valor );
					}
					return match ( $clau ) {
						'telefon' => sprintf( '<a href="tel:+34%s">%s</a>', preg_replace( '/\D/', '', $valor ), esc_html( $valor ) ),
						'correu'  => sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $valor ) ),
						// L'apòstrof tipogràfic no ix tot sol davant d'un número («d'11»).
						default   => esc_html( str_replace( "'", '’', $valor ) ),
					};
				},
			)
		);
		register_block_bindings_source(
			'tractat/compte',
			array(
				'label'              => __( 'Nombre de peces de l\'arxiu', 'tractat-core' ),
				'get_value_callback' => static fn( array $args ) => esc_html( tractat_compta_peces( (string) ( $args['clau'] ?? '' ) ) ),
			)
		);
	}
);

/** La mateixa dada enmig d'una frase, en pàgines i notícies: [tractat_dada clau="quota_adult"]. */
add_shortcode( 'tractat_dada', static fn( $a ) => esc_html( str_replace( "'", '’', tractat_dada( sanitize_key( $a['clau'] ?? '' ) ) ) ) );

/** Un paràgraf vinculat a una dada buida no es mostra (ni l'etiqueta que l'acompanya en el mateix grup «dada»). */
add_filter(
	'render_block',
	static function ( string $html, array $bloc ) {
		$clau = static fn( array $b ) => 'tractat/dada' === ( $b['attrs']['metadata']['bindings']['content']['source'] ?? '' ) ? (string) ( $b['attrs']['metadata']['bindings']['content']['args']['clau'] ?? '' ) : null;
		$buit = static fn( array $b ) => null !== $clau( $b ) && '' === tractat_dada( $clau( $b ) );
		if ( $buit( $bloc ) ) {
			return '';
		}
		if ( 'core/group' === $bloc['blockName'] && str_contains( ' ' . ( $bloc['attrs']['className'] ?? '' ) . ' ', ' dada ' ) ) {
			foreach ( $bloc['innerBlocks'] as $dins ) {
				if ( $buit( $dins ) ) {
					return '';
				}
			}
		}
		return $html;
	},
	10,
	2
);

/** Compta les peces reals: cartells publicats o imatges de la galeria d'una pàgina. */
function tractat_compta_peces( string $clau ): string {
	if ( 'cartells' === $clau ) {
		$n = (int) ( wp_count_posts( 'cartell' )->publish ?? 0 );
		/* translators: %s: nombre de cartells */
		return sprintf( _n( '%s cartell', '%s cartells', $n, 'tractat-core' ), number_format_i18n( $n ) );
	}
	$pagina = get_page_by_path( 'arxiu/' . $clau );
	$n      = $pagina ? substr_count( $pagina->post_content, '<!-- wp:image ' ) : 0;
	return sprintf(
		match ( $clau ) {
			'les-fotos-del-tractat-dalmisra' => _n( '%s fotografia', '%s fotografies', $n, 'tractat-core' ),
			'auques'                         => _n( '%s imatge', '%s imatges', $n, 'tractat-core' ),
			'publicacions'                   => _n( '%s publicació', '%s publicacions', $n, 'tractat-core' ),
			'recull-de-premsa'               => _n( '%s retall', '%s retalls', $n, 'tractat-core' ),
			default                          => _n( '%s peça', '%s peces', $n, 'tractat-core' ),
		},
		number_format_i18n( $n )
	);
}
