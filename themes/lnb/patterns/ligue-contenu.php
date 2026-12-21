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
	lnb_cartes(
		array(
			array( __( 'Présentation et rôle', 'lnb' ), __( 'Ce que fait la ligue, et pour qui.', 'lnb' ), lnb_url( 'presentation' ) ),
			array( __( 'Comité directeur', 'lnb' ), __( 'Les bénévoles et leur fonction.', 'lnb' ), lnb_url( 'comite' ) ),
			array( __( 'Documents', 'lnb' ), __( 'Statuts, comptes rendus, défraiements.', 'lnb' ), lnb_url( 'documents' ) ),
			array( __( 'Aide aux clubs', 'lnb' ), __( 'Projets, animations, trésorerie.', 'lnb' ), lnb_url( 'aide' ) ),
			array( __( 'Contact', 'lnb' ), __( 'Une question ? Écrivez-nous.', 'lnb' ), lnb_url( 'contact' ) ),
		)
	)
);
