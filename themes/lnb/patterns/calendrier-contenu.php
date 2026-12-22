<?php
/**
 * Title: Calendrier : contenu
 * Slug: lnb/calendrier-contenu
 * Categories: lnb
 * Description: Ce qui suit les tournois de snooker, dans la vue « Snooker » de la page Calendrier.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Le snooker en Normandie', 'lnb' ) ),
	lnb_liens(
		array(
			lnb_url( 'snooker' )     => __( 'Clubs, règlement et informations', 'lnb' ),
			lnb_url( 'classements' ) => __( 'Classements', 'lnb' ),
		)
	)
);
