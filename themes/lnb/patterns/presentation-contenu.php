<?php
/**
 * Title: Présentation et rôle : contenu
 * Slug: lnb/presentation-contenu
 * Categories: lnb
 * Description: Texte de présentation de la ligue, repris du site actuel.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_texte( __( 'La Ligue de Normandie de Billard (LNB) est une instance régionale de la Fédération Française de Billard, depuis le 29 novembre 1957. Elle couvre cinq départements : le Calvados, l’Eure, la Manche, l’Orne et la Seine-Maritime.', 'lnb' ) ),
	lnb_texte( __( 'Elle gère toutes les disciplines reconnues par la fédération et adhère au Comité Régional Olympique et Sportif de Normandie. Elle dépend de la Direction Régionale Jeunesse et Sport.', 'lnb' ) ),
	lnb_texte( __( 'Sa durée est illimitée. Son siège est à l’adresse du président en exercice, et peut être déplacé sur proposition du comité directeur, après accord de l’assemblée générale.', 'lnb' ) ),
	lnb_texte( __( 'La promotion du billard est un moyen d’éducation et de culture, d’intégration et de participation à la vie sociale et citoyenne.', 'lnb' ) )
);
echo lnb_section(
	lnb_titre( __( 'Ses missions', 'lnb' ) ),
	lnb_liste(
		array(
			__( 'Organiser le sport billard et en favoriser l’accès à toutes et à tous.', 'lnb' ),
			__( 'Aider à créer des clubs, encourager leurs efforts et coordonner leurs activités.', 'lnb' ),
			__( 'Promouvoir et développer tous les jeux, sous toutes leurs formes.', 'lnb' ),
			__( 'Organiser la compétition et le haut niveau, dans le respect des codes sportifs.', 'lnb' ),
			__( 'Participer à l’éducation, par l’enseignement et par la formation des cadres.', 'lnb' ),
			__( 'Collaborer à la vie sportive de la région et y représenter le billard.', 'lnb' ),
			__( 'Contrôler la régularité des épreuves, et rendre compte à la fédération des résultats et des sanctions.', 'lnb' ),
			__( 'Veiller au respect de la loi du 16 juillet 1984 sur les activités physiques et sportives.', 'lnb' ),
		)
	)
);
echo lnb_bande(
	'photo',
	lnb_image( lnb_photo( 'stage-cany' ), '', 'lnb-bandeau-photo' ),
	lnb_titre( __( 'Ses engagements', 'lnb' ) ),
	lnb_texte( __( 'La ligue s’interdit toute discrimination. Elle veille au respect de ce principe par ses membres, et au respect de la charte de déontologie du sport établie par le Comité National Olympique et Sportif Français.', 'lnb' ) ),
	lnb_boutons(
		array(
			lnb_url( 'comite' )    => __( 'Le comité', 'lnb' ),
			lnb_url( 'documents' ) => __( 'Les statuts', 'lnb' ),
		)
	)
);
echo lnb_section( lnb_instances() );
