<?php
/**
 * Elenc: slug antic de /team/ => [grup, tipus, anys documentats en les notícies de la web].
 * L'ordre de la llista és l'ordre de presentació. Nom, personatge, text i retrat ixen de la fitxa antiga.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

return array(
	'grups'   => array(
		'corona-darago'      => "Corona d'Aragó",
		'corona-de-castella' => 'Corona de Castella',
		'almisra-al-andalus' => 'Almisrà i Al-Àndalus',
		'poble-musica-dansa' => 'Poble, música i dansa',
		'direccio'           => 'Direcció i presentació',
	),
	'fitxes'  => array(
		'roma-frances-i-berbegal'        => array( 'corona-darago', 'individual', 'Des de 2025 en este paper' ),
		'na-violant-dhongria'            => array( 'corona-darago', 'individual', 'Des de 2026 en este paper' ),
		'francisco-dominguez-gonzalez'   => array( 'corona-darago', 'individual', '' ),
		'guillem-de-cardona'             => array( 'corona-darago', 'individual', 'Des de 2026' ),
		'xavier-silvestre-vazquez'       => array( 'corona-darago', 'individual', 'Des de 2025' ),
		'julian-maestre-albero'          => array( 'corona-darago', 'individual', 'Des de 2025' ),
		'guillem-escriva'                => array( 'corona-darago', 'individual', 'Des de 2026' ),
		'infanteta-violant'              => array( 'corona-darago', 'individual', 'Des de 2026' ),
		'rebeca-sempere-montealegre'     => array( 'corona-darago', 'individual', 'Des de 2026' ),
		'servidora'                      => array( 'corona-darago', 'individual', 'Des de 2026' ),
		'bertomeu'                       => array( 'corona-darago', 'individual', 'Des de 2026 en este paper' ),
		'oscar-pina-tarrega'             => array( 'corona-de-castella', 'individual', 'Des de 2025 en este paper' ),
		'rafa-tormo-giner'               => array( 'corona-de-castella', 'individual', 'Des de 2025' ),
		'andres-ferrero-camus'           => array( 'corona-de-castella', 'individual', '' ),
		'mario-martinez-frances'         => array( 'corona-de-castella', 'individual', 'Des de 2025' ),
		'1391'                           => array( 'almisra-al-andalus', 'individual', 'Des de 2025 en este paper' ),
		'miguel-angel-frances-molina'    => array( 'almisra-al-andalus', 'individual', '' ),
		'juan-salvador-barcelo-galvany'  => array( 'almisra-al-andalus', 'individual', 'Des de 2025' ),
		'francesc-xavier-barcelo-frances' => array( 'poble-musica-dansa', 'individual', '' ),
		'agustin'                        => array( 'poble-musica-dansa', 'individual', '' ),
		'aron-hernandez-perez'           => array( 'poble-musica-dansa', 'individual', '' ),
		'lucia-frances-poveda-servidora' => array( 'poble-musica-dansa', 'individual', '' ),
		'rosi-sanz-vila-servidora'       => array( 'poble-musica-dansa', 'individual', '' ),
		'colla-el-terros-de-petrer'      => array( 'poble-musica-dansa', 'collectiu', '' ),
		'grup-local-de-joves-dansants'   => array( 'poble-musica-dansa', 'collectiu', '' ),
		'1439'                           => array( 'direccio', 'individual', '' ),
	),
	// Restes d'edició en els textos antics (marques de nota i un peu de foto solt).
	'neteja'  => array(
		'/\[\d+\]/'                                          => '',
		"/\nEstàtua a Madrid \(J\. Alcoverro, 1892\)\./u"    => '',
		'/\.\.(\s)/'                                         => '.$1',
		'/1275\\. any en què/u'                               => '1275, any en què',
		'/Jaume I d\'Aragó\(Montpeller/u'                    => "Jaume I d'Aragó (Montpeller",
		'/68 anys\.Està/u'                                   => '68 anys. Està',
	),
);
