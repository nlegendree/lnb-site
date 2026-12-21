<?php
/**
 * Title: Plan du site : contenu
 * Slug: lnb/plan-du-site
 * Categories: lnb
 * Description: Toutes les pages du site.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Jouer', 'lnb' ) ),
	lnb_liens(
		array(
			lnb_url( 'calendrier' ) => __( 'Calendrier', 'lnb' ),
			lnb_url( 'clubs' ) => __( 'Trouver un club', 'lnb' ),
			lnb_url( 'carambole' ) => __( 'Carambole', 'lnb' ),
			lnb_url( 'snooker' ) => __( 'Snooker', 'lnb' ),
			lnb_url( 'classements' ) => __( 'Classements snooker', 'lnb' ),
			lnb_url( 'poches' ) => __( 'Billards à poches', 'lnb' ),
			lnb_url( 'formation' ) => __( 'Formation', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'La ligue', 'lnb' ) ),
	lnb_liens(
		array(
			lnb_url( 'presentation' ) => __( 'Présentation et rôle', 'lnb' ),
			lnb_url( 'comite' ) => __( 'Comité directeur', 'lnb' ),
			lnb_url( 'documents' ) => __( 'Documents', 'lnb' ),
			lnb_url( 'aide' ) => __( 'Aide aux clubs', 'lnb' ),
			lnb_url( 'contact' ) => __( 'Contact', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Le site', 'lnb' ) ),
	lnb_liens(
		array(
			lnb_url( 'actualites' ) => __( 'Actualités', 'lnb' ),
			lnb_url( 'mentions' ) => __( 'Mentions légales', 'lnb' ),
			lnb_url( 'cookies' ) => __( 'Politique de cookies', 'lnb' ),
		)
	)
);
