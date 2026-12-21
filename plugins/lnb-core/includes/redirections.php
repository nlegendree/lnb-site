<?php
/**
 * Anciennes adresses du site : elles mènent (301) à la page qui les remplace.
 *
 * Mêmes listes que tools/export/adresses.json. Les pages gardées ont le même ID : WordPress retrouve seul
 * leurs adresses en ?page_id=. Restent les pages retirées et les chemins qui ont changé.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages retirées : ID retiré => ID de la page qui la remplace.
 *
 * @return array<int, int>
 */
function lnb_core_pages_retirees(): array {
	return array(
		44   => 23,
		46   => 13,
		777  => 69,
		17   => 23,
		384  => 23,
		15   => 23,
		19   => 23,
		21   => 13,
		25   => 13,
		50   => 13,
		75   => 69,
		77   => 69,
		79   => 69,
		81   => 71,
		83   => 71,
		2285 => 52,
		2341 => 52,
	);
}

/**
 * Anciens chemins => ID de la page qui y répond maintenant.
 *
 * @return array<string, int>
 */
function lnb_core_anciens_chemins(): array {
	return array(
		'carambole'                               => 23,
		'billards-a-poches'                       => 13,
		'ligue/aide-aux-clubs'                    => 69,
		'ligue/liste-des-clubs'                   => 13,
		'calendrier-3'                            => 23,
		'carambole/calendrier-2'                  => 23,
		'blackball/calendrier'                    => 23,
		'carambole/resultats'                     => 23,
		'carambole/inscriptions-aux-championnats' => 23,
		'carambole/stages'                        => 546,
		'blackball'                               => 13,
		'blackball/resultats-3'                   => 13,
		'americain'                               => 13,
		'americain/resultats-2'                   => 13,
		'snooker/calendrier-des-competitions'     => 52,
		'snooker/galerie-photos'                  => 52,
		'documents'                               => 69,
		'documents/comptes-rendus'                => 69,
		'documents/feuilles-de-match'             => 69,
		'documents/divers'                        => 69,
		'documents/aide-aux-clubs'                => 69,
		'galeries'                                => 71,
		'galeries/photos'                         => 71,
		'galeries/videos'                         => 71,
	);
}

/**
 * Redirige avant que WordPress ne devine une autre page (redirect_canonical, priorité 10).
 */
function lnb_core_rediriger(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse demandée.
	$demande = isset( $_GET['page_id'] ) ? absint( $_GET['page_id'] ) : ( isset( $_GET['p'] ) ? absint( $_GET['p'] ) : 0 );
	// phpcs:enable
	$cible = lnb_core_pages_retirees()[ $demande ] ?? 0;
	if ( ! $cible ) {
		global $wp;
		$cible = lnb_core_anciens_chemins()[ trim( (string) $wp->request, '/' ) ] ?? 0;
	}
	if ( $cible && 'publish' === get_post_status( $cible ) && get_queried_object_id() !== $cible ) {
		wp_safe_redirect( get_permalink( $cible ), 301, 'LNB Core' );
		exit;
	}
}
add_action( 'template_redirect', 'lnb_core_rediriger', 1 );
