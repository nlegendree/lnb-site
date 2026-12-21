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
	lnb_texte( __( 'Le site ne mesure pas l’audience, n’affiche pas de publicité et ne charge aucun contenu d’un autre site. Les vidéos, les cartes et CueScore s’ouvrent chez eux, quand vous suivez leur lien.', 'lnb' ) ),
	lnb_titre( __( 'Se connecter', 'lnb' ) ),
	lnb_texte( __( 'Seuls les membres du bureau qui se connectent reçoivent un cookie, nécessaire à leur session.', 'lnb' ) )
);
