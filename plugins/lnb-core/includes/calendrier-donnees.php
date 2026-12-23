<?php
/**
 * Données du calendrier carambole : le site les reçoit de l'outil de la commission, et les garde.
 *
 * « Publier », dans l'outil, envoie le calendrier public (les dates, sans rien d'affiché) à /wp-json/lnb/v1/calendrier.
 * L'envoi est signé par une clé commune, LNB_CALENDRIER_CLE, écrite dans wp-config.php. Un envoi refusé ou incomplet laisse
 * le calendrier précédent. Le site n'a ensuite plus besoin de l'outil : pages, agendas et prochaines dates en sont tirés.
 *
 * Tant que rien n'a été reçu, le site lit chaque heure le fichier calendar.json à l'adresse réglée dans « Infos de la
 * ligue », s'il y en a une. Format des données : docs/calendrier-dans-le-site.md.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le calendrier peut-il être reçu ? La clé fait au moins 32 caractères.
 */
function lnb_core_calendrier_cle(): string {
	return defined( 'LNB_CALENDRIER_CLE' ) && is_string( LNB_CALENDRIER_CLE ) && strlen( LNB_CALENDRIER_CLE ) >= 32 ? LNB_CALENDRIER_CLE : '';
}

/**
 * Saisons que le site peut montrer, la plus récente d'abord. Chaque saison publiée est gardée quand la suivante arrive.
 *
 * @return array<string, int> Saison (« 2026-2027 ») => heure du dernier envoi.
 */
function lnb_core_saisons(): array {
	static $saisons = null;
	if ( null === $saisons ) {
		$saisons = array_map( 'intval', (array) get_option( 'lnb_calendriers', array() ) );
		if ( ! $saisons ) {
			$lu      = lnb_core_calendrier_lu();
			$saisons = array_fill_keys( $lu ? array( $lu['season'] ) : array_keys( lnb_core_calendriers_exemple() ), 0 );
		}
		krsort( $saisons );
	}
	return $saisons;
}

/**
 * Saison affichée : celle de l'adresse (« ?saison=2025-2026 »), sinon la plus récente.
 */
function lnb_core_saison(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- simple lecture de l'adresse demandée, comparée aux saisons connues.
	$demande = isset( $_GET['saison'] ) && is_string( $_GET['saison'] ) ? $_GET['saison'] : '';
	return isset( lnb_core_saisons()[ $demande ] ) ? $demande : (string) array_key_first( lnb_core_saisons() );
}

/**
 * Le calendrier d'une saison : reçu de l'outil, sinon lu à son adresse, sinon un exemple dans l'aperçu ; vide sans rien.
 *
 * @param string $saison Saison, ou rien pour celle qui est affichée.
 * @return array<string, mixed>
 */
function lnb_core_calendrier( string $saison = '' ): array {
	static $calendriers = array();
	$saison = '' === $saison ? lnb_core_saison() : $saison;
	if ( ! isset( lnb_core_saisons()[ $saison ] ) ) {
		return array();
	}
	if ( ! isset( $calendriers[ $saison ] ) ) {
		$recu = get_option( 'lnb_calendrier_' . $saison );
		if ( ! is_array( $recu ) ) {
			$recu = lnb_core_calendrier_lu();
		}
		$calendriers[ $saison ] = $recu ? $recu : lnb_core_calendriers_exemple()[ $saison ] ?? array();
	}
	return $calendriers[ $saison ];
}

/**
 * Saisons inventées de l'aperçu (playground/apercu.php) ; aucune sur le vrai site.
 *
 * @return array<string, array<string, mixed>> Saison => données.
 */
function lnb_core_calendriers_exemple(): array {
	static $exemples = null;
	if ( null === $exemples ) {
		$exemples = array();
		/**
		 * Calendriers inventés de l'aperçu.
		 *
		 * @param array<int, array<string, mixed>> $exemples Données de chaque saison, au format de l'outil.
		 */
		foreach ( lnb_core_exemples() ? apply_filters( 'lnb_core_calendriers_exemple', array() ) : array() as $brut ) {
			$propre = lnb_core_calendrier_nettoyer( $brut );
			if ( $propre ) {
				$exemples[ $propre['season'] ] = array( 'exemple' => true ) + $propre;
			}
		}
	}
	return $exemples;
}

/**
 * Calendrier lu à l'adresse de l'outil, au plus une fois par heure, tant qu'il n'a rien envoyé.
 *
 * @return array<string, mixed>
 */
function lnb_core_calendrier_lu(): array {
	$adresse = lnb_core_info( 'adresse_calendrier' );
	if ( '' === $adresse ) {
		return array();
	}
	$lu = get_transient( 'lnb_calendrier_lu' );
	if ( is_array( $lu ) ) {
		return $lu;
	}
	$reponse = wp_remote_get( trailingslashit( $adresse ) . 'calendar.json', array( 'timeout' => 4 ) );
	$lu      = 200 === wp_remote_retrieve_response_code( $reponse )
		? lnb_core_calendrier_nettoyer( json_decode( wp_remote_retrieve_body( $reponse ), true ) ) ?? array()
		: array();
	if ( $lu ) {
		lnb_core_noter_lecture( 'calendrier' );
	}
	// Un calendrier muet est redemandé plus vite, sans ralentir chaque page.
	set_transient( 'lnb_calendrier_lu', $lu, $lu ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $lu;
}

/**
 * Ne garde que les champs connus, chacun avec son type ; null si le calendrier est incomplet.
 *
 * @param mixed $brut Données reçues.
 * @return array<string, mixed>|null
 */
function lnb_core_calendrier_nettoyer( $brut ): ?array {
	if ( ! is_array( $brut ) ) {
		return null;
	}
	$texte = static fn( $v ): string => is_scalar( $v ) ? sanitize_text_field( (string) $v ) : '';
	$liste = static fn( $v ): array => is_array( $v ) ? array_values( $v ) : array();
	$jour  = static fn( $v ): bool => is_string( $v ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/', $v, $j ) && checkdate( (int) $j[2], (int) $j[3], (int) $j[1] );
	// Des numéros de lignes d'une autre liste, qui doivent y exister.
	$rangs  = static fn( $v, int $nombre ): array => array_values( array_filter( $liste( $v ), static fn( $n ): bool => is_int( $n ) && $n >= 0 && $n < $nombre ) );
	$champs = static function ( array $ligne, array $noms ) use ( $texte ): array {
		$propre = array();
		foreach ( $noms as $nom ) {
			$propre[ $nom ] = $texte( $ligne[ $nom ] ?? '' );
		}
		return $propre;
	};

	$propre = $champs( $brut, array( 'season', 'zone', 'published_at' ) );
	$bruts  = array();
	foreach ( array( 'fixtures', 'official', 'clubs', 'players' ) as $cle ) {
		$bruts[ $cle ] = $liste( $brut[ $cle ] ?? array() );
		if ( array_filter( $bruts[ $cle ], static fn( $l ): bool => ! is_array( $l ) ) ) {
			return null;
		}
	}
	$dates   = count( $bruts['fixtures'] );
	$joueurs = count( $bruts['players'] );
	if ( ! $dates || ! preg_match( '/^\d{4}-\d{4}$/', $propre['season'] ) ) {
		return null;
	}

	foreach ( array( 'fixtures', 'official' ) as $cle ) {
		$propre[ $cle ] = array();
		foreach ( $bruts[ $cle ] as $l ) {
			if ( ! $jour( $l['start'] ?? null ) || ! $jour( $l['end'] ?? null ) || $l['end'] < $l['start'] ) {
				return null;
			}
			if ( ! empty( $l['cancelled'] ) ) {
				// L'outil écrit « Tour 2, annulé » : le nom reste celui du tour, pour garder l'adresse de sa fiche et sa place dans les agendas.
				foreach ( array( 'title', 'phase' ) as $nom ) {
					$l[ $nom ] = preg_replace( '/(^|\s*),\s*annulé$/u', '', $texte( $l[ $nom ] ?? '' ) );
				}
			}
			$propre[ $cle ][] = 'official' === $cle
				? $champs( $l, array( 'start', 'end', 'name', 'place', 'host', 'level', 'mode' ) )
				: $champs( $l, array( 'start', 'end', 'kind', 'mode', 'category', 'title', 'phase', 'level', 'competition', 'committee', 'host', 'table_size' ) ) + array(
					'pools'      => array_values( array_filter( $liste( $l['pools'] ?? array() ), 'is_int' ) ),
					'tables'     => (int) ( $l['tables'] ?? 0 ),
					'open'       => ! empty( $l['open'] ),
					'cancelled'  => ! empty( $l['cancelled'] ),
					'teams'      => array_map( $texte, $liste( $l['teams'] ?? array() ) ),
					'team_count' => (int) ( $l['team_count'] ?? 0 ),
					'convened'   => isset( $l['convened'] ) ? $rangs( $l['convened'], $joueurs ) : null,
				);
		}
	}
	foreach ( $bruts['clubs'] as $l ) {
		$propre['clubs'][] = array( 'id' => sanitize_title( $texte( $l['id'] ?? '' ) ) ) + $champs( $l, array( 'name', 'committee' ) );
	}
	foreach ( $bruts['players'] as $l ) {
		$propre['players'][] = array( 'id' => sanitize_title( $texte( $l['id'] ?? '' ) ) ) + $champs( $l, array( 'name', 'club' ) ) + array(
			'fixtures' => $rangs( $l['fixtures'] ?? array(), $dates ),
			'official' => $rangs( $l['official'] ?? array(), count( $bruts['official'] ) ),
		);
	}
	foreach ( is_array( $brut['entrants'] ?? null ) ? $brut['entrants'] : array() as $competition => $engages ) {
		$propre['entrants'][ $texte( $competition ) ] = $rangs( $engages, $joueurs );
	}
	return $propre + array(
		'clubs'    => array(),
		'players'  => array(),
		'entrants' => array(),
	);
}

/**
 * Adresse où l'outil envoie le calendrier : /wp-json/lnb/v1/calendrier.
 */
function lnb_core_route_calendrier(): void {
	register_rest_route(
		'lnb/v1',
		'/calendrier',
		array(
			'methods'             => 'POST',
			'permission_callback' => 'lnb_core_calendrier_signe',
			'callback'            => 'lnb_core_calendrier_recevoir',
		)
	);
}
add_action( 'rest_api_init', 'lnb_core_route_calendrier' );

/**
 * L'envoi vient-il de l'outil ? Sa signature couvre l'heure et tout le contenu : elle ne sert ni plus tard, ni pour
 * autre chose. « X-LNB-Signature » = HMAC-SHA256( clé, heure . "\n" . contenu ), l'heure Unix étant dans « X-LNB-Heure ».
 *
 * @param WP_REST_Request $demande Envoi.
 * @return true|WP_Error
 */
function lnb_core_calendrier_signe( WP_REST_Request $demande ) {
	$cle = lnb_core_calendrier_cle();
	if ( '' === $cle ) {
		return new WP_Error( 'lnb_sans_cle', __( 'Le site n’a pas encore de clé pour recevoir le calendrier (LNB_CALENDRIER_CLE).', 'lnb-core' ), array( 'status' => 503 ) );
	}
	$heure     = (string) $demande->get_header( 'x_lnb_heure' );
	$signature = hash_hmac( 'sha256', $heure . "\n" . $demande->get_body(), $cle );
	if ( ! ctype_digit( $heure ) || ! hash_equals( $signature, (string) $demande->get_header( 'x_lnb_signature' ) ) ) {
		return new WP_Error( 'lnb_signature', __( 'La clé de l’outil n’est pas celle du site.', 'lnb-core' ), array( 'status' => 403 ) );
	}
	if ( abs( time() - (int) $heure ) > 5 * MINUTE_IN_SECONDS ) {
		return new WP_Error( 'lnb_heure', __( 'L’heure de l’outil et celle du site sont trop différentes.', 'lnb-core' ), array( 'status' => 403 ) );
	}
	return true;
}

/**
 * Garde le calendrier reçu, s'il est complet et plus récent que le précédent de la même saison. Les autres saisons restent.
 *
 * @param WP_REST_Request $demande Envoi.
 * @return WP_REST_Response|WP_Error
 */
function lnb_core_calendrier_recevoir( WP_REST_Request $demande ) {
	$donnees = lnb_core_calendrier_nettoyer( json_decode( $demande->get_body(), true ) );
	if ( null === $donnees ) {
		return new WP_Error( 'lnb_incomplet', __( 'Le calendrier reçu est incomplet. Le précédent reste en ligne.', 'lnb-core' ), array( 'status' => 422 ) );
	}
	$heure  = (int) $demande->get_header( 'x_lnb_heure' );
	$saison = $donnees['season'];
	$recus  = (array) get_option( 'lnb_calendriers', array() );
	if ( $heure < (int) ( $recus[ $saison ] ?? 0 ) ) {
		return new WP_Error( 'lnb_ancien', __( 'Un calendrier plus récent est déjà en ligne.', 'lnb-core' ), array( 'status' => 409 ) );
	}
	update_option( 'lnb_calendrier_' . $saison, $donnees, false );
	$recus[ $saison ] = $heure;
	update_option( 'lnb_calendriers', $recus, false );
	if ( get_option( 'lnb_calendrier_' . $saison ) !== $donnees ) {
		return new WP_Error( 'lnb_ecriture', __( 'Le site n’a pas pu garder le calendrier. Le précédent reste en ligne.', 'lnb-core' ), array( 'status' => 500 ) );
	}
	lnb_core_noter_lecture( 'calendrier' );
	/**
	 * Un nouveau calendrier est en ligne : une extension de cache peut vider les pages qui l'affichent.
	 */
	do_action( 'lnb_core_calendrier_recu' );
	return new WP_REST_Response(
		array(
			'dates' => count( $donnees['fixtures'] ),
			'page'  => (string) get_permalink( 23 ),
		)
	);
}
