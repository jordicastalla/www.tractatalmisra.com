<?php
/**
 * Plugin Name: Tractat Core (carregador)
 * Description: Carrega el plugin de dades del Tractat d'Almisrà des de mu-plugins/tractat-core/.
 *
 * WordPress només executa els fitxers de primer nivell de mu-plugins; este apunta a la carpeta.
 *
 * @package Tractat_Core
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/tractat-core/tractat-core.php';
