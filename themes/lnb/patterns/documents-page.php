<?php
/**
 * Title: Documents
 * Slug: lnb/documents-page
 * Categories: lnb
 * Description: Bandeau, recherche, dossiers et fichiers du Drive (planche S07), tenus par LNB Core.
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// Sans l'extension, la page garde au moins son bandeau.
if ( WP_Block_Type_Registry::get_instance()->is_registered( 'lnb/documents' ) ) {
	echo '<!-- wp:lnb/documents /-->';
} else {
	echo '<!-- wp:pattern {"slug":"lnb/page-bandeau"} /-->';
}
