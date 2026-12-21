<?php
/**
 * Title: Archive : bandeau
 * Slug: lnb/archive-bandeau
 * Categories: lnb
 * Description: Haut d’une catégorie ou d’un mois. Zone fixe.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","lock":{"move":true,"remove":true},"className":"lnb-bandeau","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<section class="wp-block-group lnb-bandeau has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:buttons {"className":"lnb-retour"} -->
<div class="wp-block-buttons lnb-retour"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( lnb_url( 'actualites' ) ); ?>"><?php esc_html_e( 'Toutes les actualités', 'lnb' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- wp:query-title {"type":"archive","showPrefix":false} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
