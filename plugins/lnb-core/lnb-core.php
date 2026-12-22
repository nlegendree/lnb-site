<?php
/**
 * Plugin Name:       LNB Core
 * Plugin URI:        https://billardnormandie.fr/
 * Description:       Fonctions de la Ligue de Normandie de Billard indépendantes du thème : fiches des clubs, stages et inscriptions, infos de la ligue, prochaines dates lues dans le calendrier, documents du Google Drive, actualités Facebook, redirection des pages retirées.
 * Version:           0.1.0
 * Requires at least: 7.1
 * Requires PHP:      8.1
 * Author:            Ligue de Normandie de Billard
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lnb-core
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

define( 'LNB_CORE_VERSION', '0.1.0' );
define( 'LNB_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'LNB_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once LNB_CORE_DIR . 'includes/infos.php';
require_once LNB_CORE_DIR . 'includes/icones.php';
require_once LNB_CORE_DIR . 'includes/clubs.php';
require_once LNB_CORE_DIR . 'includes/calendrier-donnees.php';
require_once LNB_CORE_DIR . 'includes/calendrier.php';
require_once LNB_CORE_DIR . 'includes/calendrier-agenda.php';
require_once LNB_CORE_DIR . 'includes/calendrier-page.php';
require_once LNB_CORE_DIR . 'includes/snooker.php';
require_once LNB_CORE_DIR . 'includes/documents.php';
require_once LNB_CORE_DIR . 'includes/facebook.php';
require_once LNB_CORE_DIR . 'includes/actualites.php';
require_once LNB_CORE_DIR . 'includes/stages.php';
require_once LNB_CORE_DIR . 'includes/inscriptions.php';
require_once LNB_CORE_DIR . 'includes/stages-administration.php';
require_once LNB_CORE_DIR . 'includes/blocs.php';
require_once LNB_CORE_DIR . 'includes/redirections.php';
require_once LNB_CORE_DIR . 'includes/connexion.php';
require_once LNB_CORE_DIR . 'includes/espace.php';
require_once LNB_CORE_DIR . 'includes/simplification.php';
require_once LNB_CORE_DIR . 'includes/tableau-de-bord.php';
require_once LNB_CORE_DIR . 'includes/reprise.php';

/**
 * En français, le premier jour du mois s'écrit « 1er » : « 1er février 2023 ».
 *
 * @param string $date   Date écrite.
 * @param string $format Format demandé.
 */
function lnb_core_premier_du_mois( string $date, string $format ): string {
	return str_contains( $format, 'j F' ) ? (string) preg_replace( '/\b1 (?=\p{L})/u', '1er ', $date ) : $date;
}
add_filter( 'wp_date', 'lnb_core_premier_du_mois', 10, 2 );

/**
 * Les adresses des clubs (/clubs/nom-du-club/) et des stages (/formation/stages/nom-du-stage/) sont prises en compte dès l'activation.
 */
function lnb_core_activer(): void {
	lnb_core_enregistrer_clubs();
	lnb_core_enregistrer_stages();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'lnb_core_activer' );

/**
 * À la désactivation, les lectures du Drive, de Facebook et de CueScore s'arrêtent, comme l'effacement des inscriptions.
 */
function lnb_core_desactiver(): void {
	wp_unschedule_hook( 'lnb_core_drive' );
	wp_unschedule_hook( 'lnb_core_facebook' );
	wp_unschedule_hook( 'lnb_core_snooker' );
	wp_unschedule_hook( 'lnb_core_inscriptions' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'lnb_core_desactiver' );
