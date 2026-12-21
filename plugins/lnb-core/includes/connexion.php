<?php
/**
 * Connexion unique : le compte WordPress ouvre aussi l'outil de la commission sportive (OpenID Connect).
 *
 * L'extension « OpenID Connect Server » fait l'échange ; ce fichier lui déclare l'outil. WordPress dit qui est la
 * personne, l'outil garde ses droits : un compte WordPress inconnu de l'outil n'y entre pas.
 *
 * Rien ne se passe sans ces trois constantes dans wp-config.php : OIDC_PUBLIC_KEY, OIDC_PRIVATE_KEY et
 * LNB_OUTIL_SECRET (le même secret que LNB_WP_SECRET, côté outil), ni sans l'adresse de l'espace ligue
 * (« Infos de la ligue »). Détail dans docs/connexion-unique.md.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

const LNB_CORE_OUTIL = 'lnb-calendar';

/**
 * La connexion unique est-elle réglée ? Sans secret, l'outil ne serait pas authentifié : elle reste fermée.
 */
function lnb_core_connexion_reglee(): bool {
	return defined( 'LNB_OUTIL_SECRET' ) && is_string( LNB_OUTIL_SECRET ) && strlen( LNB_OUTIL_SECRET ) >= 32
		&& defined( 'OIDC_PUBLIC_KEY' ) && defined( 'OIDC_PRIVATE_KEY' )
		&& class_exists( 'OpenIDConnectServer\OpenIDConnectServer' )
		&& '' !== lnb_core_info( 'adresse_commission' );
}

/**
 * Déclare l'outil : une seule adresse de retour, celle de l'espace ligue.
 *
 * @param array<string, array<string, mixed>> $clients Services déjà déclarés.
 * @return array<string, array<string, mixed>>
 */
function lnb_core_declarer_outil( $clients ) {
	if ( lnb_core_connexion_reglee() ) {
		$clients[ LNB_CORE_OUTIL ] = array(
			'name'             => __( 'Espace ligue', 'lnb-core' ),
			'secret'           => LNB_OUTIL_SECRET,
			'redirect_uri'     => trailingslashit( lnb_core_info( 'adresse_commission' ) ) . 'api/session/wordpress/return',
			'grant_types'      => array( 'authorization_code' ),
			'scope'            => 'openid profile',
			'requires_consent' => false,
		);
	}
	return $clients;
}
add_filter( 'oidc_registered_clients', 'lnb_core_declarer_outil' );

/**
 * Ce que l'outil reçoit en plus : le numéro du compte, qui ne change jamais, et l'adresse e-mail.
 *
 * @param array<string, mixed> $infos  Infos transmises.
 * @param WP_User              $compte Compte connecté.
 * @return array<string, mixed>
 */
function lnb_core_infos_transmises( $infos, $compte ) {
	unset( $infos['picture'] ); // Adresse Gravatar, inutile à l'outil.
	$infos['lnb_id'] = (string) $compte->ID;
	$infos['email']  = $compte->user_email;
	// Montre « Modifier le site » dans le menu Compte de l'outil.
	$infos['lnb_site'] = user_can( $compte, 'edit_pages' );
	return $infos;
}
add_filter( 'oidc_user_claims', 'lnb_core_infos_transmises', 10, 2 );

/**
 * Tout compte peut se présenter à l'outil, qui décide. Avec le réglage de l'extension (« modifier des articles »),
 * un simple abonné tournerait en boucle entre deux pages, sans message.
 */
function lnb_core_droit_connexion(): string {
	return 'read';
}
add_filter( 'oidc_minimal_capability', 'lnb_core_droit_connexion' );

/**
 * Raccourci « Espace ligue » dans la barre d'administration : il ouvre l'outil, déjà connecté.
 *
 * @param WP_Admin_Bar $barre Barre d'administration.
 */
function lnb_core_barre_espace_ligue( WP_Admin_Bar $barre ): void {
	if ( ! lnb_core_connexion_reglee() ) {
		return;
	}
	$barre->add_node(
		array(
			'id'    => 'lnb-espace-ligue',
			'title' => esc_html__( 'Espace ligue', 'lnb-core' ),
			'href'  => esc_url( trailingslashit( lnb_core_info( 'adresse_commission' ) ) . 'api/session/wordpress' ),
		)
	);
}
add_action( 'admin_bar_menu', 'lnb_core_barre_espace_ligue', 80 );
