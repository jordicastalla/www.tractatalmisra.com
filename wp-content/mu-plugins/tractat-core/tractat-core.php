<?php
/**
 * Plugin Name:       Tractat Core
 * Description:       Dades del Tractat d'Almisrà: elenc, cartells, camps, redireccions 301, SEO, formularis, seguretat i assistent de migració. No depén del tema.
 * Version:           1.6.1
 * Requires at least: 6.7
 * Requires PHP:      8.2
 * Author:            Associació Cultural del Tractat d'Almisrà
 * License:           GPL-2.0-or-later
 * Text Domain:       tractat-core
 * Update URI:        false
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

// Evita la doble càrrega si està alhora en plugins/ i en mu-plugins/.
if ( defined( 'TRACTAT_CORE_VERSIO' ) ) {
	return;
}

define( 'TRACTAT_CORE_VERSIO', '1.6.1' );
define( 'TRACTAT_CORE_DIR', __DIR__ );
define( 'TRACTAT_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once TRACTAT_CORE_DIR . '/inc/dades.php';
require_once TRACTAT_CORE_DIR . '/inc/tipus.php';
require_once TRACTAT_CORE_DIR . '/inc/blocs.php';
require_once TRACTAT_CORE_DIR . '/inc/fons.php';
require_once TRACTAT_CORE_DIR . '/inc/formularis.php';
require_once TRACTAT_CORE_DIR . '/inc/imatges.php';
require_once TRACTAT_CORE_DIR . '/inc/incrustats.php';
require_once TRACTAT_CORE_DIR . '/inc/redireccions.php';
require_once TRACTAT_CORE_DIR . '/inc/seguretat.php';
require_once TRACTAT_CORE_DIR . '/inc/seo.php';

if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	require_once TRACTAT_CORE_DIR . '/inc/textos.php';
	require_once TRACTAT_CORE_DIR . '/inc/seguretat-pantalla.php';
	require_once TRACTAT_CORE_DIR . '/migracio/migracio.php';
}
