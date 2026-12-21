<?php
/**
 * Title: Aide aux clubs : contenu
 * Slug: lnb/aide-contenu
 * Categories: lnb
 * Description: Dossiers utiles aux clubs.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Développer son club', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/11sDyk2Nhe0CBUl6SMzX_Ow4HA90EXZCv' => __( 'Écrire un projet de développement', 'lnb' ),
			'https://billardnormandie.fr/wp-content/uploads/2021/11/eval-club-v3-141.xlsx' => __( 'Outil de diagnostic (Excel)', 'lnb' ),
			'https://drive.google.com/drive/folders/1h6nAHdiG7MBtA0zNkhhOjK73n0EDyUvY' => __( 'Dons et mécénat', 'lnb' ),
			'https://drive.google.com/drive/folders/19aESCB4HO3F8c5QhSsxbYDzl2Wk1ZRUY' => __( 'Trésorerie', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Animer son club', 'lnb' ) ),
	lnb_liens(
		array(
			'https://drive.google.com/drive/folders/1odzaF1rBwOJaQ27ofOj6EHD6wv0-In3C' => __( 'Animations', 'lnb' ),
			'https://drive.google.com/drive/folders/1vai7NIDBMZ4zul531DCo2hRZGtkuDltY' => __( 'Challenge des clubs', 'lnb' ),
			'https://drive.google.com/drive/folders/1GsWhLMoXmhlsJN9OUnt1TTwPvcLujAa4' => __( 'Passage du diplôme fédéral d’aptitude', 'lnb' ),
			'https://billardnormandie.fr/wp-content/uploads/2021/11/Règles-du-Croquet-sur-le-billard.docx' => __( 'Croquet sur le billard, règles (Word)', 'lnb' ),
			'https://billardnormandie.fr/wp-content/uploads/2021/11/Règles-du-Foot-sur-le-billard.docx' => __( 'Foot sur le billard, règles (Word)', 'lnb' ),
		)
	)
);
