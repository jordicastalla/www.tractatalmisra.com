<?php
/**
 * Context que s'afig a les entrades que només tenien un vídeo o un cartell, amb dades de les altres notícies de la web.
 * slug => HTML. Les adreces es generen en el moment d'afegir-les.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

return array(
	'programa-dactes-2019'                           =>
		"<p>Aquell any la representació va ser el 25 d'agost, dins de les festes patronals del Camp de Mirra. Pots veure'n el resum en el " . tb_enllac_post( 'video-el-tractat-dalmisra-2019', "vídeo del Tractat d'Almisrà de 2019" ) . ' i el cartell de José Ruiz Cerdán en la <a href="' . esc_url( tractat_url( 'arxiu/cartelleria/2019' ) ) . '">col·lecció de cartelleria</a>.</p>',
	'video-el-tractat-dalmisra-2019'                 =>
		"<p>La de 2019 va ser l'última representació amb el decorat habitual. L'any següent l'obra es va suspendre per la pandèmia, i en 2021 va tornar a la plaça amb un decorat minimalista de Joan Lluís Escoda, director d'escena d'aquella edició, tal com expliquem en la notícia dels " . tb_enllac_post( 'el-tractat-dalmisra-celebra-els-quaranta-anys-de-lestrena-del-llibret-de-salvador-domenech', 'quaranta anys del llibret de Salvador Doménech' ) . ".</p>\n<p>El cartell d'aquell any és obra de José Ruiz Cerdán: <a href=\"" . esc_url( tractat_url( 'arxiu/cartelleria/2019' ) ) . '">mira\'l en la cartelleria</a>.</p>',
	'video-el-tractat-dalmisra-2015'                 =>
		'<p>El cartell de 2015 el van fer Juanjo Alcaide i Sergi Gómez. Segons l\'assaig del mateix Sergi Gómez sobre la col·lecció, «van fotografiar la tensió establerta al teatre feta metàfora de joc interessat, un joc infantil que es plasmà també en els cartells dels actes del quaranta aniversari». El pots veure en la <a href="' . esc_url( tractat_url( 'arxiu/cartelleria/2015' ) ) . '">fitxa del cartell</a>.</p>' . "\n<p>El paper de Jaume I l'interpretava Romà Francés i Berbegal, que el va fer des de 1982 fins a 2024. Coneix la seua trajectòria i la resta de fites en <a href=\"" . esc_url( tractat_url( 'la-nostra-historia' ) ) . '">La nostra història</a>.</p>',
	'video-representacio-del-tractat-a-xativa'       =>
		'<p>Xàtiva és el motiu del conflicte entre Jaume I i l\'infant Alfons de Castella: en l\'obra, el rei avisa que «qui en Xàtiva volrà entrar sobre nós e nostres hòmens ben cert que haurà de passar». La representació es va fer per mediació del cronista oficial de la ciutat, Agustí Ventura, al Gran Teatre de Xàtiva, amb un aforament de 800 places.</p>' . "\n<p>Tens la crònica completa en " . tb_enllac_post( 'el-tractat-es-representa-a-xativa-amb-una-gran-entrada-de-public', '«El Tractat es representa a Xàtiva amb una gran entrada de públic»' ) . ' i el context històric en <a href="' . esc_url( tractat_url( 'que-es-el-tractat-dalmisra' ) ) . '">Què és el Tractat d\'Almisrà?</a></p>',
	'commemoracio-del-779-aniversari-del-tractat-dalmisra' =>
		'<p>Llig també la crònica de la jornada: ' . tb_enllac_post( 'el-camp-de-mirra-commemora-el-779-aniversari-del-tractat-dalmisra', '«El Camp de Mirra commemora el 779 aniversari del Tractat d\'Almisrà»' ) . '.</p>',
);
