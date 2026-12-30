<?php
/**
 * Contingut inicial de les pàgines noves, en blocs natius.
 *
 * Només s'usa una vegada, en crear-les. Des d'aleshores el text viu en l'editor i ací no cal tocar res.
 * Els textos ixen de les pàgines antigues de la web i de les notícies publicades.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pàgines noves: camí => [títol, plantilla, metadescripció, funció que en torna el contingut].
 * L'ordre importa: les pàgines pare van abans que les filles.
 */
function tractat_pagines_noves(): array {
	return array(
		'inici'                                  => array( "El Tractat d'Almisrà", '', "Teatre històric al Camp de Mirra des de 1976: cada 25 d'agost es representa el pacte de 1244 entre Jaume I i l'infant Alfons de Castella.", 'tractat_pagina_inici' ),
		'que-es-el-tractat-dalmisra'             => array( "Què és el Tractat d'Almisrà?", '', "El pacte que Jaume I i l'infant Alfons de Castella van signar el 26 de març de 1244 i que va fixar la primera frontera estable del sud valencià.", 'tractat_pagina_que_es' ),
		'la-nostra-historia'                     => array( 'La nostra història', '', "Cinquanta anys de teatre popular al Camp de Mirra: de la primera representació, el 7 de novembre de 1976, a l'aniversari de 2026.", 'tractat_pagina_historia' ),
		'camp-de-mirra'                          => array( 'El Camp de Mirra', '', "El poble on se signà i es representa el Tractat d'Almisrà: patrimoni, el Puig d'Almisrà, les festes d'agost i la Festa dels Folls.", 'tractat_pagina_camp' ),
		'centre-dinterpretacio'                  => array( "Centre d'Interpretació", '', "Museu històric i etnogràfic del Tractat d'Almisrà, al carrer del Raval, 11, del Camp de Mirra. Horari, col·leccions i com arribar-hi.", 'tractat_pagina_museu' ),
		'arxiu'                                  => array( 'Arxiu', 'page-ample', "Cartells, fotografies, auques, publicacions i retalls de premsa del Tractat d'Almisrà, arreplegats des de 1976.", 'tractat_pagina_arxiu' ),
		'arxiu/les-fotos-del-tractat-dalmisra'   => array( "Fotos del Tractat d'Almisrà", 'page-ample', "Fotografies de la representació del Tractat d'Almisrà al Camp de Mirra: escenes, personatges i l'elenc complet.", 'tractat_pagina_fotos' ),
		'arxiu/auques'                           => array( 'Auques', 'page-ample', "L'auca del Tractat d'Almisrà, de 1995, que conta en vinyetes el pacte entre Jaume I i l'infant Alfons: la coberta i qui la va fer.", 'tractat_pagina_auques' ),
		'arxiu/publicacions'                     => array( 'Publicacions', 'page-ample', "Llibres i publicacions sobre el Tractat d'Almisrà i la representació del Camp de Mirra.", 'tractat_pagina_publicacions' ),
		'arxiu/recull-de-premsa'                 => array( 'Recull de premsa', 'page-ample', "Articles i entrevistes sobre el Tractat d'Almisrà en Información, El Grat, Les Muntanyes i altres publicacions.", 'tractat_pagina_premsa' ),
		'arxiu/altres'                           => array( 'Altres materials', 'page-ample', "Facsímils del Tractat d'Almisrà en llatí, valencià i castellà, gravats, motius decoratius i l'edifici de l'Associació.", 'tractat_pagina_altres' ),
		'contacte'                               => array( 'Contacte', 'page-ample', "Escriu a l'Associació Cultural del Tractat d'Almisrà, telefona'ns o vine al Camp de Mirra.", 'tractat_pagina_contacte' ),
		'contacte/collabora'                     => array( "Col·labora amb el Tractat d'Almisrà", '', "Fes-te amic o amiga del Tractat d'Almisrà amb una aportació anual i ajuda a fer possible la representació del Camp de Mirra.", 'tractat_pagina_collabora' ),
		'inscripcio-socis'                       => array( 'Fes-te soci o sòcia', '', "Sol·licita l'alta com a soci o sòcia de l'Associació Cultural del Tractat d'Almisrà. Només et demanem nom, correu i telèfon.", 'tractat_pagina_socis' ),
		'mapa-web'                               => array( 'Mapa web', '', "Totes les pàgines, notícies, fitxes i cartells de la web del Tractat d'Almisrà.", 'tractat_pagina_mapa' ),
		'avis-legal'                             => array( 'Avís legal', '', "Titularitat, condicions d'ús i propietat intel·lectual de la web del Tractat d'Almisrà.", 'tractat_pagina_avis' ),
		'politica-de-privadesa'                  => array( 'Política de privadesa', '', "Quines dades personals tracta l'Associació Cultural del Tractat d'Almisrà, per a què i com pots exercir els teus drets.", 'tractat_pagina_privadesa' ),
		'politica-de-cookies'                    => array( 'Política de cookies', '', "Quines galetes usa la web del Tractat d'Almisrà i com pots controlar-les.", 'tractat_pagina_cookies' ),
	);
}

/** Text d'un bloc [vc_column_text] d'una pàgina antiga, buscada pel slug original. */
function tractat_text_antic( string $cami, string $marca ): string {
	$p = tractat_pagina_antiga( $cami );
	if ( $p && preg_match_all( '#\[vc_column_text[^\]]*\](.*?)\[/vc_column_text\]#s', $p->post_content, $m ) ) {
		foreach ( $m[1] as $t ) {
			if ( str_contains( $t, $marca ) ) {
				return trim( $t );
			}
		}
	}
	return '';
}

/** Les sis vinyetes de la portada: fitxer, descripció, classe i text. */
function tractat_vinyetes(): array {
	return array(
		array( 'comic-1-xativa', 'El castell de Xàtiva dalt de la serra, la vila emmurallada al peu i, davant, les tendes i les fogueres del setge', '', 'Hivern de 1244. El castell i la vila de Xàtiva estan assetjats.' ),
		array( 'comic-2-castella', "Soldats de Castella, d'esquena, amb llances i banderes, caminen cap a una vila emmurallada", '', "Forces castellanes s'apoderen de Moixent i Énguera, de la jurisdicció de Xàtiva." ),
		array( 'comic-3-almisra', "El castell d'Almisrà quan cau la nit i, al peu, gent dels dos bàndols al voltant d'una foguera, entre la tenda de la Corona d'Aragó i la de Castella", '', "Els dos mandataris acorden una entrevista al castell fronterer d'Almisrà." ),
		array( 'comic-4-la-ira', "Jaume I, furiós, pega un colp de puny en la taula davant de dos emissaris de Castella; el vi salta de la copa", 'vinyeta--globus', '«E que ho sàpiga tothom:<br>qui en Xàtiva volrà entrar<br>sobre nós e nostres hòmens<br>ben cert que haurà de passar!»' ),
		array( 'comic-5-violant', "La reina Violant agafa les mans del rei davant d'un finestral; al fons, el campament i un castell", '', 'La reina Violant intervé per la concòrdia.' ),
		array( 'comic-6-tractat', "Primer pla de l'encaixada; una altra mà porta el document enrotllat", '', "26 de març de 1244, vespra del Diumenge de Rams: se signa el Tractat d'Almisrà." ),
	);
}

/** Fitxer i descripció d'una vinyeta, per a tractat_art(). */
function tractat_vinyeta( int $n ): array {
	return array_slice( tractat_vinyetes()[ $n ], 0, 2 );
}

/** Text de la pàgina no trobada. */
function tractat_patro_404(): string {
	return tb_h( '404', 1 ) . tb_p( '<strong>Xè!</strong><br>A nengun senyor del món li donarem la ciutat de Xàtiva', array( 'className' => 'globus' ) );
}

/** Quan una cerca no troba res. */
function tractat_patro_cerca_buida(): string {
	return tb_grup(
		tb_p( 'No hem trobat res amb estes paraules. Prova amb un any, un nom o un personatge.' )
		. tb_ninot( 'pj-alfons-mapa', "L'infant Alfons, embolicat en un mapa gegant, es rasca el cap", 'cerca', 'Este mapa està del revés?' ),
		array( 'className' => 'ninot-fila' )
	);
}

/** Quan s'envia un formulari. */
function tractat_patro_enviat(): string {
	return tb_ninot( 'pj-alfons-carta', "L'infant Alfons corre amb una carta segellada en la mà", 'enviat', 'Rebut i segellat!' );
}

/** Portada. */
function tractat_pagina_inici(): string {
	$foto   = tractat_art( 'comic-pacte', "Dibuix de còmic: l'infant Alfons, amb capa roja, i Jaume I, amb corona, s'encaixen la mà davant del teló de barres de la representació" );
	$hero   = tb_grup( tb_h( "El Tractat d'Almisrà", 1 ) . tb_din( 'tractat/manetes' ), array( 'className' => 'portada__titol' ) )
		. tb_grup(
			tb_p( "El pacte de dos corones, fet teatre pel Camp de Mirra. Cada 25 d'agost.", array( 'className' => 'portada__lema' ) )
			. tb_botons( array( array( 'Descobreix el Tractat', tractat_url( 'que-es-el-tractat-dalmisra' ) ), array( "Visita el Centre d'Interpretació", tractat_url( 'centre-dinterpretacio' ), 'outline' ) ) ),
			array( 'className' => 'portada__peu' )
		);
	$atr    = array(
		'url'             => $foto ? wp_get_attachment_image_url( $foto, 'full' ) : '',
		'id'              => $foto,
		'alt'             => tractat_alt( $foto ),
		'dimRatio'        => 30,
		'overlayColor'    => 'nit',
		'isUserOverlayColor' => true,
		'minHeight'       => 100,
		'minHeightUnit'   => 'svh',
		'contentPosition' => 'bottom left',
		'sizeSlug'        => 'full',
		'align'           => 'full',
		'className'       => 'portada',
	);
	$h      = tb(
		'cover',
		$atr,
		'<div class="wp-block-cover alignfull has-custom-content-position is-position-bottom-left portada" style="min-height:100svh"><img class="wp-block-cover__image-background wp-image-' . $foto . ' size-full" alt="' . esc_attr( tractat_alt( $foto ) ) . '" src="' . esc_url( $atr['url'] ) . '" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-nit-background-color has-background-dim-30 has-background-dim"></span><div class="wp-block-cover__inner-container">' . trim( $hero ) . '</div></div>'
	);

	// La història en vinyetes. El text ix de la pàgina «Què és el Tractat d'Almisrà?».
	$tira     = '';
	foreach ( tractat_vinyetes() as [ $nom, $alt, $classe, $text ] ) {
		$tira .= tb_img( '', array( 'id' => tractat_art( $nom, $alt ), 'alt' => $alt, 'classe' => trim( 'vinyeta ' . $classe ), 'peu' => $text ) );
	}
	$h .= tb_franja(
		'franja--comic',
		tb_grup(
			tb_h( 'El pacte de 1244, en vinyetes' )
			. tb_p( "El Tractat d'Almisrà està considerat un dels pactes medievals més rellevants entre els dos antics estats peninsulars de Castella i la Corona d'Aragó." )
			. tb_ninot( 'pj-bertomeu', "Bertomeu, el trobador aragonés, amb la barba roja i un llaüt penjat, allarga el braç com qui comença a contar una història", 'bertomeu' )
			. tb_ninot( 'pj-petra', 'Petra, la joglaressa castellana, balla amb una pandereta alçada', 'petra' ),
			array( 'align' => 'wide', 'className' => 'franja__cap' )
		)
		. tb_grup( $tira, array( 'align' => 'wide', 'className' => 'vinyetes' ) )
		. tb_grup(
			tb_p( "Recreació il·lustrada. Els versos de Jaume I són de l'obra que es representa al Camp de Mirra.", array( 'className' => 'vinyetes__nota' ) )
			. tb_botons( array( array( 'Llig tota la història', tractat_url( 'que-es-el-tractat-dalmisra' ) ), array( 'Mig segle de representacions', tractat_url( 'la-nostra-historia' ), 'outline' ) ) ),
			array( 'align' => 'wide', 'className' => 'franja__peu' )
		)
	);

	$h .= tb_franja(
		'franja--corones',
		tb_grup(
			tb_h( 'Dos corones, cara a cara' ) . tb_p( 'Darrere de cada personatge hi ha una persona que fa possible la representació.' ),
			array( 'align' => 'wide', 'className' => 'franja__cap' )
		)
		. tb_grup(
			tractat_consulta_corona( 'corona-darago', "Corona d'Aragó", tb_ninot( 'pj-jaume-torre', 'Jaume I, seriós, amb les mans damunt del pom de l\'espasa', 'corona' ) )
			. tractat_consulta_corona( 'corona-de-castella', 'Corona de Castella', tb_ninot( 'pj-alfons-escacs', "L'infant Alfons somriu mentre mira un cavall d'escacs que té entre els dits", 'corona' ) ),
			array( 'align' => 'wide', 'className' => 'corones' )
		)
		. tb_grup( tb_botons( array( array( "Coneix tot l'elenc", tractat_url( 'qui-ho-fem' ) ) ) ), array( 'align' => 'wide', 'className' => 'franja__peu' ) ),
		'nit',
		'paper'
	);

	$h .= tb_franja(
		'franja--segell',
		tb_grup(
			tb_cita( array( '«Que el rei En Jaume,', 'per si e pels seus successors,', 'arbitra, concedeix e determina', "a l'esmentat infant N'Alfons,", 'e als seus successors,', 'a perpetuïtat…»' ), "Jaume I, en l'obra que es representa al Camp de Mirra" )
			. tb_botons( array( array( 'On quedà la frontera', tractat_url( 'que-es-el-tractat-dalmisra' ), 'outline' ) ) ),
			array( 'align' => 'wide', 'className' => 'segell__text' )
		)
		. tb_img( 'Fons-Tractat-Galeria.jpg', array( 'mida' => 'full', 'classe' => 'gravat', 'alt' => 'Gravat en forma de segell amb la signatura del Tractat: els reis, les banderes i el campament' ) )
	);

	// El moment de la senyera, de banda a banda.
	$senyera = 'De nit, un cavaller agenollat fa voleiar la senyera davant del poble, que mira amb torxes a la mà';
	$h      .= tb_img( '', array( 'id' => tractat_art( 'banda-senyera', $senyera ), 'mida' => 'full', 'align' => 'full', 'classe' => 'banda banda--senyera', 'alt' => $senyera ) );

	$h .= tb_franja(
		'franja--tractat',
		tb_cols(
			array(
				array( tb_img( 'Tractat-Almisrà-Camp-de-Mirra.png', array( 'mida' => 'large', 'classe' => 'emblema' ) ), '38%' ),
				array(
					tb_h( "La representació, cada 25 d'agost" )
					. tb_p( "El Camp de Mirra celebra cada any la representació d'un fet històric esdevingut ací: el tractat que subscrigueren Jaume I, rei de catalans i aragonesos, i l'infant Alfons de Castella i Lleó, en nom del seu pare, Ferran III.", array( 'className' => 'is-style-entrada' ) )
					. tb_video( 'https://vimeo.com/137372841' )
					. tb_botons(
						array(
							array( 'Fotos de la representació', tractat_url( 'arxiu/les-fotos-del-tractat-dalmisra' ), 'outline' ),
							array( 'La nostra història', tractat_url( 'la-nostra-historia' ), 'outline' ),
							array( 'Qui ho fem', tractat_url( 'qui-ho-fem' ), 'outline' ),
						)
					),
					'62%',
				),
			),
			array( 'align' => 'wide' )
		)
	);

	// Dos detalls en gran: les imatges que obrien la web anterior.
	$detalls = '';
	foreach ( array( '2015' => 'Sergi Gómez i Soler i Juanjo Alcaide', '1986' => 'Antoni Miró' ) as $any => $autor ) {
		$detalls .= tb_img(
			"Foto-Portada-Tractat-Cartell-$any.jpg",
			array(
				'mida'   => 'full',
				'classe' => 'vinyeta',
				'peu'    => "Cartell de $any, de $autor",
				'enllac' => tractat_url( "arxiu/cartelleria/$any" ),
			)
		);
	}
	$cartells = '';
	foreach ( array( '1976' => 'Pedro Marco', '1980' => 'Rafael Guarinos Blanes', '1990' => 'Josep Navarro Ferrero', '2003' => 'Antoni Miró', '2008-2' => 'Manuel Boix', '2025' => 'Just J. Garrido Aracil' ) as $any => $autor ) {
		$cartells .= tb_img(
			$any . '.jpg',
			array(
				'mida'   => 'medium_large',
				'peu'    => '<strong>' . substr( $any, 0, 4 ) . "</strong><br>$autor",
				'enllac' => tractat_url( 'arxiu/cartelleria/' . $any ),
				'alt'    => "Cartell del Tractat d'Almisrà " . substr( $any, 0, 4 ) . ", obra de $autor",
			)
		);
	}
	$h .= tb_franja(
		'franja--arxiu',
		tb_grup(
			tb_h( 'Mig segle de cartells' )
			. tb_p( "La col·lecció reunix els cartells que han anunciat el Tractat des de 1976. Segons Sergi Gómez i Soler, mai no s'ha fet cap concurs i cap artista no ha cobrat per la seua obra." ),
			array( 'align' => 'wide', 'className' => 'franja__cap' )
		)
		. ( $detalls ? tb_grup( $detalls, array( 'align' => 'wide', 'className' => 'diptic' ) ) : '' )
		. tb_grup( $cartells, array( 'align' => 'wide', 'className' => 'paret-cartells' ) )
		. tb_grup( tb_botons( array( array( 'Mira tota la cartelleria', tractat_url( 'arxiu/cartelleria' ), 'or' ) ) ), array( 'align' => 'wide', 'className' => 'franja__peu' ) ),
		'sang',
		'paper'
	);

	$h .= tb_franja(
		'franja--noticies',
		tb_grup(
			tb_h( 'Darreres notícies' ) . tb_p( '<a href="' . esc_url( tractat_url( 'noticies' ) ) . '">Totes les notícies</a>' ),
			array( 'align' => 'wide', 'className' => 'franja__cap franja__cap--fila' )
		) . tractat_consulta_noticies(),
		'paper'
	);

	$h .= tb_franja(
		'franja--imatges',
		tb_grup(
			tb_h( 'Imatges de la representació' ) . tb_p( '<a href="' . esc_url( tractat_url( 'arxiu/les-fotos-del-tractat-dalmisra' ) ) . '">Totes les fotos</a>' ),
			array( 'align' => 'wide', 'className' => 'franja__cap franja__cap--fila' )
		) . tb_galeria( tractat_fotos_portada(), 'galeria-portada', 4 ),
		'nit',
		'paper'
	);

	$h .= tb_franja(
		'franja--museu',
		tb_cols(
			array(
				array( tb_img( 'CentreIterpretacio.jpg', array( 'mida' => 'full' ) ), '32%' ),
				array(
					tb_h( "Centre d'Interpretació" )
					. tb_p( "Un museu històric i etnogràfic dedicat al Tractat i als treballs i costums tradicionals, obert des del 26 de març de 2022." )
					. tb_grup( tb_dada_pratica( 'Adreça', 'museu_adreca' ) . tb_dada_pratica( 'Horari', 'museu_horari' ) . tb_dada_pratica( 'Telèfon', 'telefon' ), array( 'className' => 'dades' ) )
					. tb_botons( array( array( 'Prepara la visita', tractat_url( 'centre-dinterpretacio' ), 'outline' ) ) ),
					'42%',
				),
				array( tb_ninot( 'pj-jaume-passeu', 'Jaume I, somrient, convida a passar amb el braç estés', 'museu', 'Passeu, passeu!' ), '26%' ),
			),
			array( 'align' => 'wide' )
		)
	);

	// Només es mostra si el plugin de Mailchimp (MC4WP) està actiu: vegeu tractat_amaga_butlleti().
	$form = get_posts( array( 'post_type' => 'mc4wp-form', 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $form ) {
		$h .= tb_franja(
			'franja--butlleti',
			tb_img( 'Subscriute.png', array( 'mida' => 'full', 'classe' => 'butlleti__pergami', 'alt' => '' ) )
			. tb_grup(
				tb_h( 'Subscriu-te al butlletí' )
				. tb_p( "Rebràs per correu les notícies del Tractat d'Almisrà. Pots donar-te de baixa quan vulgues." )
				. tb( 'shortcode', array(), '[mc4wp_form id="' . $form[0] . '"]' ),
				array( 'align' => 'wide', 'className' => 'butlleti' )
			),
			'pergami'
		);
	}
	return $h;
}

/** Tres protagonistes d'una corona. */
function tractat_consulta_corona( string $grup, string $nom, string $ninot = '' ): string {
	$terme = get_term_by( 'slug', $grup, 'grup_elenc' );
	$attrs = array(
		'queryId' => 'corona-darago' === $grup ? 11 : 12,
		'query'   => array(
			'perPage'  => 3,
			'pages'    => 0,
			'offset'   => 0,
			'postType' => 'actor',
			'order'    => 'asc',
			'orderBy'  => 'menu_order',
			'author'   => '',
			'search'   => '',
			'exclude'  => array(),
			'sticky'   => '',
			'inherit'  => false,
			'taxQuery' => $terme ? array( 'grup_elenc' => array( $terme->term_id ) ) : null,
		),
		'className' => 'corona corona--' . $grup,
	);
	return tb(
		'query',
		$attrs,
		'<div class="wp-block-query corona corona--' . $grup . '">'
		. trim(
			$ninot . tb_h( $nom, 3, array( 'className' => 'corona__nom' ) )
			. tb(
				'post-template',
				array(),
				trim(
					tb_din( 'post-featured-image', array( 'isLink' => true, 'aspectRatio' => '4/5', 'sizeSlug' => 'medium_large' ) )
					. tb_din( 'post-title', array( 'level' => 4, 'isLink' => true ) )
					. tb_p(
						'',
						array(
							'metadata'  => array( 'bindings' => array( 'content' => array( 'source' => 'core/post-meta', 'args' => array( 'key' => 'personatge' ) ) ) ),
							'className' => 'personatge',
						)
					)
				)
			)
		) . '</div>'
	);
}

/** Les tres últimes notícies. */
function tractat_consulta_noticies(): string {
	return tb(
		'query',
		array(
			'queryId'   => 13,
			'query'     => array(
				'perPage'  => 3,
				'pages'    => 0,
				'offset'   => 0,
				'postType' => 'post',
				'order'    => 'desc',
				'orderBy'  => 'date',
				'author'   => '',
				'search'   => '',
				'exclude'  => array(),
				'sticky'   => 'ignore',
				'inherit'  => false,
			),
			'align'     => 'wide',
			'className' => 'noticies-portada',
		),
		'<div class="wp-block-query alignwide noticies-portada">'
		. trim(
			tb(
				'post-template',
				array(),
				trim(
					tb_din( 'post-featured-image', array( 'isLink' => true, 'aspectRatio' => '16/10', 'sizeSlug' => 'large' ) )
					. tb_din( 'post-date', array() )
					. tb_din( 'post-title', array( 'level' => 3, 'isLink' => true ) )
					. tb_din( 'post-excerpt', array( 'excerptLength' => 28 ) )
				)
			)
		) . '</div>'
	);
}

/** Què és el Tractat. */
function tractat_pagina_que_es(): string {
	$mapa = "Mapa de la frontera del Tractat, dibuixat en un pergamí. La línia passa entre Villena i Biar i ix a la mar per l'est d'Aigües. Almisrà, Biar, Castalla i Xixona queden en la Corona d'Aragó; Villena, Sax, Petrer, Busot, Aigües i Alacant, en la de Castella";
	return tb_p( "La representació anual del Tractat, que té lloc al Camp de Mirra cada 25 d'agost, a més de ser possiblement l'única mostra de teatre històric de tot el País Valencià, té una transcendència molt important per a la història dels valencians d'estes comarques.", array( 'className' => 'is-style-entrada' ) )
	. tb_p( "El Tractat d'Almisrà està considerat un dels pactes medievals més rellevants entre els dos antics estats peninsulars de Castella i la Corona d'Aragó. I encara adquirix més importància perquè va establir la primera frontera estable pel sud de l'antic Regne de València." )
	. tb_img( 'Tractat-Almisrà-1984.png', array( 'mida' => 'full', 'align' => 'right', 'classe' => 'lamina', 'alt' => 'Composició geomètrica en forma de flor amb els colors i els escuts de les dos corones', 'peu' => 'Cartell de 1984, de Mario Martínez Francés.' ) )
	. tb_h( 'Xàtiva, el motiu del conflicte' )
	. tb_p( "Mentre s'assetjava el castell i la vila de Xàtiva, a l'hivern de 1244, un contingent de forces castellanes comandades pel cavaller Pedro Núñez de Guzmán s'apoderava de les viles de Moixent i Énguera, que pertanyien a la jurisdicció de Xàtiva. El conflicte es va agreujar quan es descobrí un espia de la part castellana que pretenia negociar secretament amb els musulmans l'entrega de Xàtiva a l'infant de Castella." )
	. tb_img( 'Tractat-Almisrà-1989.png', array( 'mida' => 'full', 'align' => 'right', 'classe' => 'lamina', 'alt' => "Auca de 1989 amb els dos reis a cavall, el castell, l'entrevista i la signatura, davall del rètol «Any MCCXLIV»", 'peu' => 'Cartell de 1989, de Francesc Gascón Navarro.' ) )
	. tb_h( "L'entrevista al castell d'Almisrà" )
	. tb_p( "Estos altercats fan reaccionar els dos mandataris, que acorden una entrevista al castell fronterer d'Almisrà a les darreries del mes de març. En les converses, la indignació de Jaume I arriba a l'extrem quan els emissaris de l'infant li diuen que Xàtiva es rendirà a les forces castellanes." )
	. tb_cita( array( '«E que ho sàpiga tothom:', 'qui en Xàtiva volrà entrar', 'sobre nós e nostres hòmens', 'ben cert que haurà de passar!»' ) )
	. tb_p( 'La intervenció de la reina Violant per la concòrdia i els raonaments dels seus consellers fan que el rei plantege un nou tractat amb Castella, que se signaria el 26 de març de 1244, vespra del Diumenge de Rams.' )
	. tb_h( 'On quedà la frontera' )
	. tb_p( 'El pacte delimita la frontera meridional, al sud del Xúquer, entre els regnes de València i Castella. En la representació, Jaume I ho diu amb estos versos:' )
	. tb_cita( array( '«Que el rei En Jaume,', 'per si e pels seus successors,', 'arbitra, concedeix e determina', "a l'esmentat infant N'Alfons,", 'e als seus successors,', 'a perpetuïtat:', "els castells e viles d'Alacant, Aigües e Bussot,", 'ab tots els seus térmens,', 'segons va el terreny', 'fins al port de Biar»' ) )
	. tb_ninot( 'pj-dos-estiren', "Jaume I, plantat i tranquil amb una mà en la cintura, i l'infant Alfons, que tira amb tot el cos, estiren un pergamí en blanc, cada un per una punta", 'estiren' )
	. tb_img(
		'',
		array(
			'id'     => tractat_art( 'mapa-frontera', $mapa ),
			'mida'   => 'full',
			'align'  => 'wide',
			'media'  => true,
			'classe' => 'ampliable mapa-frontera',
			'alt'    => $mapa,
			'peu'    => "Dibuix orientatiu: la línia seguix els límits dels termes municipals d'ara. Obra derivada de dades de l'Institut Geogràfic Nacional, CC BY 4.0 ign.es.",
		)
	)
	. tb_h( 'Premis i reconeixements' )
	. tb_p( "Distincions que ha rebut l'Associació per la recreació del Tractat:" )
	. tb_crono(
		array(
			array( '1996', 'Bloc Jaume I de la Vall de Biar.' ),
			array( '2000', 'Col·lectiu Cultural Serrella de Banyeres de Mariola.' ),
			array( '2001', "Guardó «Importante» del diari <em>Información</em> d'Alacant." ),
			array( '2004', "Xè Premi Poeta Joan Valls d'Alcoi." ),
			array( '2006', "Distinció col·lectiva Valencià de l'Any, de la Fundació Huguet de Castelló de la Plana." ),
			array( '2008', "Guardó d'Escola Valenciana-Federació, distinció col·lectiva, i Miquelet d'Honor col·lectiu de la Societat Coral el Micalet de València." ),
			array( '2010', "Reconeixement explícit del Consell Valencià de Cultura per l'interés històric i cultural de la recreació anual del Tractat." ),
			array( '2011', "Acord plenari de l'Ajuntament que declara la recreació anual del Tractat Bé Immaterial de Rellevància Local (BIRL)." ),
			array( '2014', "La Generalitat Valenciana declara el Puig d'Almisrà i voltants Primer Lloc Històric del País Valencià, com a escenari del pacte." ),
			array( '2016', "II Premi Valor de la Coordinadora pel Valencià de les comarques de l'Alcoià i el Comtat." ),
		)
	)
	. tb_video( 'https://youtu.be/LLPnpfAs7xg', 'Vídeo sobre el Premi Valor.', 'wide' )
	. tb_botons( array( array( 'La nostra història', tractat_url( 'la-nostra-historia' ) ), array( 'Qui ho fem', tractat_url( 'qui-ho-fem' ), 'outline' ) ) );
}

/** La nostra història. */
function tractat_pagina_historia(): string {
	$text  = str_replace(
		array( 'Jau7me', 'Rei Jaume I, Conqueridor', "l’edifici propietat de l’Associació; és a dir, la instal·lació" ),
		array( 'Jaume', 'rei Jaume I, conqueridor', "l’edifici propietat de l’Associació; és a dir, la instal·lació" ),
		tractat_text_antic( 'la-nostra-historia', 'Des d’una perspectiva' )
	);
	$text2 = preg_replace( '/\n\s*Romà Francés i Berbegal\s*\n.*$/s', '', tractat_text_antic( 'la-nostra-historia', 'Aquesta ha sigut la premissa' ) );
	$signa = $text ? tb_p( "<strong>Romà Francés i Berbegal</strong><br>President de l'Associació Cultural del Tractat d'Almisrà", array( 'className' => 'signatura' ) ) : '';

	return tb_p( "El que havia de ser una commemoració d'una nit porta mig segle damunt de l'escenari. Estes són les dates principals de la representació, des de l'estrena fins hui.", array( 'className' => 'is-style-entrada' ) )
	. tb_h( 'Cronologia, 1976–2026' )
	. tb_crono(
		array(
			array( '1976', "7 de novembre: primera representació, per a commemorar els 700 anys de la mort de Jaume I. El llibret és de Francesc González Mollà." ),
			array( '1977', "L'obra es repetix, ara dins de les festes d'agost en honor a sant Bartomeu." ),
			array( '1980', 'Es reprén la idea i comença la representació anual.' ),
			array( '1982', "S'estrena el llibret de Salvador Doménech, que és el que s'interpreta encara hui. Romà Francés passa a fer de Jaume I." ),
			array( '1994', "750 aniversari de la signatura del Tractat d'Almisrà." ),
			array( '2006', '30 aniversari de la representació.' ),
			array( '2008', "800 aniversari del naixement de Jaume I. S'estrena <em>El naixement de Jaume I</em>, obra original de David Garrido Valls." ),
			array( '2016', '40 aniversari de la representació i exposició de la col·lecció de cartells.' ),
			array( '2020', tb_enllac_post( 'un-any-sense-recreacio-del-tractat', 'La representació se suspén' ) . ' per la pandèmia.' ),
			array( '2021', tb_enllac_post( 'la-representacio-del-tractat-torna-al-camp-de-mirra-amb-un-missatge-no-tornem-continuem', 'El Tractat torna a la plaça' ) . ' amb un missatge: «No tornem, continuem».' ),
			array( '2022', "26 de març: " . tb_enllac_post( 'el-proper-26-de-marc-sinaugura-el-centre-dinterpretacio-del-tractat-dalmisra', "s'inaugura el Centre d'Interpretació" ) . '. A l\'agost, el ' . tb_enllac_post( 'el-tractat-dalmisra-celebra-els-quaranta-anys-de-lestrena-del-llibret-de-salvador-domenech', 'llibret de Salvador Doménech fa quaranta anys' ) . '.' ),
			array( '2023', '11 de febrer: el Tractat es representa per primera vegada fora del Camp de Mirra, al ' . tb_enllac_post( 'el-tractat-es-representa-a-xativa-amb-una-gran-entrada-de-public', 'Gran Teatre de Xàtiva' ) . '.' ),
			array( '2024', tb_enllac_post( 'la-representacio-del-tractat-dalmisra-es-reformula-despres-de-47-anys', 'La representació es reformula' ) . ' després de 47 anys, amb un acte commemoratiu.' ),
			array( '2025', "L'elenc es renova: Vicent Castelló Sanjuán agafa el relleu de Romà Francés, que havia fet el paper principal durant 48 anys, i " . tb_enllac_post( 'el-tractat-dalmisra-es-presenta-amb-una-gran-renovacio-del-seu-elenc-dactors-i-actrius', 'dues dones interpreten per primera vegada la trobadora i la joglaressa' ) . '.' ),
			array( '2026', tb_enllac_post( 'el-tractat-fa-la-seua-posada-de-llarg-el-25-dagost-amb-la-celebracio-del-seu-50-aniversari', '50 aniversari de la representació' ) . ". El 22 de març se celebra el " . tb_enllac_post( 'desenes-de-persones-participen-en-els-actes-commemoratius-del-tractat-i-en-el-i-aplec-dalmisra', "I Aplec d'Almisrà" ) . '.' ),
		)
	)
	. tb_img( 'Festes-Camp-Mirra-Cartell-78.jpg', array( 'mida' => 'full', 'align' => 'full', 'classe' => 'banda', 'alt' => "Representació del Tractat en la foto del cartell de 1978: els dos reis s'encaixen la mà davant de la cort" ) )
	. ( $text ? tb_h( "La història contada des de dins" ) . tb_de_text( $text ) : '' )
	. tb_cita( array( '«Feu allò que més us plaga', 'que nós tenim decidit:', 'alçar el camp en un punt', 'e seguir nostre camí»' ) )
	. tb_de_text( $text2 )
	. $signa
	. ( $text2 ? tb_p( "Este text és anterior a 2022. El Centre d'Interpretació de què parla es va inaugurar el 26 de març d'aquell any: <a href=\"" . esc_url( tractat_url( 'centre-dinterpretacio' ) ) . '">prepara la visita</a>.', array( 'className' => 'is-style-nota' ) ) : '' )
	. tb_video( 'https://youtu.be/xuwD9xKrEYU', "La història del Tractat d'Almisrà, en vídeo.", 'wide' );
}

/** El Camp de Mirra. */
function tractat_pagina_camp(): string {
	$folls = "Nit d'hivern en la plaça: una jove amb una cassola per corona mana des d'un tro de bales de palla, mentre l'alcalde i el capellà agranen prop de la foguera";
	return tb_p( "El Camp de Mirra és un municipi del País Valencià que pertany a la comarca de l'Alcoià i la Vall de Biar. Ací se signà el Tractat d'Almisrà en 1244 i ací es representa cada estiu.", array( 'className' => 'is-style-entrada' ) )
	. tb_img( 'Campet.jpg', array( 'mida' => 'large', 'align' => 'wide' ) )
	. tb_img( 'PERGAMI-TRACTAT-2005-CAMP-DE-MIRRA.png', array( 'mida' => 'full', 'align' => 'right', 'classe' => 'lamina', 'alt' => "Casc amb un drac alat damunt d'un mapa antic, dibuixat sobre pergamí", 'peu' => 'Pergamí de 2005.' ) )
	. tb_h( 'Un passeig pel poble' )
	. tb_p( "Al recinte urbà es conserven alguns elements d'arquitectura rural interessants: cases-masos fortificades dels segles XVI i XVII, com la Torre dels Marco o la casa de llaurança dels Colomer, i la residencial dels Ferrís López. En el conjunt de cases que formaven el Parador es troba hui el Centre Municipal de Cultura." )
	. tb_p( "També cal destacar la casa amb jardí del número 4 del carrer Arxipreste Ferrandis i la de llaurança, d'arquitectura popular del segle XVIII, del número 5 del mateix carrer, així com la senyorial modernista del número 6 de la plaça de l'Església. Pel camí vell cap a la Canyada hi ha masos de llaurança grans que recorden l'esplendor agrícola dels segles XVIII i XIX, com el caseriu de Taboné, la Casa dels Solers, la del Pi, la de les Monges, Penyetes i Casa Fonda." )
	. tb_h( 'Patrimoni i monuments' )
	. tb_ll(
		array(
			'Poblat prehistòric del <strong>Puig de la Fantasmeta</strong> i dolmen funerari.',
			'Gran roca amb petròglifs prehistòrics i medievals de <strong>les Graelletes</strong>.',
			"Castell i jaciment medieval del <strong>Puig d'Almisrà</strong>, edificat sobre un antic poblat de l'edat del Bronze. En 2014 la Generalitat Valenciana va concedir la denominació de «Primer Lloc Històric del País Valencià» al Puig d'Almisrà i als elements de patrimoni que l'envolten.",
			'<strong>Ermita de Sant Bartomeu i Torre del Conjurador</strong>, del segle XVI.',
			'Temple parroquial neoclàssic, construït entre 1820 i 1888.',
			"Conjunt d'arquitectura hidràulica a l'entrada del municipi (Aljub del Parador).",
			"Edifici i fàbrica de licors M. Ferrandis, d'arquitectura industrial modernista.",
			"<strong>Monument al Tractat d'Almisrà</strong> de M. V. Ferrero Molina (1976), a la plaça de Jaume I.",
			"Monument al Tractat d'Almisrà de J. Navarro Ferrero i R. Ballester Gandia (2007), a la façana del temple parroquial.",
		)
	)
	. tb_h( "Festes d'agost" )
	. tb_p( "Les Festes Majors se celebren del 22 al 26 d'agost en llaor de sant Bartomeu i els sants de la Pedra, Abdó i Senent. Des de temps immemorial i fins als primers anys de la dècada de 1970 consistien en actes religiosos pel matí i competicions esportives de vesprada, com carreres pedestres, salt a peu junt i llançament de barró, a més de danses tradicionals i actes populars propis dels pobles de la Vall de Biar." )
	. tb_p( "A partir de 1974 se celebren <strong>festes de moros i cristians</strong>, amb una ambaixada dels cristians als moros que fa de pròleg a la recreació de l'històric pacte." )
	. tb_h( 'La Festa dels Folls' )
	. tb_p( "Pels dies de Nadal, al voltant dels Sants Innocents, se celebra també la <strong>Festa dels Folls</strong>, no sempre amb continuïtat. Durant un cap de setmana, les autoritats civils i eclesiàstiques donen pas a uns nous mandataris que es fan càrrec del govern del poble: un grup de jóvens que es diu la Germandat dels Folls. És a dir, l'orde establit, capgirat." )
	. tb_img( '', array( 'id' => tractat_art( 'banda-folls', $folls ), 'mida' => 'full', 'align' => 'full', 'classe' => 'banda banda--folls', 'alt' => $folls ) )
	. tb_h( 'Com arribar-hi' )
	. tb_img( "mapa-tractat-almisraÌ.jpg", array( 'mida' => 'large', 'media' => true, 'classe' => 'ampliable' ) )
	. tb_din( 'tractat/mapa' )
	. tb_botons( array( array( "Visita el Centre d'Interpretació", tractat_url( 'centre-dinterpretacio' ) ) ) );
}

/** Centre d'Interpretació. */
function tractat_pagina_museu(): string {
	return tb_p( "Un museu històric i etnogràfic on pots documentar-te sobre la signatura del Tractat d'Almisrà i veure col·leccions de materials de treballs i costums tradicionals.", array( 'className' => 'is-style-entrada' ) )
	. tb_h( 'Prepara la visita' )
	. tb_grup( tb_dada_pratica( 'Adreça', 'museu_adreca' ) . tb_dada_pratica( 'Horari', 'museu_horari' ) . tb_dada_pratica( 'Telèfon', 'telefon' ) . tb_dada_pratica( 'Correu', 'correu' ), array( 'className' => 'dades dades--marc' ) )
	. tb_img( 'CentreIterpretacio.jpg', array( 'mida' => 'full' ) )
	. tb_h( 'Obert un 26 de març' )
	. tb_p( "El dissabte 26 de març de 2022 es va complir el 778 aniversari de la signatura del Tractat d'Almisrà, el pacte que delimita la frontera meridional, al sud del Xúquer, entre els regnes de València i Castella. Aprofitant que la data tornava a caure en dissabte, com en 1244, aquell dia s'inaugurà el Centre d'Interpretació." )
	. tb_h( 'Què hi veuràs' )
	. tb_p( "D'una banda, la història del pacte de 1244. De l'altra, distintes col·leccions de materials etnogràfics sobre els treballs i els costums tradicionals." )
	. tb_video( 'https://www.youtube.com/watch?v=vCSFrfEIYug', 'Un treball de Rafa Ballester.', 'wide' )
	. tb_h( 'Com arribar-hi' )
	. tb_din( 'tractat/mapa', array( 'lloc' => 'museu' ) );
}

/** Portada de l'arxiu. */
function tractat_pagina_arxiu(): string {
	$seccions = array(
		array( 'Cartelleria', 'arxiu/cartelleria', 'cartells', '1977.jpg', 'Els cartells de cada edició, amb la seua autoria.' ),
		array( 'Fotos', 'arxiu/les-fotos-del-tractat-dalmisra', 'les-fotos-del-tractat-dalmisra', '2019/01/20.jpg', "Escenes de la representació i retrats de l'elenc." ),
		array( 'Auques', 'arxiu/auques', 'auques', 'Auca-Tractat-1995-2-.jpg', 'El Tractat contat en vinyetes, de 1995.' ),
		array( 'Publicacions', 'arxiu/publicacions', 'publicacions', 'Llibret01.jpg', 'Llibres editats al voltant del Tractat.' ),
		array( 'Recull de premsa', 'arxiu/recull-de-premsa', 'recull-de-premsa', 'Tractat-Almisrà-al-diari-Información.jpg', 'El que han publicat els diaris i les revistes.' ),
		array( 'Altres materials', 'arxiu/altres', 'altres', 'Gravat01.jpg', "Facsímils, gravats, motius i l'edifici de l'Associació." ),
	);
	$h = '';
	foreach ( $seccions as [ $nom, $cami, $clau, $foto, $text ] ) {
		$url = tractat_url( $cami );
		$h  .= tb_grup(
			tb_img( $foto, array( 'mida' => 'medium_large', 'alt' => '' ) )
			. tb_h( '<a href="' . esc_url( $url ) . '">' . $nom . '</a>' )
			. tb_dada( $clau, 'tractat/compte', 'compte' )
			. tb_p( $text ),
			array( 'className' => 'fitxa-arxiu' )
		);
	}
	return tb_p( "Tot el material que l'Associació ha arreplegat des de 1976: cartells, fotografies, publicacions i documents.", array( 'className' => 'is-style-entrada' ) )
	. tb_grup( $h, array( 'align' => 'wide', 'className' => 'graella-arxiu' ) );
}

/** Fotografies. */
function tractat_pagina_fotos(): string {
	$f = array();
	for ( $i = 1; $i <= 39; $i++ ) {
		$f[] = sprintf( '2019/01/%02d.jpg', $i );
	}
	array_push( $f, '2019/01/Foto-Portada-Tractat-Cartell-1986.jpg', '2019/01/Foto-Portada-Tractat-Cartell-2015.jpg', '2019/01/Tots-els-actors-2.jpg' );
	return tb_p( "Escenes de la representació del Tractat d'Almisrà al Camp de Mirra. Toca una foto per a veure-la en gran.", array( 'className' => 'is-style-entrada' ) )
	. tb_galeria( $f, 'galeria-arxiu', 3 );
}

/** Auques. */
function tractat_pagina_auques(): string {
	return tb_p( "Una auca conta una història en vinyetes, amb uns versos al peu de cada una. La del Tractat d'Almisrà és de 1995 i forma part de la unitat didàctica «Un passeig pel nostre passat. Almisrà i el seu Tractat», amb idea i text de Susanna Francés i Tomás i Vicent Luna i Sirera.", array( 'className' => 'is-style-entrada' ) )
	. tb_galeria( array( 'Auca-Tractat-1995-2-.jpg' => "Coberta de l'auca, 1995.", 'Auca-Tractat-1995-.jpg' => "Contracoberta, amb els crèdits i un dibuix del pacte." ), 'galeria-arxiu galeria-gran galeria-parella', 2 );
}

/** Publicacions. */
function tractat_pagina_publicacions(): string {
	return tb_grup(
		tb_p( "L'Associació ha impulsat publicacions sobre el Tractat, els seus protagonistes i l'època que els tocà viure.", array( 'className' => 'is-style-entrada' ) )
		. tb_ninot( 'pj-jaume-ploma', "Jaume I, amb una ploma en una mà i un pergamí en l'altra", 'pergami' ),
		array( 'align' => 'wide', 'className' => 'ninot-fila' )
	)
	. tb_galeria( array( 'Llibret01.jpg', 'Llibret02.jpg', 'Llibret03.jpg', 'Llibret04.jpg' ), 'galeria-arxiu galeria-gran', 2 );
}

/** Premsa. */
function tractat_pagina_premsa(): string {
	return tb_p( "Articles, entrevistes i notícies sobre el Tractat d'Almisrà. Toca un retall per a llegir-lo en gran.", array( 'className' => 'is-style-entrada' ) )
	. tb_galeria(
		array(
			'Publicació-sobre-el-Tractat-de-Biel-Sansano-1.jpg' => 'Publicació de Biel Sansano sobre el Tractat (1).',
			'Publicació-sobre-el-Tractat-de-Biel-Sansano-2.jpg' => 'Publicació de Biel Sansano sobre el Tractat (2).',
			'Tractat-Almisrà-al-diari-Información.jpg'          => "El Tractat d'Almisrà en el diari <em>Información</em>.",
			'Tractat-Almisrà-al-diari-Les-Muntanyes-2.jpg'      => "El Tractat d'Almisrà en <em>Les Muntanyes</em>.",
			'Tractat-Almisrà-al-diari-Les-Muntanyes.jpg'        => "El Tractat d'Almisrà en el periòdic <em>El Grat</em>.",
			'Romà2019.jpg'                                      => 'Entrevista amb Romà Francés en <em>El Grat</em> (2019).',
			'Captura-de-Pantalla-2019-08-11-a-les-14.01.37.png' => 'Notícia sobre la nova web en <em>El Grat</em> (2019).',
		),
		'galeria-arxiu galeria-gran',
		3
	);
}

/** Altres materials. */
function tractat_pagina_altres(): string {
	$g = 'galeria-arxiu galeria-gran';
	return tb_p( "Documents, gravats i altres peces relacionades amb el Tractat d'Almisrà.", array( 'className' => 'is-style-entrada' ) )
	. tb_h( 'Facsímils del Tractat' )
	. tb_galeria(
		array(
			'Fascímil.jpg'          => 'Facsímil del Tractat.',
			'Fascímil-llatí.jpg'    => 'Text en llatí.',
			'Fascímil-valencià.jpg' => 'Text en valencià.',
			'Fascímil-castellà.jpg' => 'Text en castellà.',
		),
		$g,
		4
	)
	. tb_h( 'Gravats i motius' )
	. tb_galeria(
		array(
			'Gravat01.jpg' => 'Dibuix del castell i la vall d\'Almiçra.',
			'Gravat02.jpg' => 'Jaume I, el Conqueridor. Riera, editor, Barcelona.',
			'Motius01.jpg' => 'Panell ceràmic de la partida del Real.',
			'Motius02.jpg' => 'Panell ceràmic del Tractat, 1244-1984.',
			'Motius03.jpg' => 'Monument al Tractat.',
			'Motius04.jpg' => 'Monòlit amb placa commemorativa.',
			'Motius05.jpg' => 'Retaule del Tractat.',
		),
		$g,
		4
	)
	. tb_h( "L'edifici i els reconeixements" )
	. tb_galeria(
		array(
			'Edifici_Davant_web.jpg'   => "Façana davantera de l'edifici de l'Associació, una antiga casa de llaurança.",
			'Edifici_Darrere_web.jpg'  => "Part del darrere de l'edifici de l'Associació.",
			'Reconeixements-1.jpg'     => 'Reconeixements rebuts pel Tractat.',
		),
		$g,
		3
	);
}

/** Contacte. */
function tractat_pagina_contacte(): string {
	return tb_cols(
		array(
			array(
				tb_h( 'Escriu-nos' ) . tb_p( "Tens alguna pregunta sobre la representació, el museu o l'arxiu? Envia'ns un missatge i et contestarem per correu." ) . tb_din( 'tractat/formulari', array( 'tipus' => 'contacte' ) ),
				'58%',
			),
			array(
				tb_h( "On som" )
				. tb_grup( tb_dada_pratica( 'Municipi', 'municipi' ) . tb_dada_pratica( 'Telèfon', 'telefon' ) . tb_dada_pratica( 'Correu', 'correu' ) . tb_dada_pratica( "Centre d'Interpretació", 'museu_adreca' ) . tb_dada_pratica( 'Horari del Centre', 'museu_horari' ), array( 'className' => 'dades dades--columna dades--marc' ) )
				. tb_h( 'Vols participar?', 3 )
				. tb_p( 'Pots <a href="' . esc_url( tractat_url( 'inscripcio-socis' ) ) . '">fer-te soci o sòcia</a> o <a href="' . esc_url( tractat_url( 'contacte/collabora' ) ) . '">col·laborar amb una aportació</a>.' ),
				'42%',
			),
		),
		array( 'align' => 'wide' )
	)
	. tb_h( 'Com arribar-hi' )
	. tb_din( 'tractat/mapa' );
}

/** Col·labora. */
function tractat_pagina_collabora(): string {
	return tb_p( "Per a fer-te amic o amiga de l'Associació Cultural del Tractat d'Almisrà només cal fer un ingrés anual al compte de l'Associació.", array( 'className' => 'is-style-entrada' ) )
	. tb_grup(
		tb_dada_pratica( 'Aportació voluntària, a l’any', 'aportacio_amics', 2 )
		. tb_grup( tb_h( 'Concepte', 2, array( 'className' => 'dada__nom' ) ) . tb_p( 'Amics del Tractat' ), array( 'className' => 'dada' ) )
		. tb_dada_pratica( 'Compte (Banc Sabadell)', 'iban', 2 ),
		array( 'className' => 'dades dades--marc' )
	)
	. tb_p( "La quantitat recorda l'any de la signatura del Tractat: 1244." )
	. tb_img( 'Jaume-I-Tractat-Almisrà-1990-medium.png', array( 'mida' => 'full', 'align' => 'center' ) )
	. tb_h( 'Una altra manera de participar' )
	. tb_p( "Si vols implicar-te més, fes-te soci o sòcia de l'Associació." )
	. tb_botons( array( array( 'Fes-te soci o sòcia', tractat_url( 'inscripcio-socis' ) ) ) )
	. tb_ninot( 'pj-dos-berenen', "Asseguts l'un al costat de l'altre, Jaume I talla pa, ben seriós, i l'infant Alfons li oferix un tros de formatge", 'berenen', 'Un trosset de formatge?' );
}

/** Alta de socis. */
function tractat_pagina_socis(): string {
	return tb_grup(
		tb_p( "Ompli esta sol·licitud i et contactarem per a completar l'alta. Per seguretat, ací no et demanem ni el DNI ni cap dada bancària.", array( 'className' => 'is-style-entrada' ) )
		. tb_ninot( 'pj-jaume-firma', "Jaume I, amb un somriure murri, t'acosta una ploma blanca", 'firma', 'Firma ací, que jo ja ho vaig fer en 1244!' ),
		array( 'className' => 'ninot-fila' )
	)
	. tb_h( 'Quotes anuals' )
	. tb_grup(
		tb_dada_pratica( 'Persones adultes', 'quota_adult' )
		. tb_dada_pratica( 'Jóvens', 'quota_jove' )
		. tb_dada_pratica( "Compte de l'Associació", 'iban' ),
		array( 'className' => 'dades dades--marc' )
	)
	. tb_h( "Sol·licitud d'alta" )
	. tb_din( 'tractat/formulari', array( 'tipus' => 'soci' ) );
}

/** Mapa web. */
function tractat_pagina_mapa(): string {
	return tb_din( 'tractat/mapa-web' );
}

/** Dades de la titularitat, comunes als textos legals. */
function tractat_dades_titular(): string {
	return tb_grup(
		tb_grup( tb_h( 'Titular', 3, array( 'className' => 'dada__nom' ) ) . tb_p( "Associació Cultural del Tractat d'Almisrà" ), array( 'className' => 'dada' ) )
		. tb_dada_pratica( 'NIF', 'nif' ) . tb_dada_pratica( 'Domicili social', 'domicili' ) . tb_dada_pratica( 'Registre', 'registre' ) . tb_dada_pratica( 'Correu', 'correu' ) . tb_dada_pratica( 'Telèfon', 'telefon' ),
		array( 'className' => 'dades dades--marc' )
	);
}

/** Avís legal (esborrany que ha de revisar l'Associació). */
function tractat_pagina_avis(): string {
	return tb_h( 'Qui és responsable de la web' )
	. tb_p( "D'acord amb l'article 10 de la Llei 34/2002, de servicis de la societat de la informació i de comerç electrònic, estes són les dades de la titularitat d'esta web:" )
	. tractat_dades_titular()
	. tb_h( "Condicions d'ús" )
	. tb_p( "L'accés a la web és gratuït i no cal registrar-se. L'Associació procura que la informació siga correcta i estiga al dia, però pot haver-hi errors o canvis d'última hora, sobretot en dates i horaris. Si has de desplaçar-te, confirma-ho abans per telèfon o correu." )
	. tb_h( 'Propietat intel·lectual' )
	. tb_p( "Els textos, les imatges i el disseny d'esta web pertanyen a l'Associació, excepte quan se n'indica una altra autoria. Els cartells, les fotografies i les publicacions de l'arxiu són obra dels seus autors i autores." )
	. tb_p( "Pots enllaçar i citar els continguts si en mencions la procedència. Per a reproduir-los, modificar-los o usar-los amb finalitat comercial, demana'ns permís." )
	. tb_h( 'Imatge de les persones' )
	. tb_p( "La web mostra persones que participen en la representació i en els actes de l'Associació. Si apareixes en una imatge i vols que la retirem, escriu-nos i ho farem." )
	. tb_h( 'Enllaços a altres webs' )
	. tb_p( 'Els enllaços a webs externs són informatius. L\'Associació no controla el contingut ni les condicions d\'estos webs.' )
	. tb_h( 'Dades personals i galetes' )
	. tb_p( 'Consulta la <a href="' . esc_url( tractat_url( 'politica-de-privadesa' ) ) . '">política de privadesa</a> i la <a href="' . esc_url( tractat_url( 'politica-de-cookies' ) ) . '">política de cookies</a>.' )
	. tb_h( 'Legislació aplicable' )
	. tb_p( "Este avís legal es regix per la legislació espanyola." );
}

/** Política de privadesa (esborrany que ha de revisar l'Associació). */
function tractat_pagina_privadesa(): string {
	return tb_h( 'Qui és responsable de les teues dades' )
	. tractat_dades_titular()
	. tb_h( 'Quines dades tractem i per a què' )
	. tb_ll(
		array(
			"<strong>Formulari de contacte:</strong> nom, correu, assumpte i missatge, per a contestar-te. La base jurídica és el teu consentiment (article 6.1.a del Reglament General de Protecció de Dades).",
			"<strong>Sol·licitud de soci o sòcia:</strong> nom, correu i telèfon, per a contactar-te i tramitar l'alta. La base jurídica és l'aplicació, a petició teua, de mesures prèvies a la relació associativa (article 6.1.b).",
			"<strong>Butlletí:</strong> correu electrònic, si t'hi subscrius, per a enviar-te notícies del Tractat. La base jurídica és el teu consentiment, i pots donar-te de baixa en qualsevol moment.",
		)
	)
	. tb_p( 'En esta web no demanem mai el DNI ni dades bancàries.' )
	. tb_h( 'Quant de temps les guardem' )
	. tb_p( "Els missatges es conserven el temps necessari per a atendre't. Si et fas soci o sòcia, les dades es conserven mentre dure la relació i, després, durant els terminis que marca la llei." )
	. tb_h( 'Qui les rep' )
	. tb_p( "No cedim les teues dades a tercers, excepte si la llei ens hi obliga. Els formularis arriben per correu electrònic i no es guarden en la base de dades de la web. El correu de l'Associació funciona amb Gmail (Google) i el butlletí amb Mailchimp, que actuen com a proveïdors i poden tractar dades fora de l'Espai Econòmic Europeu amb les garanties que preveu el Reglament." )
	. tb_h( 'Quins drets tens' )
	. tb_p( "Pots accedir a les teues dades, rectificar-les, suprimir-les, oposar-te al tractament, limitar-lo o demanar-ne la portabilitat, i retirar el consentiment quan vulgues. Escriu-nos al correu que apareix dalt." )
	. tb_p( "Si creus que no hem atés bé la teua petició, pots reclamar davant de l'<a href=\"https://www.aepd.es/\">Agència Espanyola de Protecció de Dades</a>." )
	. tb_h( 'Vídeos i mapes externs' )
	. tb_p( "Els vídeos de YouTube i Vimeo i els mapes de Google no es carreguen fins que els obris. Si ho fas, estos servicis reben la teua adreça IP i poden usar galetes: ho expliquem en la <a href=\"" . esc_url( tractat_url( 'politica-de-cookies' ) ) . '">política de cookies</a>.' );
}

/** Política de cookies (esborrany que ha de revisar l'Associació). */
function tractat_pagina_cookies(): string {
	return tb_h( 'Què és una galeta?' )
	. tb_p( "Una galeta o <em>cookie</em> és un fitxer menut que una web guarda en el teu navegador per a recordar informació, com ara que has iniciat sessió." )
	. tb_h( 'Galetes pròpies' )
	. tb_p( "Pots visitar esta web sense que s'instal·le cap galeta d'anàlisi ni de publicitat. Només el personal que inicia sessió per a editar la web usa galetes tècniques de WordPress, necessàries per a treballar-hi." )
	. tb_h( 'Galetes de tercers' )
	. tb_p( "Els vídeos i els mapes no es carreguen fins que toques el botó per a obrir-los. A partir d'eixe moment, el servici que els oferix pot instal·lar les seues galetes:" )
	. tb_ll(
		array(
			'YouTube i Google Maps: <a href="https://policies.google.com/privacy?hl=ca">política de privacitat de Google</a>.',
			'Vimeo: <a href="https://vimeo.com/cookie_policy">política de galetes de Vimeo</a>, en anglés.',
		)
	)
	. tb_h( 'Com controlar-les' )
	. tb_p( 'Pots esborrar o bloquejar les galetes des de la configuració del teu navegador:' )
	. tb_ll(
		array(
			'<a href="https://support.google.com/chrome/answer/95647?hl=ca">Chrome</a>',
			'<a href="https://support.mozilla.org/ca/kb/galetes-informacio-que-els-llocs-web-emmagatzemen">Firefox</a>',
			'<a href="https://support.apple.com/ca-es/guide/safari/sfri11471/mac">Safari</a>',
			'<a href="https://support.microsoft.com/ca-es/microsoft-edge">Edge</a>',
		)
	);
}

/** Fotos que ixen en la portada. */
function tractat_fotos_portada(): array {
	return array( '2019/01/01.jpg', '2019/01/03.jpg', '2019/01/29.jpg', '2019/01/06.jpg', '2019/01/17.jpg', '2019/01/15.jpg' );
}

/** Text de presentació de «Qui ho fem», compartit com a patró. */
function tractat_patro_intro_elenc(): string {
	return tb_p( "Actors i actrius, músics i dansants que fan possible la representació del Tractat d'Almisrà cada 25 d'agost al Camp de Mirra.", array( 'className' => 'is-style-entrada' ) )
	. tb_img( 'Tots-els-actors-2.jpg', array( 'mida' => 'full', 'align' => 'wide', 'classe' => 'foto-grup' ) );
}

/** Emblema de l'Associació, per a la capçalera i el peu. */
function tractat_logo(): int {
	return tractat_art( 'logo-tractat', "Emblema de l'Associació Cultural del Tractat d'Almisrà" );
}

/** Peu: emblema i dades de contacte. */
function tractat_patro_peu_marca(): string {
	return tb_img( '', array( 'id' => tractat_logo(), 'mida' => 'thumbnail', 'classe' => 'peu__emblema', 'enllac' => home_url( '/' ), 'alt' => "Inici: El Tractat d'Almisrà" ) )
	. tb_p( "Associació Cultural del Tractat d'Almisrà", array( 'className' => 'peu__nom' ) )
	. tb_dada( 'telefon' ) . tb_dada( 'correu' ) . tb_dada( 'museu_adreca' ) . tb_dada( 'museu_horari' );
}

/** Peu: entitats que hi col·laboren. */
function tractat_patro_peu_entitats(): string {
	return tb_h( 'Amb el suport de', 2, array( 'className' => 'retol' ) )
	. tb_grup(
		tb_img( 'Ajuntament100x100.png', array( 'mida' => 'full' ) )
		. tb_img( 'GENERALITAT-VALENCIANA-TOTS-A-UNA-VEU.png', array( 'mida' => 'medium' ) )
		. tb_img( 'SEMPRE-TEUA-LA-TEUA-LLENGUA.png', array( 'mida' => 'medium' ) ),
		array( 'className' => 'peu__logos' )
	);
}

/** Comissió Consultiva: ix de la pàgina antiga «Qui ho fem», neta i en llistes. */
function tractat_patro_comissio(): string {
	$text = tractat_text_antic( 'qui-ho-fem', 'COMISSIÓ CONSULTIVA' );
	if ( ! $text ) {
		return '';
	}
	$text   = str_replace( 'El Terrós', 'El Terròs', $text ); // Com l'escriu la colla en la resta de la web.
	$h      = tb_h( "Comissió Consultiva Cultural i Artística" ) . tb_p( "Persones que assessoren l'Associació del Tractat en història, llengua, música, teatre i patrimoni." );
	$llista = array();
	$aboca  = static function () use ( &$llista, &$h ) {
		if ( $llista ) {
			$h     .= tb_ll( $llista, array( 'className' => 'is-style-persones' ) );
			$llista = array();
		}
	};
	foreach ( preg_split( '/\n\s*\n|\n/', $text ) as $linia ) {
		$linia = trim( $linia );
		if ( '' === $linia || str_contains( $linia, '<h' ) ) {
			continue;
		}
		if ( preg_match( '#^<strong>(.+)</strong>$#', $linia, $m ) ) {
			$aboca();
			$h .= tb_h( $m[1], 3 );
			continue;
		}
		// «Nom – càrrec» o «Nom, càrrec»: el nom en negreta.
		$parts = preg_split( '/\s+–\s+|,\s+/u', $linia, 2 );
		$llista[] = '<strong>' . esc_html( $parts[0] ) . '</strong>' . ( isset( $parts[1] ) ? '<br>' . esc_html( mb_strtoupper( mb_substr( $parts[1], 0, 1 ) ) . mb_substr( $parts[1], 1 ) ) : '' );
	}
	$aboca();
	return $h;
}

/** Assaig de Sergi Gómez i Soler sobre la cartelleria (2016), íntegre. */
function tractat_patro_assaig(): string {
	$text = tractat_text_antic( 'arxiu/cartelleria', 'seté aniversari' );
	if ( ! $text ) {
		return '';
	}
	$text = preg_replace( '#\[caption.*?\[/caption\]#s', '', $text );
	$text = str_replace( 'cartell de1986', 'cartell de 1986', $text );
	$dins = tb_h( "Un parauleig sobre el Tractat d'Almisrà i la seua col·lecció cartellística", 2 ) . tb_de_text( $text );
	return tb_p( "Cada representació ha deixat un cartell. En 2016, amb motiu de l'exposició de la col·lecció, l'antropòleg i lingüista Sergi Gómez i Soler en va escriure este assaig.", array( 'className' => 'is-style-entrada' ) )
	. tb( 'details', array( 'className' => 'assaig' ), '<details class="wp-block-details assaig"><summary>Llig l\'assaig de Sergi Gómez i Soler</summary>' . trim( $dins ) . '</details>' );
}
