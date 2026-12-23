<?php
/**
 * Title: Crida amb botons
 * Slug: tractat-almisra/crida
 * Categories: tractat
 * Keywords: crida, botó, participa
 * Description: Franja fosca amb un títol, una frase i un o dos botons.
 *
 * @package Tractat_Almisra
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"align":"full","className":"franja","backgroundColor":"umber","textColor":"paper","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull franja has-paper-color has-umber-background-color has-text-color has-background"><!-- wp:heading -->
<h2 class="wp-block-heading">Un títol curt i directe</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Una frase que diga què trobarà qui faça clic.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Acció principal</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#">Una altra opció</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
