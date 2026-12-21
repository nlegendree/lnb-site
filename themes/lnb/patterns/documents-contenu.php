<?php
/**
 * Title: Documents : contenu
 * Slug: lnb/documents-contenu
 * Categories: lnb
 * Description: Dossiers de la ligue. Provisoire (maquette S07).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Vie de la ligue', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/1ulaPetQjCrfAzosgGkFA5PlD6he_Bboc' => __( 'Statuts et règlement intérieur', 'lnb' ),
			'https://drive.google.com/drive/folders/1EmQeFAevMGB0OEL7t4aF3fptu3_n-JAe' => __( 'Procès-verbaux des assemblées générales', 'lnb' ),
			'https://drive.google.com/drive/folders/1V37dXSAriUeivPXwA2ZtwRkGH-c798dT' => __( 'Comptes rendus du comité directeur', 'lnb' ),
			'https://drive.google.com/drive/folders/1NxodhmtYIJ2_loaCJ4EtiW9aQwDEEXUV' => __( 'Plan de développement', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Déplacements', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/1-1zRNncajWwIFHCVH_HMRW1WXHSRs5q2' => __( 'Défraiements : barème et fiche', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Prévention', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/1T3nJLbF41oh55kzoiRnaesSdIS75yXEq' => __( 'Lutte contre les violences dans le sport', 'lnb' ),
		)
	)
);
