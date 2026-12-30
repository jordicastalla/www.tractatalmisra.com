<?php
/**
 * Assistent de migració: Eines → Migració del Tractat.
 *
 * 1. Prepara: crea pàgines (en esborrany), fitxes, cartells, menús i patrons. La web antiga no canvia.
 * 2. Posa en marxa: canvia el tema i intercanvia les pàgines antigues per les noves.
 * 3. Desfés: torna exactament a l'estat anterior.
 *
 * No esborra mai res. Al final dona la llista del que es pot esborrar a mà.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/ajuda.php';
require_once __DIR__ . '/pagines.php';

const TRACTAT_TEMA = 'tractat-almisra';

/* ---------- Temps i errors: hi ha allotjaments molt justets ---------- */

/** La faena no s'ha acabat, però convé continuar-la en una altra petició. */
class Tractat_Pausa extends RuntimeException {}

/** Més temps i memòria, si el servidor ho permet. Hi ha allotjaments que tenen set_time_limit() desactivada. */
function tractat_mes_marge(): void {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 );
	}
	wp_raise_memory_limit( 'image' );
}

/**
 * Faena per tandes. Amb segons, comença una tanda; sense, la para si ja s'ha passat de temps.
 * En cada tanda es crea almenys una cosa: així sempre s'avança.
 */
function tractat_tanda( float $segons = 0 ): void {
	static $fi = 0.0, $fets = 0;
	if ( $segons ) {
		$fi   = microtime( true ) + $segons;
		$fets = 0;
		return;
	}
	if ( $fi && $fets && microtime( true ) > $fi ) {
		throw new Tractat_Pausa();
	}
	++$fets;
}

/** Un error en una línia: què, on i amb quins límits. Sense camins del servidor. */
function tractat_descriu_error( string $missatge, string $fitxer = '', int $linia = 0 ): string {
	$missatge = strtok( $missatge, "\n" );
	$text     = $missatge . ( $fitxer ? ' (' . $fitxer . ':' . $linia . ')' : '' );
	$text     = str_replace( array( wp_normalize_path( ABSPATH ), ABSPATH ), '', wp_normalize_path( $text ) );
	return $text . ' · PHP ' . PHP_VERSION . ', ' . ini_get( 'memory_limit' ) . ', ' . ini_get( 'max_execution_time' ) . ' s · Tractat Core ' . TRACTAT_CORE_VERSIO;
}

/** Si un pas de l'assistent acaba en «error crític», que diga què ha passat i quede apuntat per a la pantalla. */
function tractat_explica_errors(): void {
	add_filter(
		'wp_php_error_message',
		static function ( $missatge, $error ) {
			$detall = tractat_descriu_error( (string) ( $error['message'] ?? '' ), (string) ( $error['file'] ?? '' ), (int) ( $error['line'] ?? 0 ) );
			set_transient( 'tractat_error', $detall, HOUR_IN_SECONDS );
			return $missatge . '<p><code>' . esc_html( $detall ) . '</code></p>';
		},
		10,
		2
	);
}

/** Si algú activa el tema nou a mà, es recorda quin hi havia: «Torna a la web antiga» l'ha de recuperar. */
add_action(
	'switch_theme',
	static function ( $nom, $nou, $vell ) {
		if ( TRACTAT_TEMA === $nou->get_stylesheet() && $vell instanceof WP_Theme && TRACTAT_TEMA !== $vell->get_stylesheet() && ! tractat_en_marxa() ) {
			update_option( 'tractat_tema_previ', $vell->get_stylesheet(), false );
		}
	},
	10,
	3
);

/* ---------- Registre: tot el que es toca, per a poder desfer-ho ---------- */

/** Registre de canvis. */
function tractat_registre(): array {
	return (array) get_option( 'tractat_registre', array() ) + array(
		'creats'    => array(), // clau => ID.
		'antigues'  => array(), // camí original => ID.
		'originals' => array(), // ID => camps d'abans.
		'metes'     => array(), // [ID, clau, valor d'abans o null].
		'opcions'   => array(), // opció => valor d'abans.
		'termes'    => array(), // [ID, taxonomia, IDs d'abans].
		'plugins'   => array(),
	);
}

/** Desa el registre. */
function tractat_desa_registre( array $r ): void {
	update_option( 'tractat_registre', $r, false );
}

/** ID del contingut creat amb una clau, encara que no arribara a quedar apuntat en el registre. */
function tractat_busca_clau( string $clau ): int {
	global $wpdb;
	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT m.post_id FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE m.meta_key = '_tractat_clau' AND m.meta_value = %s AND p.post_status <> 'trash' LIMIT 1", $clau ) ); // phpcs:ignore WordPress.DB
}

/** Crea un contingut una sola vegada (clau única). */
function tractat_crea( string $clau, array $post, array $metes = array() ): int {
	$r = tractat_registre();
	if ( isset( $r['creats'][ $clau ] ) && get_post( $r['creats'][ $clau ] ) && 'trash' !== get_post_status( $r['creats'][ $clau ] ) ) {
		return $r['creats'][ $clau ];
	}
	tractat_tanda();
	// Si una altra vegada es va quedar a mitges entre crear-lo i apuntar-lo, no se'n fa un altre.
	$id = tractat_busca_clau( $clau );
	if ( ! $id ) {
		$metes = array_filter( $metes, static fn( $v ) => '' !== $v && null !== $v ) + array( '_tractat_clau' => $clau );
		$id    = wp_insert_post( wp_slash( $post + array( 'comment_status' => 'closed', 'ping_status' => 'closed', 'meta_input' => $metes ) ), true );
	}
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( esc_html( $clau . ': ' . $id->get_error_message() ) );
	}
	$r['creats'][ $clau ] = $id;
	tractat_desa_registre( $r );
	return $id;
}

/**
 * Il·lustració de còmic (carpeta art/) passada a la Galeria una sola vegada. Així es pot canviar des de
 * l'editor com qualsevol altra imatge.
 */
function tractat_art( string $nom, string $alt, string $focus = '', string $ext = 'webp' ): int {
	$r       = tractat_registre();
	$c       = 'art:' . $nom;
	$id      = (int) ( $r['creats'][ $c ] ?? 0 );
	$id      = $id && wp_attachment_is_image( $id ) ? $id : tractat_busca_clau( $c );
	$intents = $id ? (int) get_post_meta( $id, '_tractat_intents', true ) : 0;
	if ( $id && ! $intents && isset( $r['creats'][ $c ] ) ) {
		return $id;
	}
	tractat_tanda();
	if ( ! $id ) {
		$origen = TRACTAT_CORE_DIR . '/migracio/art/' . $nom . '.' . $ext;
		$pujat  = is_readable( $origen ) ? wp_upload_bits( $nom . '.' . $ext, null, file_get_contents( $origen ) ) : array( 'error' => 'no hi és' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! empty( $pujat['error'] ) ) {
			throw new RuntimeException( esc_html( $c . ': ' . $pujat['error'] ) );
		}
		$metes = array(
			'_tractat_clau'            => $c,
			'_wp_attachment_image_alt' => $alt,
			'_tractat_focus'           => $focus, // Quin tros de l'amplària es veu en mòbil i en compartir la pàgina.
		);
		$id    = wp_insert_attachment(
			wp_slash(
				array(
					'post_title'     => str_replace( '-', ' ', $nom ),
					'post_mime_type' => 'jpg' === $ext ? 'image/jpeg' : 'image/' . $ext,
					'post_status'    => 'inherit',
					'meta_input'     => array_filter( $metes, 'strlen' ),
				)
			),
			$pujat['file'],
			0,
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( esc_html( $c . ': ' . $id->get_error_message() ) );
		}
	}
	// Fer les mides és el que més demana al servidor. Si es talla dos vegades en la mateixa imatge, es deixa amb les que tinga.
	update_post_meta( $id, '_tractat_intents', $intents + 1 );
	$r['creats'][ $c ] = $id;
	tractat_desa_registre( $r );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$fitxer = (string) get_attached_file( $id );
	if ( $intents < 2 ) {
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $fitxer ) );
	} elseif ( ! wp_get_attachment_metadata( $id ) ) {
		$mida = (array) wp_getimagesize( $fitxer ) + array( 0, 0 );
		wp_update_attachment_metadata( $id, array( 'width' => $mida[0], 'height' => $mida[1], 'file' => _wp_relative_upload_path( $fitxer ), 'sizes' => array() ) );
	}
	delete_post_meta( $id, '_tractat_intents' );
	return $id;
}

/**
 * wp_update_post() conservant la plantilla de la pàgina. WordPress la canvia per «default» si el tema
 * actiu no la coneix, i ací es treballa amb pàgines de dos temes.
 */
function tractat_actualitza( array $camps ): void {
	$plantilla = get_post_meta( $camps['ID'], '_wp_page_template', true );
	wp_update_post( $camps );
	if ( $plantilla ) {
		update_post_meta( $camps['ID'], '_wp_page_template', $plantilla );
	}
}

/** Modifica un contingut existent i en recorda l'estat original. */
function tractat_modifica( int $id, array $camps ): void {
	$r = tractat_registre();
	if ( ! in_array( $id, $r['creats'], true ) ) {
		$abans                 = get_post( $id, ARRAY_A );
		$r['originals'][ $id ] = ( $r['originals'][ $id ] ?? array() ) + array_intersect_key( $abans, $camps );
		tractat_desa_registre( $r );
	}
	tractat_actualitza( wp_slash( array( 'ID' => $id ) + $camps ) );
}

/** Canvia una meta i en recorda el valor anterior. */
function tractat_meta( int $id, string $clau, $valor ): void {
	$r            = tractat_registre();
	$r['metes'][] = array( $id, $clau, metadata_exists( 'post', $id, $clau ) ? get_post_meta( $id, $clau, true ) : null );
	tractat_desa_registre( $r );
	update_post_meta( $id, $clau, wp_slash( $valor ) );
}

/** Icona de la pestanya: en PNG i amb les mides que demana WordPress, perquè no tots els sistemes l'accepten en WebP. */
function tractat_icona(): int {
	require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
	$mides = static fn() => ( new WP_Site_Icon() )->additional_sizes();
	add_filter( 'intermediate_image_sizes_advanced', $mides, 99 );
	add_filter( 'image_editor_output_format', '__return_empty_array', 99 );
	$id = tractat_art( 'icona-tractat', "Emblema de l'Associació Cultural del Tractat d'Almisrà", '', 'png' );
	remove_filter( 'image_editor_output_format', '__return_empty_array', 99 );
	remove_filter( 'intermediate_image_sizes_advanced', $mides, 99 );
	update_post_meta( $id, '_tractat_webp', 'png' ); // La conversió per lots no l'ha de tocar.
	return $id;
}

/** Canvia una opció i en recorda el valor anterior. */
function tractat_opcio( string $clau, $valor ): void {
	$r = tractat_registre();
	if ( ! array_key_exists( $clau, $r['opcions'] ) ) {
		$r['opcions'][ $clau ] = get_option( $clau, null );
		tractat_desa_registre( $r );
	}
	update_option( $clau, $valor );
}

/* ---------- Preparació ---------- */

/** Camins de les pàgines antigues que se substituïxen. */
function tractat_camins_antics(): array {
	return array(
		'el-tractat-dalmisra-camp-de-mirra',
		'que-es-el-tractat-dalmisra',
		'la-nostra-historia',
		'camp-de-mirra',
		'centre-iterpretacio',
		'qui-ho-fem',
		'arxiu/cartelleria',
		'arxiu/les-fotos-del-tractat-dalmisra',
		'arxiu/auques',
		'arxiu/publicacions',
		'arxiu/recull-de-premsa',
		'arxiu/altres',
		'arxiu',
		'contacte/collabora',
		'contacte',
		'inscripcio-socis',
		'mapa-web',
		'avis-legal',
		'politica-de-cookies',
	);
}

/** Una pàgina antiga pel seu camí original, encara que ja s'haja reanomenat. */
function tractat_pagina_antiga( string $cami ): ?WP_Post {
	$r = tractat_registre();
	return get_post( $r['antigues'][ $cami ] ?? 0 ) ?: ( get_page_by_path( $cami ) ?: null );
}

/** Executa tota la preparació. Es pot repetir: no duplica res. */
function tractat_prepara(): array {
	kses_remove_filters(); // El contingut és nostre i pot executar-se sense sessió (WP-CLI).
	wp_defer_term_counting( true );

	$r = tractat_registre();
	if ( ! $r['antigues'] ) {
		foreach ( tractat_camins_antics() as $cami ) {
			$p = get_page_by_path( $cami );
			if ( $p ) {
				$r['antigues'][ $cami ] = $p->ID;
			}
		}
		tractat_desa_registre( $r );
	}

	$n = array();
	try {
		tractat_prepara_dades();
		tractat_prepara_alts();
		$n['elenc']    = tractat_prepara_elenc();
		$n['cartells'] = tractat_prepara_cartells();
		$n['patrons']  = tractat_prepara_patrons();
		$n['pagines']  = tractat_prepara_pagines();
		$n['menus']    = tractat_prepara_menus();
		// Les imatges que farà falta en publicar es deixen fetes ara, perquè el canvi siga cosa d'un moment.
		tractat_icona();
		$n['fons'] = count( tractat_fons_inicials() );
		foreach ( array( 'grup_elenc', 'autor_cartell' ) as $tax ) {
			wp_update_term_count_now( get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'tt_ids' ) ), $tax );
		}
	} finally {
		wp_defer_term_counting( false );
		kses_init();
	}
	return $n;
}

/** Rescata de les pàgines antigues les dades que ara són camps (el compte bancari ja publicat). */
function tractat_prepara_dades(): void {
	$p     = tractat_pagina_antiga( 'contacte/collabora' );
	$desat = (array) get_option( 'tractat_dades', array() );
	// La versió 1.6.0 podia deixar tots els camps en blanc menys el compte: tornen als valors per defecte.
	if ( ! array_filter( array_diff_key( $desat, array( 'iban' => '' ) ) ) ) {
		$desat = array_filter( $desat );
	}
	if ( $p && empty( $desat['iban'] ) && preg_match( '/\bES\d{2}(?:\s?\d{4}){5}\b/', $p->post_content, $m ) ) {
		$desat['iban'] = $m[0];
	}
	if ( $desat ) {
		update_option( 'tractat_dades', $desat );
	} else {
		delete_option( 'tractat_dades' );
	}
}

/** Ompli els textos alternatius buits. No canvia cap dels que ja existixen. */
function tractat_prepara_alts(): void {
	foreach ( require __DIR__ . '/dades-alts.php' as $fitxer => $alt ) {
		$id = tractat_adjunt( $fitxer );
		if ( $id && in_array( trim( tractat_alt( $id ) ), array( '', 'capcalera tractat' ), true ) ) {
			tractat_meta( $id, '_wp_attachment_image_alt', $alt );
		}
	}
}

/** Fitxes de l'elenc a partir de les antigues de /team/. */
function tractat_prepara_elenc(): int {
	$dades = require __DIR__ . '/dades-elenc.php';
	foreach ( $dades['grups'] as $slug => $nom ) {
		if ( ! term_exists( $slug, 'grup_elenc' ) ) {
			wp_insert_term( $nom, 'grup_elenc', array( 'slug' => $slug ) );
		}
	}
	$antigues = array();
	foreach ( get_posts( array( 'post_type' => 'cpt_team', 'numberposts' => -1, 'post_status' => 'publish' ) ) as $p ) {
		$antigues[ $p->post_name ] = $p;
	}
	// Les que no estiguen en la llista (afegides després) van al final, sense grup.
	$ordre = array_keys( $dades['fitxes'] );
	$ordre = array_merge( $ordre, array_diff( array_map( 'strval', array_keys( $antigues ) ), array_map( 'strval', $ordre ) ) );
	$n     = 0;
	foreach ( $ordre as $i => $slug ) {
		$p = $antigues[ $slug ] ?? null;
		if ( ! $p ) {
			continue;
		}
		[ $grup, $tipus, $anys ] = $dades['fitxes'][ $slug ] ?? array( '', 'individual', '' );
		$nom        = trim( tractat_nfc( $p->post_title ) );
		$opcions    = get_post_meta( $p->ID, 'trx_addons_options', true );
		$personatge = trim( tractat_nfc( (string) ( is_array( $opcions ) ? ( $opcions['subtitle'] ?? '' ) : '' ) ) );
		$text       = preg_replace( array_keys( $dades['neteja'] ), array_values( $dades['neteja'] ), tractat_nfc( $p->post_content ) );
		$blocs      = tb_de_text( wp_kses( $text, array( 'strong' => array(), 'em' => array(), 'a' => array( 'href' => array() ) ) ) );
		if ( mb_strlen( wp_strip_all_tags( $text ) ) > 350 ) {
			// La primera línia pot parlar de la persona («X interpreta el paper de…»); la resta, del personatge.
			$cap   = tb_h( 'El personatge històric' );
			$parts = preg_split( '/(?<=<!-- \/wp:paragraph -->)\s*/', $blocs, 2 );
			$blocs = str_contains( $parts[0], $nom ) && isset( $parts[1] ) ? $parts[0] . "\n\n" . $cap . $parts[1] : $cap . $blocs;
		}
		$retrat = (int) get_post_meta( $p->ID, '_thumbnail_id', true );
		$id     = tractat_crea(
			'actor:' . $slug,
			array(
				'post_type'    => 'actor',
				'post_title'   => $nom,
				'post_name'    => sanitize_title( $nom ),
				'post_status'  => 'publish',
				'post_content' => trim( $blocs ),
				'menu_order'   => ( $i + 1 ) * 10,
			),
			array(
				'personatge'          => $personatge,
				'anys_participacio'   => $anys,
				'estat'               => 'actiu',
				'tipus'               => $tipus,
				'_thumbnail_id'       => $retrat,
				'_tractat_slug_antic' => (string) $slug,
			)
		);
		if ( $grup ) {
			wp_set_object_terms( $id, $grup, 'grup_elenc' );
		}
		if ( $retrat && '' === trim( tractat_alt( $retrat ) ) ) {
			tractat_meta( $retrat, '_wp_attachment_image_alt', 'collectiu' === $tipus ? $nom . ", en la representació del Tractat d'Almisrà" : 'Retrat de ' . $nom . ( $personatge ? ', ' . $personatge . " en el Tractat d'Almisrà" : '' ) );
		}
		++$n;
	}
	return $n;
}

/** Cartells. */
function tractat_prepara_cartells(): int {
	$n = 0;
	foreach ( require __DIR__ . '/dades-cartells.php' as $titol => [ $any, $fitxer, $autors, $nota ] ) {
		$titol  = (string) $titol;
		$imatge = tractat_adjunt( $fitxer );
		if ( ! $imatge ) {
			continue;
		}
		$cos = $nota ? tb( 'quote', array(), '<blockquote class="wp-block-quote">' . trim( tb_p( esc_html( str_replace( "'", '’', $nota ) ) ) ) . '<cite>Sergi Gómez i Soler, 2016</cite></blockquote>' ) : '';
		$id  = tractat_crea(
			'cartell:' . $titol,
			array(
				'post_type'    => 'cartell',
				'post_title'   => str_replace( '-2', ' (II)', $titol ),
				'post_name'    => $titol,
				'post_status'  => 'publish',
				'post_date'    => $any . ( '1976' === $titol || '1976-2' === $titol ? '-11-07' : '-08-25' ) . ' 21:' . ( str_contains( $titol, '-2' ) ? '31' : '30' ) . ':00',
				'post_content' => trim( $cos ),
			),
			array(
				'any_edicio'    => $any,
				'_thumbnail_id' => $imatge,
			)
		);
		wp_set_object_terms( $id, $autors, 'autor_cartell' );
		if ( '' === trim( tractat_alt( $imatge ) ) ) {
			tractat_meta( $imatge, '_wp_attachment_image_alt', "Cartell del Tractat d'Almisrà $any, obra de " . implode( ' i ', $autors ) );
		}
		++$n;
	}
	foreach ( array( "Ministeri d'Informació i Turisme", "Arxiu Diputació d'Alacant" ) as $entitat ) {
		$t = get_term_by( 'name', $entitat, 'autor_cartell' );
		if ( $t ) {
			update_term_meta( $t->term_id, 'entitat', '1' );
		}
	}
	return $n;
}

/** Textos compartits per les plantilles de l'elenc i de la cartelleria. */
function tractat_prepara_patrons(): int {
	$n = 0;
	foreach (
		array(
			'intro-qui-ho-fem'    => array( 'Qui ho fem: presentació', tractat_patro_intro_elenc() ),
			'comissio-consultiva' => array( 'Qui ho fem: Comissió Consultiva', tractat_patro_comissio() ),
			'assaig-cartelleria'  => array( 'Cartelleria: assaig de Sergi Gómez', tractat_patro_assaig() ),
			'pagina-404'          => array( 'Pàgina no trobada (404)', tractat_patro_404() ),
			'cerca-buida'         => array( 'Cerca sense resultats', tractat_patro_cerca_buida() ),
			'missatge-enviat'     => array( 'Formulari enviat', tractat_patro_enviat() ),
			'peu-marca'           => array( 'Peu: emblema i contacte', tractat_patro_peu_marca() ),
			'peu-entitats'        => array( 'Peu: entitats col·laboradores', tractat_patro_peu_entitats() ),
		) as $slug => [ $titol, $contingut ]
	) {
		if ( $contingut ) {
			tractat_crea( 'patro:' . $slug, array( 'post_type' => 'wp_block', 'post_title' => $titol, 'post_name' => $slug, 'post_status' => 'publish', 'post_content' => trim( $contingut ) ) );
			++$n;
		}
	}
	return $n;
}

/** Pàgines noves, en esborrany i amb un slug temporal «-nou». */
function tractat_prepara_pagines(): int {
	$n = 0;
	foreach ( tractat_pagines_noves() as $cami => [ $titol, $plantilla, $desc, $fn ] ) {
		// Capçalera il·lustrada: es canvia en El Tractat → Textos i imatges.
		$cap  = match ( $cami ) {
			'que-es-el-tractat-dalmisra' => tractat_art( 'cap-que-es', "Jaume I i l'infant Alfons, a cavall i cara a cara, amb els seus cavallers darrere i un castell dalt del puig", '15%' ),
			'la-nostra-historia'         => tractat_art( 'cap-historia', "Jaume I i l'infant Alfons aparten el teló abans de la funció; al fons, la plaça del poble plena de gent asseguda", '14%' ),
			'camp-de-mirra'              => tractat_art( 'cap-camp-de-mirra', "Vista del Camp de Mirra a l'hora baixa, amb la serra darrere, oronetes i bancals de pedra seca", '96%' ),
			'centre-dinterpretacio'      => tractat_art( 'cap-museu', "Jaume I convida a passar des de la porta il·luminada del Centre d'Interpretació, de nit", '84%' ),
			'arxiu'                      => tractat_art( 'cap-arxiu', "L'infant Alfons llig un llibre gegant, gitat en terra d'una biblioteca medieval; un gat dorm damunt d'un cofre de pergamins", '16%' ),
			'arxiu/les-fotos-del-tractat-dalmisra' => tractat_art( 'cap-fotos', "En una sala del castell, un pintor alça el dit perquè ningú es menege: Jaume I posa ben plantat al mig del grup i l'infant Alfons esternuda", '67%' ),
			'arxiu/auques'               => tractat_art( 'cap-auques', "Una dona menuda, dalt d'un barril, conta una història a crits i assenyala els dibuixos d'una tela davant de quatre xiquets i una gallina", '48%' ),
			'arxiu/publicacions'         => tractat_art( 'cap-publicacions', 'Sis monjos fan llibres en cadena, i un gat negre els deixa les pàgines plenes de xafades de tinta', '53%' ),
			'arxiu/altres'               => tractat_art( 'cap-altres', "Algú ha caigut de cap dins d'un cofre i ixen volant pergamins, una espasa de fusta i una barba postissa; una xiqueta riu amb un casc que li tapa els ulls", '23%' ),
			'contacte/collabora'         => tractat_art( 'cap-collabora', 'Veïns i veïnes estiren cordes per a alçar una torre de decorat en la plaça del poble', '58%' ),
			'inscripcio-socis'           => tractat_art( 'cap-socis', "Una cua de gent de tota edat ompli el carrer del poble; la primera, una dona major, firma en un llibre gegant davant d'un escrivà", '98%' ),
			'mapa-web'                   => tractat_art( 'cap-mapa-web', "Bertomeu mira un mapa en un encreuament de camins i Petra, descalça d'un peu, assenyala el castell que tenen darrere; l'ase es menja un altre mapa", '84%' ),
			// La portada no té capçalera d'este tipus: la seua imatge destacada és la que ix en compartir la web.
			'inici'                      => tractat_art( 'compartir-tractat', "Nit de representació en la plaça: davant del públic, Jaume I i l'infant Alfons estan a punt de donar-se la mà dalt de l'escenari", '', 'jpg' ),
			'arxiu/recull-de-premsa'     => tractat_art( 'cap-premsa', "Un pregoner amb un bigot enorme crida les notícies dalt d'una font mentre el veïnat ix a les finestres", '44%' ),
			'contacte'                   => tractat_art( 'cap-contacte', 'Jaume I allarga una carta segellada a un missatger a cavall, en el pati del castell', '34%' ),
			default                      => '',
		};
		$r    = tractat_registre();
		$pare = str_contains( $cami, '/' ) ? ( $r['creats'][ 'pagina:' . dirname( $cami ) ] ?? 0 ) : 0;
		if ( ! isset( $r['creats'][ 'pagina:' . $cami ] ) && 'politica-de-privadesa' === $cami && get_page_by_path( $cami ) ) {
			continue; // Si l'Associació ja en té una, es respecta.
		}
		tractat_crea(
			'pagina:' . $cami,
			array(
				'post_type'    => 'page',
				'post_title'   => $titol,
				'post_name'    => basename( $cami ) . '-nou',
				'post_parent'  => $pare,
				'post_status'  => 'draft',
				'post_content' => trim( $fn() ),
				'menu_order'   => ( $n + 1 ) * 10,
			),
			array(
				'_wp_page_template'     => $plantilla,
				'_yoast_wpseo_metadesc' => $desc,
				'_tractat_cami'         => $cami,
				'_thumbnail_id'         => $cap,
			)
		);
		++$n;
	}
	return $n;
}

/** Enllaç d'un menú. */
function tractat_enllac_menu( string $text, string $cami, string $dins = '' ): string {
	$r     = tractat_registre();
	$id    = $r['creats'][ 'pagina:' . $cami ] ?? 0;
	$attrs = array(
		'label' => $text,
		'url'   => tractat_url( 'inici' === $cami ? '' : $cami ),
	) + ( $id && 'inici' !== $cami ? array( 'type' => 'page', 'id' => $id, 'kind' => 'post-type' ) : array( 'kind' => 'custom' ) );
	return $dins
		? get_comment_delimited_block_content( 'navigation-submenu', $attrs, "\n" . trim( $dins ) . "\n" ) . "\n"
		: get_comment_delimited_block_content( 'navigation-link', $attrs, '' ) . "\n";
}

/** Menús de navegació. */
function tractat_prepara_menus(): int {
	$principal = tractat_enllac_menu( 'Inici', 'inici' )
		. tractat_enllac_menu( 'El Tractat', 'que-es-el-tractat-dalmisra', tractat_enllac_menu( 'Què és?', 'que-es-el-tractat-dalmisra' ) . tractat_enllac_menu( 'La nostra història', 'la-nostra-historia' ) . tractat_enllac_menu( 'Qui ho fem', 'qui-ho-fem' ) )
		. tractat_enllac_menu( 'Notícies', 'noticies' )
		. tractat_enllac_menu( 'Museu', 'centre-dinterpretacio' )
		. tractat_enllac_menu( 'Arxiu', 'arxiu', tractat_enllac_menu( 'Cartelleria', 'arxiu/cartelleria' ) . tractat_enllac_menu( 'Fotos', 'arxiu/les-fotos-del-tractat-dalmisra' ) . tractat_enllac_menu( 'Auques', 'arxiu/auques' ) . tractat_enllac_menu( 'Publicacions', 'arxiu/publicacions' ) . tractat_enllac_menu( 'Recull de premsa', 'arxiu/recull-de-premsa' ) . tractat_enllac_menu( 'Altres', 'arxiu/altres' ) )
		. tractat_enllac_menu( 'El Camp de Mirra', 'camp-de-mirra' )
		. tractat_enllac_menu( 'Contacte', 'contacte', tractat_enllac_menu( 'Escriu-nos', 'contacte' ) . tractat_enllac_menu( 'Fes-te soci/a', 'inscripcio-socis' ) . tractat_enllac_menu( 'Col·labora', 'contacte/collabora' ) );
	$peu       = tractat_enllac_menu( 'Què és el Tractat', 'que-es-el-tractat-dalmisra' ) . tractat_enllac_menu( 'Qui ho fem', 'qui-ho-fem' ) . tractat_enllac_menu( 'Notícies', 'noticies' ) . tractat_enllac_menu( 'Cartelleria', 'arxiu/cartelleria' ) . tractat_enllac_menu( 'Fes-te soci/a', 'inscripcio-socis' ) . tractat_enllac_menu( 'Contacte', 'contacte' );
	$legal     = tractat_enllac_menu( 'Avís legal', 'avis-legal' ) . tractat_enllac_menu( 'Política de privadesa', 'politica-de-privadesa' ) . tractat_enllac_menu( 'Política de cookies', 'politica-de-cookies' ) . tractat_enllac_menu( 'Mapa web', 'mapa-web' );
	foreach ( array( 'menu-principal' => array( 'Menú principal', $principal ), 'menu-peu' => array( 'Menú del peu', $peu ), 'menu-legal' => array( 'Menú legal', $legal ) ) as $slug => [ $titol, $cos ] ) {
		tractat_crea( 'menu:' . $slug, array( 'post_type' => 'wp_navigation', 'post_title' => $titol, 'post_name' => $slug, 'post_status' => 'publish', 'post_content' => trim( $cos ) ) );
	}
	return 3;
}

/* ---------- Posada en marxa ---------- */

/** Motius que impedixen publicar. */
function tractat_obstacles(): array {
	$o = array();
	$r = tractat_registre();
	if ( ! isset( $r['creats']['pagina:inici'] ) ) {
		$o[] = __( 'Encara no s\'ha fet la preparació.', 'tractat-core' );
	}
	if ( ! wp_get_theme( TRACTAT_TEMA )->exists() ) {
		$o[] = __( 'El tema «Tractat d\'Almisrà» no està instal·lat.', 'tractat-core' );
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		$o[] = __( 'Els enllaços permanents estan desactivats.', 'tractat-core' );
	}
	return $o;
}

/** Capçaleres que no són de cap pàgina: notícies, fitxes, cerca i error. */
function tractat_fons_inicials(): array {
	return array(
		'cartell'  => tractat_art( 'cap-cartelleria', "Jaume I, amb un muntó de cartells enrotllats al muscle, mentre l'infant Alfons, dalt d'una escala, n'apega un a la paret i en porta un altre apegat a l'esquena", '4%' ),
		'noticies' => tractat_art( 'cap-noticies', 'Un pregoner a cavall llig un pergamí a crits pel carrer; darrere, un genet amb la senyera i un gos que udola', '80%' ),
		'actor'    => tractat_art( 'cap-elenc', "Abans de la funció: una sastressa ajusta la capa de Jaume I i l'infant Alfons es prova un casc davant de l'espill", '88%' ),
		'cerca'    => tractat_art( 'cap-almisra', "El castell d'Almisrà quan cau la nit, amb les tendes de la Corona d'Aragó i de Castella al voltant d'una foguera" ),
		'error'    => tractat_art( 'comic-4-jaume-i', 'Primer pla de Jaume I, amb corona i barba, que parla enfadat' ),
	);
}

/** Publica la web nova. */
function tractat_publica(): void {
	if ( tractat_en_marxa() ) {
		return;
	}
	$o = tractat_obstacles();
	if ( $o ) {
		throw new RuntimeException( esc_html( implode( ' ', $o ) ) );
	}
	kses_remove_filters();
	// Si falta alguna imatge, es fa abans de tocar res de la web pública.
	$logo  = tractat_logo();
	$icona = tractat_icona();
	$fons  = tractat_fons_inicials();
	$r     = tractat_registre();

	// Les pàgines antigues deixen lliure la seua adreça. Les filles primer.
	$antigues = $r['antigues'];
	uksort( $antigues, static fn( $a, $b ) => substr_count( $b, '/' ) <=> substr_count( $a, '/' ) );
	foreach ( $antigues as $cami => $id ) {
		if ( get_post( $id ) ) {
			tractat_modifica( $id, array( 'post_status' => 'draft', 'post_name' => basename( $cami ) . '-antiga' ) );
		}
	}
	foreach ( array_keys( tractat_pagines_noves() ) as $cami ) {
		$id = $r['creats'][ 'pagina:' . $cami ] ?? 0;
		if ( $id && in_array( get_post_status( $id ), array( 'draft', 'pending', 'private', 'publish' ), true ) ) {
			$camps = array( 'ID' => $id, 'post_status' => 'publish', 'post_name' => basename( $cami ) );
			// En un esborrany, WordPress no fixa la data fins que es publica.
			tractat_actualitza( $camps + array( 'post_date' => current_time( 'mysql' ), 'post_date_gmt' => current_time( 'mysql', true ), 'edit_date' => true ) );
		}
	}

	tractat_corregix_noticies();
	tractat_unifica_etiquetes();

	tractat_opcio( 'show_on_front', 'page' );
	tractat_opcio( 'page_on_front', $r['creats']['pagina:inici'] );
	$noticies = get_page_by_path( 'noticies' );
	if ( $noticies ) {
		tractat_opcio( 'page_for_posts', $noticies->ID );
	}
	if ( isset( $r['creats']['pagina:politica-de-privadesa'] ) ) {
		tractat_opcio( 'wp_page_for_privacy_policy', $r['creats']['pagina:politica-de-privadesa'] );
	}
	// La web no té comentaris: les notícies noves tampoc no els han d'admetre (és per on entra el correu brossa).
	tractat_opcio( 'default_comment_status', 'closed' );
	tractat_opcio( 'default_ping_status', 'closed' );
	tractat_opcio( 'site_logo', $logo );
	tractat_opcio( 'site_icon', $icona );
	// Capçaleres que no són de cap pàgina. Si ja s'havien triat imatges, es respecten.
	tractat_opcio( 'tractat_fons', (array) get_option( 'tractat_fons', array() ) + $fons );
	tractat_opcio( 'tractat_tema_antic', TRACTAT_TEMA === get_stylesheet() ? (string) get_option( 'tractat_tema_previ', TRACTAT_TEMA ) : get_stylesheet() );
	if ( TRACTAT_TEMA !== get_stylesheet() ) {
		switch_theme( TRACTAT_TEMA );
	}
	update_option( 'tractat_estat', 'publicat' );
	kses_init();
	wp_cache_flush();
	delete_option( 'rewrite_rules' );
}

/** Errades de tecleig de les notícies antigues. Només les que no admeten dubte: l'estil de cada autor no es toca. */
function tractat_errades(): array {
	return array(
		'Iterpretació'  => 'Interpretació',
		'Almsirà'       => 'Almisrà',
		'indentitària'  => 'identitària',
		'presdient'     => 'president',
		'ressolució'    => 'resolució',
		'condicioanara' => 'condicionara',
		'hagúes'        => 'hagués',
		'diferentes'    => 'diferents',
		'quarant anys'  => 'quaranta anys',
		'conduit'       => 'conduït',
		'còrrer'        => 'córrer',
		'honejar'       => 'onejar',
		'amb una pròleg' => 'amb un pròleg',
		// Noms confirmats per l'Associació.
		'Salvador Domènech' => 'Salvador Doménech',
		'Aarón Hernández' => 'Arón Hernández',
		'Ruth Martínez Ferrandis' => 'Ruth Martínez Ferrándiz',
		'Agustí Tortosa' => 'Agustín Tortosa',
		'Artur Molina' => 'Arturo Molina',
	);
}

/** Errades detectades en notícies publicades i context per a les entrades que només tenen un vídeo. */
function tractat_corregix_noticies(): void {
	$post = static fn( string $slug ) => get_page_by_path( $slug, OBJECT, 'post' );

	$p = $post( 'el-camp-de-mirra-commemora-els-50-anys-de-la-recreacio-historia-del-tractat' );
	if ( $p ) {
		// WordPress redirigix tot sol des de l'adreça antiga (_wp_old_slug).
		tractat_modifica( $p->ID, array( 'post_title' => str_replace( 'recreació història', 'recreació històrica', tractat_nfc( $p->post_title ) ), 'post_name' => str_replace( 'recreacio-historia-del', 'recreacio-historica-del', $p->post_name ) ) );
	}

	$afig = require __DIR__ . '/dades-noticies.php';
	foreach ( $afig as $slug => $html ) {
		$p = $post( $slug );
		if ( $p && ! str_contains( $p->post_content, $html ) ) {
			tractat_modifica( $p->ID, array( 'post_content' => rtrim( $p->post_content ) . "\n\n" . $html ) );
		}
	}

	// Dos notícies antigues tenen la primera frase marcada com a títol: és una entradeta.
	foreach ( array( 'el-tractat-dalmisra-al-llibre-calendari-de-festes-de-la-comunitat-valenciana', 'el-tractat-dalmisra-arriba-al-mon-digital' ) as $slug ) {
		$p = $post( $slug );
		if ( $p ) {
			tractat_modifica( $p->ID, array( 'post_content' => preg_replace( '#^(\s*)<h3>(.+?)</h3>#su', '$1<p class="is-style-entrada">$2</p>', $p->post_content, 1 ) ) );
		}
	}

	foreach ( get_posts( array( 'numberposts' => -1, 'post_status' => 'publish' ) ) as $p ) {
		// L'etiqueta <center> ja no existix en HTML: els vídeos ja ixen centrats.
		$net = strtr( $p->post_content, tractat_errades() + array( '<center>' => '', '</center>' => '' ) );
		if ( $net !== $p->post_content ) {
			tractat_modifica( $p->ID, array( 'post_content' => $net ) );
		}
	}
}

/** Tres etiquetes per a dir el mateix passen a ser-ne una: «Tractat d'Almisrà». */
function tractat_unifica_etiquetes(): void {
	$bona = get_term_by( 'slug', 'tractat-dalmisra', 'post_tag' );
	if ( ! $bona ) {
		return;
	}
	$r = tractat_registre();
	foreach ( array( 'tractat', 'el-tractat' ) as $slug ) {
		$t = get_term_by( 'slug', $slug, 'post_tag' );
		foreach ( $t ? (array) get_objects_in_term( $t->term_id, 'post_tag' ) : array() as $id ) {
			$abans         = wp_get_object_terms( $id, 'post_tag', array( 'fields' => 'ids' ) );
			$r['termes'][] = array( (int) $id, 'post_tag', $abans );
			wp_set_object_terms( (int) $id, array_values( array_unique( array_merge( array_diff( $abans, array( $t->term_id ) ), array( $bona->term_id ) ) ) ), 'post_tag' );
		}
	}
	tractat_desa_registre( $r );
}

/** Torna a l'estat anterior a la posada en marxa. Els continguts nous es queden en esborrany. */
function tractat_desfes(): void {
	kses_remove_filters();
	$r = tractat_registre();
	update_option( 'tractat_estat', 'preparacio' );

	foreach ( $r['creats'] as $clau => $id ) {
		if ( str_starts_with( $clau, 'pagina:' ) && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			tractat_actualitza( array( 'ID' => $id, 'post_status' => 'draft', 'post_name' => basename( substr( $clau, 7 ) ) . '-nou' ) );
		}
	}
	foreach ( $r['originals'] as $id => $camps ) {
		if ( get_post( $id ) ) {
			tractat_actualitza( wp_slash( array( 'ID' => $id ) + $camps ) );
		}
	}
	foreach ( array_reverse( $r['termes'] ) as [ $id, $tax, $ids ] ) {
		wp_set_object_terms( $id, array_map( 'intval', $ids ), $tax );
	}
	$tema = get_option( 'tractat_tema_antic' );
	foreach ( $r['opcions'] as $k => $v ) {
		null === $v ? delete_option( $k ) : update_option( $k, $v );
	}
	if ( $r['plugins'] ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		activate_plugins( $r['plugins'] );
	}
	if ( $tema && wp_get_theme( $tema )->exists() && get_stylesheet() !== $tema ) {
		switch_theme( $tema );
	}
	$r['originals'] = array();
	$r['termes']    = array();
	$r['opcions']   = array();
	$r['plugins']   = array();
	tractat_desa_registre( $r );
	kses_init();
	wp_cache_flush();
	delete_option( 'rewrite_rules' );
}

/* ---------- Neteja (només informa) ---------- */

/** Plugins de la web antiga que ja no fan falta: començament del fitxer => motiu. */
function tractat_motius_plugins(): array {
	return array(
		'js_composer'         => 'WPBakery: només el feien servir les pàgines antigues.',
		'trx_addons'          => 'Complement de la plantilla Kings & Queens.',
		'revslider'           => 'Slider Revolution: la portada nova no té slider.',
		'essential-grid'      => 'Essential Grid: les graelles noves són galeries natives.',
		'wp-realtime-sitemap' => 'El mapa web ja el fa el bloc «Mapa web».',
		'woocommerce'         => 'Restes de la demo: la web no té botiga.',
		'contact-form-7'      => 'Els formularis nous no el necessiten. El de socis enviava DNI i IBAN per correu.',
		'wp-smushit'          => 'Smush: les imatges ja es convertixen a WebP des d\'esta pantalla.',
		'webp-converter-for-media' => 'Converter for Media: la web nova ja fa les còpies en WebP. Desactiva\'l quan hages acabat el pas 2.',
	);
}

/** Els que estan actius: fitxer => motiu. */
function tractat_plugins_antics(): array {
	$t = array();
	foreach ( (array) get_option( 'active_plugins', array() ) as $f ) {
		foreach ( tractat_motius_plugins() as $clau => $motiu ) {
			if ( str_starts_with( $f, $clau ) ) {
				$t[ $f ] = $motiu;
			}
		}
	}
	return $t;
}

/** Contingut que ja no fa falta: [títol, [ID => nom]]. */
function tractat_es_pot_esborrar(): array {
	$r    = tractat_registre();
	$llig = static function ( array $args ): array {
		$t = array();
		foreach ( get_posts( $args + array( 'numberposts' => -1, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'inherit' ) ) ) as $p ) {
			$t[ $p->ID ] = $p->post_title ?: '(' . $p->post_name . ')';
		}
		return $t;
	};
	$demo = array();
	foreach ( array( 'img-1', 'img-2', 'img-6', 'img-7', 'img-8', 'img-9', 'img-10', 'bw-1', 'bg_992' ) as $nom ) {
		$id = tractat_adjunt( $nom . '.jpg' ) ?: tractat_adjunt( $nom . '.png' );
		if ( $id ) {
			$demo[ $id ] = basename( (string) get_attached_file( $id ) );
		}
	}
	$esborranys = array();
	foreach ( array( 'my-account', 'event', 'our-team', 'home-ecommerce', 'home-3', 'home-2', 'our-story' ) as $slug ) {
		foreach ( get_posts( array( 'name' => $slug, 'post_type' => 'page', 'post_status' => 'draft', 'numberposts' => 1 ) ) as $p ) {
			$esborranys[ $p->ID ] = $p->post_title;
		}
	}
	return array_filter(
		array(
			__( 'Pàgines antigues de WPBakery (ara en esborrany, amb «-antiga» en l\'adreça)', 'tractat-core' ) => tractat_en_marxa() && $r['antigues'] ? $llig( array( 'post_type' => 'page', 'post__in' => array_values( $r['antigues'] ) ) ) : array(),
			__( 'Pàgines de mostra de la plantilla', 'tractat-core' ) => $esborranys,
			__( 'Fitxes antigues de l\'elenc (cpt_team)', 'tractat-core' ) => tractat_en_marxa() ? $llig( array( 'post_type' => 'cpt_team' ) ) : array(),
			__( 'Dissenys de la plantilla (cpt_layouts i vc_grid_item)', 'tractat-core' ) => tractat_en_marxa() ? $llig( array( 'post_type' => array( 'cpt_layouts', 'vc_grid_item' ) ) ) : array(),
			__( 'Formularis de Contact Form 7', 'tractat-core' ) => tractat_en_marxa() ? $llig( array( 'post_type' => 'wpcf7_contact_form' ) ) : array(),
			__( 'Imatges de mostra de la plantilla', 'tractat-core' ) => $demo,
			__( 'Notícia buida', 'tractat-core' ) => $llig( array( 'post_type' => 'post', 'post_status' => 'draft', 'title' => "Commemoració del 780 aniversari del Tractat d'Almisrà" ) ),
		)
	);
}

/** Punts que ha de confirmar l'Associació abans de publicar. */
function tractat_per_confirmar(): array {
	$t = array();
	foreach ( array( 'nif', 'domicili' ) as $k ) {
		if ( '' === tractat_dada( $k ) ) {
			/* translators: %s: nom del camp */
			$t[] = sprintf( __( 'Falta «%s»: la llei obliga a publicar-lo en l\'avís legal.', 'tractat-core' ), tractat_camps_dades()[ $k ][0] );
		}
	}
	if ( '' === tractat_dada( 'proxima_data' ) ) {
		$t[] = __( 'Sense data de la pròxima representació: Google rebrà només la cita anual del 25 d\'agost.', 'tractat-core' );
	}
	$t[] = __( 'Confirma les quotes, el compte bancari i l\'horari del Centre d\'Interpretació.', 'tractat-core' );
	$t[] = __( 'Revisa l\'avís legal i les polítiques de privadesa i de cookies: són esborranys.', 'tractat-core' );
	$t[] = __( 'Marca «No mostrar en Google» en les fitxes de menors d\'edat i comprova que teniu l\'autorització de la família.', 'tractat-core' );
	foreach ( (array) get_option( 'active_plugins', array() ) as $f ) {
		if ( preg_match( '#^(google-site-kit|google-analytics|ga-google|googleanalytics|duracelltomi|pixel)#', $f ) ) {
			$t[] = __( 'Hi ha un plugin d\'analítica actiu: cal un avís de consentiment i afegir-lo a la política de cookies.', 'tractat-core' );
			break;
		}
	}
	return $t;
}

require_once __DIR__ . '/pantalla.php';
