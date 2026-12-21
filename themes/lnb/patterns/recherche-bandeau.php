<?php
/**
 * Title: Recherche : bandeau
 * Slug: lnb/recherche-bandeau
 * Categories: lnb
 * Description: Haut des résultats de recherche. Zone fixe.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","lock":{"move":true,"remove":true},"className":"lnb-bandeau","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<section class="wp-block-group lnb-bandeau has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:query-title {"type":"search"} /-->
<!-- wp:search {"label":"<?php echo esc_attr__( 'Chercher sur le site', 'lnb' ); ?>","showLabel":false,"buttonText":"<?php echo esc_attr__( 'Chercher', 'lnb' ); ?>"} /--></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
