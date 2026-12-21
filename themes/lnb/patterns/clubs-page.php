<?php
/**
 * Title: Clubs
 * Slug: lnb/clubs-page
 * Categories: lnb
 * Description: Bandeau, filtres et tableau des clubs (planche S03), tenus par LNB Core.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// Sans l'extension, la page garde au moins son bandeau.
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'lnb/clubs' ) ) {
	echo '<!-- wp:lnb/clubs /-->';
} else {
	echo '<!-- wp:pattern {"slug":"lnb/page-bandeau"} /-->';
}
