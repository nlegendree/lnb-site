<?php
/**
 * Prochaines dates de la ligue, lues dans le calendrier public (fichier calendar.json de l'outil).
 *
 * Le site ne garde aucune date : il lit le calendrier au plus une fois par heure. S'il ne répond pas, rien ne
 * s'affiche, et les liens vers le calendrier restent.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse du calendrier public, avec une vue déjà choisie (?m=libre, ?d=f12, ?v=club&h=club-rouen).
 *
 * @param array<string, string> $vue Paramètres du calendrier.
 */
function lnb_core_adresse_calendrier( array $vue = array() ): string {
	$adresse = lnb_core_info( 'adresse_calendrier' );
	return '' === $adresse ? '' : add_query_arg( array_map( 'rawurlencode', $vue ), trailingslashit( $adresse ) );
}

/**
 * Lignes du calendrier, ou un tableau vide.
 *
 * @return array<int, array<string, mixed>>
 */
function lnb_core_lignes_calendrier(): array {
	$adresse = lnb_core_info( 'adresse_calendrier' );
	if ( '' === $adresse ) {
		return array();
	}
	$lignes = get_transient( 'lnb_calendrier' );
	if ( is_array( $lignes ) ) {
		return $lignes;
	}
	$lignes  = array();
	$reponse = wp_remote_get( trailingslashit( $adresse ) . 'calendar.json', array( 'timeout' => 4 ) );
	if ( 200 === wp_remote_retrieve_response_code( $reponse ) ) {
		$donnees = json_decode( wp_remote_retrieve_body( $reponse ), true );
		foreach ( is_array( $donnees['fixtures'] ?? null ) ? $donnees['fixtures'] : array() as $rang => $ligne ) {
			if ( is_array( $ligne ) && preg_match( '/^\d{4}-\d\d-\d\d$/', (string) ( $ligne['start'] ?? '' ) ) ) {
				$lignes[] = array( 'rang' => (int) $rang ) + array_map(
					static fn( $valeur ): string => is_scalar( $valeur ) ? (string) $valeur : '',
					array_intersect_key( $ligne, array_flip( array( 'start', 'end', 'mode', 'title', 'host', 'level' ) ) )
				);
			}
		}
	}
	// Un calendrier muet est redemandé plus vite, sans ralentir chaque page.
	set_transient( 'lnb_calendrier', $lignes, $lignes ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $lignes;
}

/**
 * Prochaines dates, dans l'ordre.
 *
 * @param int    $nombre Nombre de lignes.
 * @param string $mode   Mode de jeu (« Libre »), ou tous.
 * @param string $lieu   Ville du club recevant, ou toutes.
 * @return array<int, array<string, mixed>>
 */
function lnb_core_prochaines_dates( int $nombre, string $mode = '', string $lieu = '' ): array {
	$aujourdhui = wp_date( 'Y-m-d' );
	$lignes     = array_filter(
		lnb_core_lignes_calendrier(),
		static fn( array $l ): bool => ( ( $l['end'] ?? '' ) ? $l['end'] : $l['start'] ) >= $aujourdhui
			&& ( '' === $mode || sanitize_title( $mode ) === sanitize_title( $l['mode'] ?? '' ) )
			&& ( '' === $lieu || sanitize_title( $lieu ) === sanitize_title( $l['host'] ?? '' ) )
	);
	usort( $lignes, static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] ) );
	return array_slice( $lignes, 0, $nombre );
}

/**
 * Dates inventées, pour la page Design system seulement.
 *
 * @return array<int, array<string, mixed>>
 */
function lnb_core_dates_exemple(): array {
	$exemples = array(
		array( 6, 6, 'Libre', 'R1, Tour 2', 'Ville A' ),
		array( 7, 7, '3 Bandes', 'Équipes F1, Journée 3', 'Ville B' ),
		array( 20, 21, 'Cadre', 'N3, Finale de ligue', 'Ville C' ),
	);
	return array_map(
		static fn( array $e ): array => array(
			'start' => wp_date( 'Y-m-d', time() + $e[0] * DAY_IN_SECONDS ),
			'end'   => wp_date( 'Y-m-d', time() + $e[1] * DAY_IN_SECONDS ),
			'mode'  => $e[2],
			'title' => $e[3],
			'host'  => $e[4],
		),
		$exemples
	);
}
