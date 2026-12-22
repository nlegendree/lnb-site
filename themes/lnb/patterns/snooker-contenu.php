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

$lnb_agenda = 'https://calendar.google.com/calendar/embed?height=300&wkst=2&ctz=Europe%2FParis&mode=AGENDA&src=NXU4b3FzcXNqaGYxOGV2dDRkcWs5OW0zbXVzYzFna2dAaW1wb3J0LmNhbGVuZGFyLmdvb2dsZS5jb20&color=%23b39ddb';
$lnb_medias = 'https://billardnormandie.fr/wp-content/uploads/';

echo lnb_section(
	lnb_boutons(
		array(
			'https://cuescore.com/normandie/rankings?season=2026' => __( 'Classements sur CueScore', 'lnb' ),
			'https://cuescore.com/normandie?season=2026#calendar' => __( 'S’inscrire à un tournoi', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Agenda du snooker', 'lnb' ) ),
	lnb_service(
		'google-agenda',
		$lnb_agenda,
		__( 'Agenda du snooker', 'lnb' ),
		__( 'Cet agenda vient de Google, qui peut déposer des cookies. Il s’affiche si vous êtes d’accord.', 'lnb' ),
		__( 'Afficher l’agenda ici', 'lnb' ),
		__( 'Ouvrir l’agenda', 'lnb' )
	)
);
echo lnb_section(
	lnb_titre( __( 'Le snooker en Normandie', 'lnb' ) ),
	lnb_liens(
		array(
			$lnb_medias . '2026/11/2026-2027_Calendrier-Snooker-LNB-V2-du-11-Aout-2026-et-FFBillard-Edition-3-du-22-Nov-2026.png' => __( 'Calendrier 2026-2027, ligue et fédération', 'lnb' ),
			'https://drive.google.com/drive/folders/1u-S6yNfS7dCLOTJeec4HufFpN6mXqyPd' => __( 'Calendriers des compétitions', 'lnb' ),
			'https://drive.google.com/drive/folders/1BFogOyVn8ZARD3sdadFkBHW7t7ud99IA' => __( 'Classements', 'lnb' ),
			'https://drive.google.com/drive/folders/1UcSgTwKMop9g8vyXMgu1JWHQbewA7Of7' => __( 'Meilleurs breaks, divisions 1 et 2', 'lnb' ),
			'https://drive.google.com/drive/folders/10RMgoL6SZTfTpJp2p1L6vKa7c7C0wUtQ' => __( 'Codes sportifs de la ligue et de la fédération', 'lnb' ),
			'https://drive.google.com/drive/folders/1xikKrJRDBKkh63Kz0aIWHjCMHl8rBRz-' => __( 'Tous les documents', 'lnb' ),
			'https://public.photowebcloud.fr/users/marcboitard-photos/albums' => __( 'Galerie de photos des compétitions', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Au niveau national', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/ffb/tournaments?season=2026&s=2&view=upcoming&d=101' => __( 'Tournois nationaux en direct', 'lnb' ),
			$lnb_medias . '2026/07/2026-2027_Circuit-Qualification-FFB-SNOOKER.png' => __( 'Se qualifier : le schéma des compétitions', 'lnb' ),
			'https://www.ffbillard.com/pages/actualites-snooker-91.html' => __( 'Actualités de la fédération', 'lnb' ),
			'https://sites.google.com/view/equipes-de-france/snooker/edf-snooker' => __( 'Équipe de France', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Clubs où jouer au snooker', 'lnb' ) ),
	lnb_bloc( 'lnb/clubs', array( 'discipline' => 'snooker' ) )
);
echo lnb_section(
	lnb_titre( __( 'Débuter et progresser', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/signup/' => __( 'Créer un compte CueScore', 'lnb' ),
			'https://www.ffbillard.com/pages/discipline-snooker-53.html' => __( 'Le snooker expliqué par la fédération', 'lnb' ),
			'https://www.ffbillard.com/articles/quiz-testez-vos-connaissances-aux-regles-du-snooker-3171.html' => __( 'Quiz sur les règles', 'lnb' ),
			'https://sites.google.com/view/arbitrebillard/arbitre-snooker/cursus' => __( 'Devenir arbitre de snooker', 'lnb' ),
			'https://sites.google.com/view/portail-billard-feminin/accueil' => __( 'Le billard au féminin', 'lnb' ),
			'https://docs.google.com/forms/d/e/1FAIpQLScTzDfG_GwcpF7OKEZYgVU3lTybqVy6KHRO0RB20vPMPrfXaQ/viewform?usp=pp_url' => __( 'Former une équipe féminine : le formulaire', 'lnb' ),
			lnb_url_contact( 'Snooker' ) => __( 'Poser une question', 'lnb' ),
		)
	)
);
