<?php
/**
 * Title: Politique de cookies : contenu
 * Slug: lnb/politique-de-cookies
 * Categories: lnb
 * Description: Ce que le site dépose, ou non, sur l’appareil.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_texte( __( 'Le site ne mesure pas l’audience, n’affiche pas de publicité et ne charge rien d’un autre site sans votre accord. Facebook, CueScore et Google Drive s’ouvrent chez eux, quand vous suivez leur lien.', 'lnb' ) ),
	lnb_titre( __( 'Vos choix', 'lnb' ) ),
	lnb_texte( __( 'L’agenda du snooker, les plans des clubs et les vidéos viennent d’autres sites. Votre choix est gardé six mois sur votre appareil, puis la question est reposée.', 'lnb' ) ),
	"<!-- wp:html -->\n<ul class=\"lnb-cookies-etat\" hidden></ul>\n<div class=\"wp-block-button\"><a class=\"lnb-gerer-cookies wp-block-button__link wp-element-button\" href=\"#cookies\" role=\"button\">" . esc_html__( 'Modifier mes choix', 'lnb' ) . "</a></div>\n<!-- /wp:html -->\n",
	lnb_titre( __( 'Se connecter', 'lnb' ) ),
	lnb_texte( __( 'Seuls les membres du bureau qui se connectent reçoivent un cookie, nécessaire à leur session.', 'lnb' ) )
);
