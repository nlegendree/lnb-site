<?php
/**
 * Plugin Name:       LNB Core
 * Plugin URI:        https://billardnormandie.fr/
 * Description:       Fonctions de la Ligue de Normandie de Billard indépendantes du thème : fiches des clubs, infos de la ligue, prochaines dates lues dans le calendrier, redirection des pages retirées.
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
require_once LNB_CORE_DIR . 'includes/clubs.php';
require_once LNB_CORE_DIR . 'includes/calendrier.php';
require_once LNB_CORE_DIR . 'includes/blocs.php';
require_once LNB_CORE_DIR . 'includes/redirections.php';
require_once LNB_CORE_DIR . 'includes/connexion.php';

/**
 * Les adresses des clubs (/clubs/nom-du-club/) sont prises en compte dès l'activation.
 */
function lnb_core_activer(): void {
	lnb_core_enregistrer_clubs();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'lnb_core_activer' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
