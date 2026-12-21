<?php
/**
 * Title: Dernières actualités
 * Slug: lnb/dernieres-actualites
 * Categories: lnb
 * Description: Les trois derniers articles. Zone automatique.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:query {"queryId":2,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"exclude","inherit":false}} -->
<div class="wp-block-query"><!-- wp:post-template {"className":"lnb-cartes","layout":{"type":"grid","minimumColumnWidth":"17rem"}} -->
<!-- wp:group {"className":"is-style-lnb-carte lnb-carte-article","layout":{"type":"default"}} -->
<div class="wp-block-group is-style-lnb-carte lnb-carte-article"><!-- wp:post-featured-image {"aspectRatio":"3/2","sizeSlug":"medium_large"} /-->
<!-- wp:post-date {"format":"j F Y","fontSize":"small","textColor":"accent-4"} /-->
<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"large"} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
