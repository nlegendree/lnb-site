<?php
/**
 * Title: Page introuvable
 * Slug: lnb/erreur-404
 * Categories: lnb
 * Description: Message et chemins utiles. Zone fixe.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"tagName":"section","lock":{"move":true,"remove":true},"className":"lnb-bandeau","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<section class="wp-block-group lnb-bandeau has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","style":{"spacing":{"blockGap":"12px"}},"layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Page introuvable', 'lnb' ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><?php esc_html_e( 'Cette page n’existe pas ou a changé d’adresse.', 'lnb' ); ?></p>
<!-- /wp:paragraph -->
<?php
echo lnb_boutons( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.
	array(
		lnb_url( 'accueil' )    => __( 'Aller à l’accueil', 'lnb' ),
		lnb_url( 'calendrier' ) => __( 'Voir le calendrier', 'lnb' ),
		lnb_url( 'plan' )       => __( 'Plan du site', 'lnb' ),
	)
);
?>
</div>
<!-- /wp:group --></section>
<!-- /wp:group -->
