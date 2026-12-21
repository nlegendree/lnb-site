<?php
/**
 * Title: Snooker : contenu
 * Slug: lnb/snooker-contenu
 * Categories: lnb
 * Description: Contenu modifiable de la page Snooker. Provisoire (maquette S03).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Tournois et scores', 'lnb' ) ),
	lnb_texte( __( 'Tout se passe sur CueScore : les inscriptions, les scores en direct et les classements.', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/normandie' => __( 'Tournois de la ligue et inscriptions', 'lnb' ),
			lnb_url( 'classements' ) => __( 'Classements', 'lnb' ),
			'https://cuescore.com/ffb/tournaments' => __( 'Tournois nationaux', 'lnb' ),
			'https://cuescore.com/signup/' => __( 'Créer un compte CueScore', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Documents', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/1u-S6yNfS7dCLOTJeec4HufFpN6mXqyPd' => __( 'Calendrier des compétitions', 'lnb' ),
			'https://drive.google.com/drive/folders/10RMgoL6SZTfTpJp2p1L6vKa7c7C0wUtQ' => __( 'Codes sportifs de la ligue et de la fédération', 'lnb' ),
			'https://drive.google.com/drive/folders/1UcSgTwKMop9g8vyXMgu1JWHQbewA7Of7' => __( 'Meilleurs breaks, divisions 1 et 2', 'lnb' ),
			'https://drive.google.com/drive/folders/1xikKrJRDBKkh63Kz0aIWHjCMHl8rBRz-' => __( 'Tous les documents', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Clubs où jouer au snooker', 'lnb' ) ),
	lnb_bloc( 'lnb/clubs', array( 'discipline' => 'snooker' ) )
);
echo lnb_section(
	lnb_titre( __( 'Aller plus loin', 'lnb' ) ),
	lnb_liens(
		array(
			'https://www.ffbillard.com/pages/discipline-snooker-53.html' => __( 'Le snooker expliqué par la fédération', 'lnb' ),
			'https://www.ffbillard.com/pages/actualites-snooker-91.html' => __( 'Actualités nationales', 'lnb' ),
			'https://www.ffbillard.com/articles/quiz-testez-vos-connaissances-aux-regles-du-snooker-3171.html' => __( 'Quiz sur les règles', 'lnb' ),
			'https://sites.google.com/view/arbitrebillard/arbitre-snooker/cursus' => __( 'Devenir arbitre de snooker', 'lnb' ),
		)
	)
);
