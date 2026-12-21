<?php
/**
 * Title: Clubs : contenu
 * Slug: lnb/clubs-contenu
 * Categories: lnb
 * Description: Liste des clubs par département. Provisoire (maquette S02).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_bloc( 'lnb/clubs' )
);
