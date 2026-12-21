<?php
/**
 * Title: Contact : contenu
 * Slug: lnb/contact-contenu
 * Categories: lnb
 * Description: Formulaire de contact de la ligue (Contact Form 7).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Écrire à la ligue', 'lnb' ), 2, 'formulaire' ),
	lnb_texte( __( 'Un message suffit : la ligue le transmet à la bonne personne.', 'lnb' ) ),
	"<!-- wp:shortcode -->\n[contact-form-7 id=\"90010\" title=\"Contact\"]\n<!-- /wp:shortcode -->\n"
);
echo lnb_section(
	lnb_titre( __( 'Plus rapide', 'lnb' ) ),
	lnb_liens(
		array(
			lnb_url( 'clubs' ) => __( 'Trouver un club près de chez moi', 'lnb' ),
			lnb_url( 'calendrier' ) => __( 'Voir une date du calendrier', 'lnb' ),
			lnb_url( 'comite' ) => __( 'Savoir qui fait quoi à la ligue', 'lnb' ),
		)
	)
);
