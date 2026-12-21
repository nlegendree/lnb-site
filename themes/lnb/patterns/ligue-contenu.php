<?php
/**
 * Title: La ligue : contenu
 * Slug: lnb/ligue-contenu
 * Categories: lnb
 * Description: Entrées de la rubrique La ligue.
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_liens(
		array(
			lnb_url( 'presentation' ) => __( 'Présentation et rôle', 'lnb' ),
			lnb_url( 'comite' )       => __( 'Comité directeur', 'lnb' ),
			lnb_url( 'documents' )    => __( 'Documents', 'lnb' ),
			lnb_url( 'contact' )      => __( 'Contact', 'lnb' ),
		)
	)
);
