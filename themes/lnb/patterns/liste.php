<?php
/**
 * Title: Liste d’articles
 * Slug: lnb/liste
 * Categories: lnb
 * Description: Cartes et pages suivantes (actualités, catégories, recherche). Zone automatique.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:query {"queryId":1,"query":{"perPage":12,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":true},"className":"lnb-colonne lnb-contenu"} -->
<div class="wp-block-query lnb-colonne lnb-contenu"><!-- wp:post-template {"className":"lnb-cartes","layout":{"type":"grid","minimumColumnWidth":"17rem"}} -->
<!-- wp:group {"className":"is-style-lnb-carte lnb-carte-article","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-lnb-carte lnb-carte-article"><!-- wp:post-featured-image {"aspectRatio":"3/2","sizeSlug":"medium_large"} /-->
<!-- wp:post-date {"format":"j F Y","fontSize":"small","textColor":"accent-4"} /-->
<!-- wp:post-title {"level":2,"isLink":true,"fontSize":"large"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template -->
<!-- wp:query-pagination {"className":"lnb-pagination","layout":{"type":"flex","justifyContent":"left"}} -->
<!-- wp:query-pagination-previous {"label":"<?php echo esc_attr__( 'Précédent', 'lnb' ); ?>"} /-->
<!-- wp:query-pagination-numbers /-->
<!-- wp:query-pagination-next {"label":"<?php echo esc_attr__( 'Suivant', 'lnb' ); ?>"} /-->
<!-- /wp:query-pagination -->
<!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Rien trouvé.', 'lnb' ); ?> <a href="<?php echo esc_url( lnb_url( 'plan' ) ); ?>"><?php esc_html_e( 'Voir le plan du site', 'lnb' ); ?></a></p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results --></div>
<!-- /wp:query -->
