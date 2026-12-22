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
	lnb_texte( __( 'Le site ne mesure pas l’audience, n’affiche pas de publicité et ne charge rien d’un autre site sans votre accord. CueScore, Google Drive et les cartes s’ouvrent chez eux, quand vous suivez leur lien.', 'lnb' ) ),
	lnb_titre( __( 'Les publications Facebook', 'lnb' ) ),
	lnb_texte( __( 'Elles s’affichent dans un cadre de Facebook, qui dépose des cookies, avec votre accord, gardé six mois sur votre appareil.', 'lnb' ) ),
	"<!-- wp:html -->\n<div data-lnb-service=\"choix\" data-lnb-choix=\"facebook\" hidden></div>\n<!-- /wp:html -->\n",
	lnb_titre( __( 'L’agenda et les plans du snooker', 'lnb' ) ),
	lnb_texte( __( 'Ils viennent de Google et ne s’affichent qu’avec votre accord, gardé six mois sur votre appareil.', 'lnb' ) ),
	"<!-- wp:html -->\n<div data-lnb-service=\"choix\" hidden></div>\n<!-- /wp:html -->\n",
	lnb_titre( __( 'Se connecter', 'lnb' ) ),
	lnb_texte( __( 'Seuls les membres du bureau qui se connectent reçoivent un cookie, nécessaire à leur session.', 'lnb' ) )
);
