<?php
/**
 * Title: Article : suite
 * Slug: lnb/article-suite
 * Categories: lnb
 * Description: Article précédent et suivant. Zone automatique.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"nav","className":"lnb-colonne lnb-suite","ariaLabel":"<?php echo esc_attr__( 'Autres articles', 'lnb' ); ?>","layout":{"type":"flex","justifyContent":"space-between"}} -->
<nav class="wp-block-group lnb-colonne lnb-suite" aria-label="<?php echo esc_attr__( 'Autres articles', 'lnb' ); ?>"><!-- wp:post-navigation-link {"type":"previous","label":"<?php echo esc_attr__( 'Article précédent', 'lnb' ); ?>"} /-->
<!-- wp:post-navigation-link {"label":"<?php echo esc_attr__( 'Article suivant', 'lnb' ); ?>"} /--></nav>
<!-- /wp:group -->
