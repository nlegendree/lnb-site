<?php
/**
 * Title: Classements snooker : contenu
 * Slug: lnb/classements-snooker
 * Categories: lnb
 * Description: Liens vers les classements sur CueScore.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'En Normandie', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/normandie/rankings' => __( 'Toutes les divisions', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Saison 2025-2026', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/ranking/SNOOKER_Classement+national+2025%252F2026/67004695' => __( 'Classement national', 'lnb' ),
			'https://cuescore.com/ranking/SNOOKER_Classement+f%C3%A9minin+2025%252F2026/67004704' => __( 'Classement féminin', 'lnb' ),
			'https://cuescore.com/ranking/SNOOKER_Classement+Seniors+2025%252F2026/67004710' => __( 'Classement seniors', 'lnb' ),
			'https://cuescore.com/ranking/SNOOKER_Classement+TN+Masters+2025-2026/67004686' => __( 'Classement Masters', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Saisons passées', 'lnb' ) ),
	lnb_liens(
		array(
			'https://cuescore.com/ranking/Snooker+-+2024%252F2025+-+ZST+-+Zone+Ouest/48279589' => __( 'Zone Ouest 2024-2025', 'lnb' ),
			'https://cuescore.com/ranking/Snooker+-+2024%252F2025+-+ZST+-+G%C3%A9n%C3%A9ral/48279571' => __( 'Général des zones 2024-2025', 'lnb' ),
			'https://cuescore.com/ranking/Snooker+-+2024%252F2025+-+TN+-+Seniors/48281608' => __( 'Seniors 2024-2025', 'lnb' ),
			'https://cuescore.com/ranking/Snooker+-+2023%252F2024+-+Classement+ZST+Ouest/34986934' => __( 'Zone Ouest 2023-2024', 'lnb' ),
			'https://cuescore.com/ranking/Snooker+-+2023%252F2024+-+Classement+ZST/34986940' => __( 'Général des zones 2023-2024', 'lnb' ),
			'https://cuescore.com/ranking/Snooker+-+2023%252F2024+-+Classement+TN+Masters/40427455' => __( 'Masters 2023-2024', 'lnb' ),
		)
	)
);
