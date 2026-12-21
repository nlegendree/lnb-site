<?php
/**
 * Title: Carambole : contenu
 * Slug: lnb/carambole-contenu
 * Categories: lnb
 * Description: Contenu modifiable de la page Carambole. Provisoire (maquette S04).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_bloc( 'lnb/prochaines-dates', array( 'titre' => __( 'Prochaines dates', 'lnb' ), 'nombre' => 6 ) ),
	lnb_boutons(
		array(
			lnb_url( 'calendrier' ) => __( 'Voir le calendrier', 'lnb' ),
			'https://billardnormandie.fr/inscriptions/index.php' => __( 'S’inscrire à une compétition', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Les modes de jeu', 'lnb' ) ),
	lnb_liste(
		array(
			__( 'Libre : faire toucher les deux autres billes à la sienne, le plus de fois possible.', 'lnb' ),
			__( 'Cadre : le même jeu, sur un tapis divisé en zones.', 'lnb' ),
			__( 'Bande : la bille du joueur touche une bande avant la deuxième bille.', 'lnb' ),
			__( '3 bandes : elle en touche trois.', 'lnb' ),
			__( '5 quilles : on marque aussi en renversant les quilles du centre.', 'lnb' ),
			__( '4 billes : une bille de plus sur le tapis.', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Championnat Pierre Lescaut', 'lnb' ) ),
	lnb_texte( __( 'Le championnat par équipes de la ligue.', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/1HgP4JZ8m1ZtmFaF__aw2SEiZYlNgwdkN' => __( 'Documents du championnat Pierre Lescaut', 'lnb' ),
			'https://drive.google.com/drive/folders/1hH6etnslNs4I9OsiwDVPwuIKNQPWFhwz' => __( 'Documents des compétitions carambole', 'lnb' ),
		)
	)
);
