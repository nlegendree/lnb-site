<?php
/**
 * Title: Actualités : titre des anciens articles
 * Slug: lnb/archives-titre
 * Categories: lnb
 * Description: Au-dessus des articles de l'ancien site, sous les publications Facebook.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"className":"lnb-colonne lnb-archives-titre","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne lnb-archives-titre"><!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Articles du site', 'lnb' ); ?></h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->
