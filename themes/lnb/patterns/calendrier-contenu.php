<?php
/**
 * Title: Calendrier : contenu
 * Slug: lnb/calendrier-contenu
 * Categories: lnb
 * Description: Ce qui suit le calendrier de la ligue : les tournois de snooker.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Snooker', 'lnb' ) ),
	lnb_texte( __( 'Les tournois de snooker se suivent et s’inscrivent sur CueScore.', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/normandie' => __( 'Tournois de la ligue sur CueScore', 'lnb' ),
			lnb_url( 'snooker' ) => __( 'La page Snooker', 'lnb' ),
		)
	)
);
