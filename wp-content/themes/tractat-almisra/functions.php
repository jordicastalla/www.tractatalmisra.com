<?php
/**
 * Tractat d'Almisrà: arrancada del tema.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;

define( 'TRACTAT_TEMA_VERSIO', wp_get_theme( 'tractat-almisra' )->get( 'Version' ) ?: '1.0.0' );

require_once __DIR__ . '/inc/rendiment.php';
require_once __DIR__ . '/inc/recursos.php';
require_once __DIR__ . '/inc/escena.php';
require_once __DIR__ . '/inc/fons.php';
require_once __DIR__ . '/inc/blocs.php';
require_once __DIR__ . '/inc/arxius.php';
