<?php
/**
 * Title: Actualités : bandeau
 * Slug: lnb/actualites-bandeau
 * Categories: lnb
 * Description: Haut de la liste des articles. Zone fixe.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","lock":{"move":true,"remove":true},"className":"lnb-bandeau","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<section class="wp-block-group lnb-bandeau has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Actualités', 'lnb' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"lnb/chapeau"}}},"className":"lnb-chapeau"} -->
<p class="lnb-chapeau"><?php esc_html_e( 'Extrait de la page', 'lnb' ); ?></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
