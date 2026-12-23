<?php
/**
 * Title: Formation : contenu
 * Slug: lnb/formation-contenu
 * Categories: lnb
 * Description: Contenu modifiable de la page Formation.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Stages', 'lnb' ), 2, 'stages' ),
	lnb_texte( __( 'L’inscription se fait en ligne, dans l’ordre d’arrivée.', 'lnb' ) ),
	lnb_bloc( 'lnb/stages' ),
	lnb_boutons(
		array(
			lnb_url_contact( 'Stage' ) => __( 'Demander un stage', 'lnb' ),
			lnb_url( 'clubs' ) => __( 'Trouver un club', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Devenir arbitre', 'lnb' ) ),
	lnb_texte( __( 'La théorie se passe en ligne, sur le site de la fédération. La pratique se fait en Normandie, avec la commission arbitrage.', 'lnb' ) ),
	lnb_liens(
		array(
			'https://sites.google.com/view/arbitrebillard/arbitre-snooker/cursus' => __( 'Parcours d’arbitre de snooker', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Encadrer dans son club', 'lnb' ) ),
	lnb_texte( __( 'Le centre de formation de la fédération prépare les animateurs et les entraîneurs.', 'lnb' ) ),
	lnb_liens(
		array(
			'https://sites.google.com/view/cfa-billard/accueil' => __( 'Centre de formation de la fédération', 'lnb' ),
			'https://sites.google.com/view/cfa-billard/sinscrire' => __( 'S’inscrire à une formation', 'lnb' ),
		)
	)
);
