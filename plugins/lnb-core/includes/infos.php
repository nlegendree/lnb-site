<?php
/**
 * Écran « Infos de la ligue » : ce qui revient partout sur le site, écrit une seule fois (option lnb_infos).
 *
 * Le thème lit ces infos par lnb_core_info(). Un champ vide ne s'affiche pas. L'adresse de l'espace
 * de la commission est ici : le jour où l'outil change d'adresse, tout le site suit.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Champs de l'écran : clé => libellé, type, aide.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function lnb_core_champs_infos(): array {
	return array(
		'email'              => array( __( 'E-mail de la ligue', 'lnb-core' ), 'email', __( 'Une adresse de la ligue, jamais celle d’une personne.', 'lnb-core' ) ),
		'email_stages'       => array( __( 'E-mail des stages', 'lnb-core' ), 'email', __( 'Affiché sur la page de chaque stage : une adresse de la ligue, jamais celle d’une personne. Il reçoit aussi un mail à chaque inscription. Vide : l’e-mail de la ligue, ou la page Contact.', 'lnb-core' ) ),
		'facebook'           => array( __( 'Page Facebook', 'lnb-core' ), 'url', __( 'Adresse complète de la page.', 'lnb-core' ) ),
		'adresse_calendrier' => array( __( 'Adresse du calendrier', 'lnb-core' ), 'url', __( 'Ne sert que si l’outil n’envoie pas encore le calendrier au site : le site le lit alors à cette adresse.', 'lnb-core' ) ),
		'adresse_commission' => array( __( 'Adresse de l’espace ligue', 'lnb-core' ), 'url', __( 'L’outil de la commission sportive. Vide : le lien « Espace ligue » ne s’affiche pas.', 'lnb-core' ) ),
	);
}

/**
 * Une info de la ligue, ou une chaîne vide.
 *
 * @param string $cle Clé du champ.
 */
function lnb_core_info( string $cle ): string {
	$infos = get_option( 'lnb_infos', array() );
	return is_array( $infos ) && isset( $infos[ $cle ] ) && is_string( $infos[ $cle ] ) ? $infos[ $cle ] : '';
}

/**
 * Menu « Infos de la ligue ».
 */
function lnb_core_menu_infos(): void {
	add_menu_page( __( 'Infos de la ligue', 'lnb-core' ), __( 'Infos de la ligue', 'lnb-core' ), 'edit_others_pages', 'lnb-infos', 'lnb_core_page_infos', 'dashicons-info-outline', 21 );
}
add_action( 'admin_menu', 'lnb_core_menu_infos' );

/**
 * Écran « Infos de la ligue ».
 */
function lnb_core_page_infos(): void {
	if ( ! current_user_can( 'edit_others_pages' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Infos de la ligue', 'lnb-core' ) . '</h1>';
	echo '<p>' . esc_html__( 'Écrites une seule fois ici, ces infos s’affichent partout sur le site. Un champ vide ne s’affiche pas.', 'lnb-core' ) . '</p>';
	if ( isset( $_GET['enregistre'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple message après enregistrement.
		wp_admin_notice( esc_html__( 'Infos enregistrées : le site est à jour.', 'lnb-core' ), array( 'type' => 'success' ) );
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lnb_infos">';
	wp_nonce_field( 'lnb_infos', 'lnb_core_jeton' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( lnb_core_champs_infos() as $cle => [ $libelle, $type, $aide ] ) {
		printf(
			'<tr><th scope="row"><label for="lnb-%1$s">%2$s</label></th><td><input type="%3$s" id="lnb-%1$s" name="lnb_infos[%1$s]" value="%4$s" class="regular-text" aria-describedby="lnb-%1$s-aide"><p class="description" id="lnb-%1$s-aide">%5$s</p></td></tr>',
			esc_attr( $cle ),
			esc_html( $libelle ),
			esc_attr( $type ),
			esc_attr( lnb_core_info( $cle ) ),
			esc_html( $aide )
		);
	}
	echo '</tbody></table>';
	submit_button( __( 'Enregistrer', 'lnb-core' ) );
	echo '</form></div>';
}

/**
 * Enregistrement de l'écran.
 */
function lnb_core_enregistrer_infos(): void {
	if ( ! current_user_can( 'edit_others_pages' ) ) {
		wp_die( esc_html__( 'Vous n’avez pas le droit de modifier les infos de la ligue.', 'lnb-core' ), 403 );
	}
	check_admin_referer( 'lnb_infos', 'lnb_core_jeton' );
	$recues = isset( $_POST['lnb_infos'] ) && is_array( $_POST['lnb_infos'] ) ? wp_unslash( $_POST['lnb_infos'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nettoyé champ par champ ci-dessous.
	$infos  = array();
	foreach ( lnb_core_champs_infos() as $cle => $champ ) {
		$valeur        = isset( $recues[ $cle ] ) && is_string( $recues[ $cle ] ) ? trim( $recues[ $cle ] ) : '';
		$infos[ $cle ] = 'email' === $champ[1] ? sanitize_email( $valeur ) : esc_url_raw( $valeur, array( 'https', 'http' ) );
	}
	update_option( 'lnb_infos', $infos );
	delete_transient( 'lnb_calendrier_lu' );
	wp_safe_redirect( add_query_arg( 'enregistre', '1', admin_url( 'admin.php?page=lnb-infos' ) ) );
	exit;
}
add_action( 'admin_post_lnb_infos', 'lnb_core_enregistrer_infos' );
