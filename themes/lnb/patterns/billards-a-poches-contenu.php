<?php
/**
 * Title: Billards à poches : contenu
 * Slug: lnb/billards-a-poches-contenu
 * Categories: lnb
 * Description: Contenu modifiable de la page Billards à poches.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Clubs où jouer au blackball', 'lnb' ) ),
	lnb_bloc( 'lnb/clubs', array( 'discipline' => 'blackball' ) )
);
echo lnb_section(
	lnb_titre( __( 'Clubs où jouer à l’américain', 'lnb' ) ),
	lnb_bloc( 'lnb/clubs', array( 'discipline' => 'americain' ) )
);
echo lnb_section(
	lnb_titre( __( 'Compétitions', 'lnb' ) ),
	lnb_texte( lnb_a_confirmer( __( 'compétitions de blackball et d’américain organisées par la ligue cette saison', 'lnb' ) ) ),
	lnb_liens(
		array(
			'https://www.ffbillard.com/' => __( 'Site de la Fédération Française de Billard', 'lnb' ),
		)
	)
);
