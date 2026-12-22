<?php
/**
 * Tournois de snooker de la ligue, lus sur sa page CueScore : la vue « Snooker » de la page Calendrier.
 *
 * L'agenda Google de la page Snooker est lui-même une copie de CueScore : on lit la source. Une seule page est demandée
 * par heure (CueScore demande d'espacer les lectures) : la liste des tournois toutes les six heures, sinon la fiche du
 * prochain tournoi qui n'a pas été relue depuis deux jours, pour son club. Seuls le nom, les jours, le club et l'adresse
 * d'un tournoi sont gardés, jamais les joueurs. Une lecture ratée laisse la liste précédente.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

const LNB_CORE_CUESCORE = 'https://cuescore.com/normandie';

/**
 * Tournois de snooker dans la page CueScore de la ligue, partie « Tournament calendar ».
 *
 * @param string $html Page.
 * @return array<int, array{nom: string, debut: string, fin: string, url: string}> Par numéro CueScore.
 */
function lnb_core_snooker_lire_liste( string $html ): array {
	$tournois = array();
	foreach ( array_slice( explode( 'data-date="', (string) strstr( $html, 'id="calendar"' ) ), 1 ) as $morceau ) {
		$jour = substr( $morceau, 0, 10 );
		if ( ! preg_match( '/^\d{4}-\d\d-\d\d$/', $jour ) ) {
			continue;
		}
		preg_match_all( '~<a href="(?:https:)?//cuescore\.com/tournament/([^"/]+)/(\d+)"[^>]*>([^<]+)</a>~', $morceau, $liens, PREG_SET_ORDER );
		foreach ( $liens as [ , $adresse, $numero, $nom ] ) {
			$nom = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( $nom, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
			if ( false === stripos( $nom, 'snooker' ) ) {
				continue;
			}
			// Un tournoi sur deux jours est écrit à chaque jour.
			$tournois[ (int) $numero ] = array(
				'nom'   => $nom,
				'debut' => min( $jour, $tournois[ (int) $numero ]['debut'] ?? $jour ),
				'fin'   => max( $jour, $tournois[ (int) $numero ]['fin'] ?? $jour ),
				'url'   => 'https://cuescore.com/tournament/' . $adresse . '/' . $numero,
			);
		}
	}
	return $tournois;
}

/**
 * Club qui reçoit, dans la fiche d'un tournoi ; vide s'il n'est pas donné.
 *
 * @param string $html Fiche.
 */
function lnb_core_snooker_lire_club( string $html ): string {
	return preg_match( '/"location"\s*:\s*\{[^{}]*?"name"\s*:\s*("(?:[^"\\\\]|\\\\.)*")/', $html, $nom )
		? trim( html_entity_decode( (string) json_decode( $nom[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) )
		: '';
}

/**
 * Le nom d'un tournoi en deux parties, comme les autres dates : « SNOOKER - Régional Normandie 26-27 - DIVISION 1 - TR 4 »
 * devient « Régional Division 1 » et « TR 4 ».
 *
 * @param string $nom Nom sur CueScore.
 * @return array{0: string, 1: string, 2: bool} Compétition, phase, annulé.
 */
function lnb_core_snooker_nom( string $nom ): array {
	$annule  = (bool) preg_match( '/\bannul/iu', $nom );
	$nom     = (string) preg_replace( array( '/\s*\b\d\d-\d\d\b/u', '/(?<!\bde)\s+Normandie\b/iu' ), '', $nom );
	$parties = array();
	foreach ( explode( ' - ', $nom ) as $partie ) {
		$partie = trim( $partie, " \t-" );
		if ( '' !== $partie && ! preg_match( '/^(snooker|annul\S*)$/iu', $partie ) ) {
			$parties[] = str_replace( array( 'DIVISION', 'Tournoi Qualificatif Régional' ), array( 'Division', 'Tournoi qualificatif régional' ), $partie );
		}
	}
	$phase = count( $parties ) > 1 ? (string) array_pop( $parties ) : '';
	return array( implode( ' ', $parties ), $phase, $annule );
}

/**
 * Tournois gardés ; avant la première lecture, ceux relevés à la livraison (donnees/tournois-snooker.json).
 *
 * @return array{lu: int, tournois: array<int, array<string, mixed>>}
 */
function lnb_core_snooker_tournois(): array {
	$gardes = get_option( 'lnb_snooker' );
	if ( ! is_array( $gardes ) || ! isset( $gardes['lu'], $gardes['tournois'] ) ) {
		$gardes = array(
			'lu'       => 0,
			'tournois' => (array) wp_json_file_decode( LNB_CORE_DIR . 'donnees/tournois-snooker.json', array( 'associative' => true ) ),
		);
	}
	return $gardes;
}

/**
 * Une page de CueScore, ou rien.
 *
 * @param string $url Adresse.
 */
function lnb_core_snooker_page( string $url ): string {
	$reponse = wp_safe_remote_get( $url, array( 'timeout' => 10 ) );
	return 200 === wp_remote_retrieve_response_code( $reponse ) ? wp_remote_retrieve_body( $reponse ) : '';
}

/**
 * Relit une page : la liste, ou une fiche.
 */
function lnb_core_snooker_relever(): void {
	$gardes = lnb_core_snooker_tournois();
	if ( $gardes['lu'] < time() - 6 * HOUR_IN_SECONDS ) {
		// La saison porte l'année où elle commence.
		$saison = (int) wp_date( 'Y' ) - ( (int) wp_date( 'n' ) < 8 ? 1 : 0 );
		$liste  = lnb_core_snooker_lire_liste( lnb_core_snooker_page( add_query_arg( 'season', $saison, LNB_CORE_CUESCORE ) ) );
		if ( ! $liste ) {
			return;
		}
		foreach ( $liste as $numero => $tournoi ) {
			$liste[ $numero ] += array_intersect_key( $gardes['tournois'][ $numero ] ?? array(), array_flip( array( 'club', 'fiche' ) ) );
		}
		update_option(
			'lnb_snooker',
			array(
				'lu'       => time(),
				'tournois' => $liste,
			),
			false
		);
		lnb_core_noter_lecture( 'snooker' );
		return;
	}
	foreach ( $gardes['tournois'] as $numero => $tournoi ) {
		if ( $tournoi['fin'] >= wp_date( 'Y-m-d' ) && ( $tournoi['fiche'] ?? 0 ) < time() - 2 * DAY_IN_SECONDS ) {
			$club = lnb_core_snooker_lire_club( lnb_core_snooker_page( $tournoi['url'] ) );
			if ( '' !== $club ) {
				$gardes['tournois'][ $numero ]['club'] = $club;
			}
			$gardes['tournois'][ $numero ]['fiche'] = time();
			update_option( 'lnb_snooker', $gardes, false );
			return;
		}
	}
}
add_action( 'lnb_core_snooker', 'lnb_core_snooker_relever' );

/**
 * Une lecture par heure.
 */
function lnb_core_snooker_planifier(): void {
	if ( ! wp_next_scheduled( 'lnb_core_snooker' ) ) {
		wp_schedule_event( time(), 'hourly', 'lnb_core_snooker' );
	}
}
add_action( 'init', 'lnb_core_snooker_planifier' );

/**
 * Tournois à venir, dans l'ordre, au format des lignes du calendrier (lnb_core_ligne_tour()).
 *
 * @return array<int, array<string, string>>
 */
function lnb_core_snooker_prochains(): array {
	$aujourdhui = wp_date( 'Y-m-d' );
	$lignes     = array();
	foreach ( lnb_core_snooker_tournois()['tournois'] as $tournoi ) {
		if ( $tournoi['fin'] < $aujourdhui ) {
			continue;
		}
		[ $competition, $phase, $annule ] = lnb_core_snooker_nom( $tournoi['nom'] );
		$lignes[]                         = array(
			'start'    => $tournoi['debut'],
			'end'      => $tournoi['fin'],
			'category' => $competition,
			'phase'    => $phase,
			'host'     => $tournoi['club'] ?? '',
			'poules'   => $annule ? __( 'Annulé', 'lnb-core' ) : '',
			'url'      => $tournoi['url'],
		);
	}
	usort( $lignes, static fn( array $a, array $b ): int => array( $a['start'], $a['category'], $a['phase'] ) <=> array( $b['start'], $b['category'], $b['phase'] ) );
	return $lignes;
}

/* Page Calendrier : deux vues, chacune à son adresse ----------------------------------------------------------- */

/**
 * Adresse de la vue « Snooker » : /calendrier/snooker/, ou un paramètre quand les adresses ne sont pas réécrites.
 */
function lnb_core_adresse_snooker(): string {
	$page = (string) get_permalink( 23 );
	return str_contains( $page, '?' ) ? add_query_arg( 'lnb_vue', 'snooker', $page ) : trailingslashit( $page ) . 'snooker/';
}

/**
 * Reconnaît cette adresse, sans page à créer dans WordPress.
 *
 * @param WP $wp Demande en cours.
 */
function lnb_core_snooker_demande( WP $wp ): void {
	if ( 'publish' === get_post_status( 23 ) && get_page_uri( 23 ) . '/snooker' === trim( (string) $wp->request, '/' ) ) {
		$wp->query_vars = array(
			'page_id' => 23,
			'lnb_vue' => 'snooker',
		);
	}
}
add_action( 'parse_request', 'lnb_core_snooker_demande' );
add_filter( 'query_vars', static fn( array $vars ): array => array_merge( $vars, array( 'lnb_vue' ) ) );

/**
 * La vue « Snooker » est-elle demandée ?
 */
function lnb_core_vue_snooker(): bool {
	return is_page( 23 ) && 'snooker' === get_query_var( 'lnb_vue' );
}

// Sans cela, WordPress ramène /calendrier/snooker/ à /calendrier/, et les moteurs de recherche ne voient qu'une page.
add_filter( 'redirect_canonical', static fn( $adresse ) => lnb_core_vue_snooker() ? false : $adresse );
add_filter( 'get_canonical_url', static fn( $adresse ) => lnb_core_vue_snooker() ? lnb_core_adresse_snooker() : $adresse );
add_filter(
	'document_title_parts',
	static function ( array $titre ): array {
		if ( lnb_core_vue_snooker() ) {
			$titre['title'] = __( 'Calendrier du snooker', 'lnb-core' );
		}
		return $titre;
	}
);
// Le texte de la page suit les tournois de snooker ; sous les dates de carambole, il ne serait pas vu.
add_filter( 'render_block_core/post-content', static fn( $html ) => is_page( 23 ) && ! lnb_core_vue_snooker() ? '' : $html );

/**
 * Choix « Carambole / Snooker », en haut de la page : deux liens, sans JavaScript.
 *
 * @param bool $snooker Vue affichée.
 */
function lnb_core_choix_billard( bool $snooker ): string {
	$vues = array(
		array( (string) get_permalink( 23 ), __( 'Carambole', 'lnb-core' ), ! $snooker ),
		array( lnb_core_adresse_snooker(), __( 'Snooker', 'lnb-core' ), $snooker ),
	);
	$html = '';
	foreach ( $vues as [ $url, $libelle, $actif ] ) {
		$html .= '<a href="' . esc_url( $url ) . '"' . ( $actif ? ' aria-current="page"' : '' ) . '>' . esc_html( $libelle ) . '</a>';
	}
	return '<div class="lnb-choix-bande"><nav class="lnb-colonne" aria-label="' . esc_attr__( 'Type de billard', 'lnb-core' ) . '"><div class="lnb-choix">' . $html . '</div></nav></div>';
}

/**
 * Vue « Snooker » : les prochains tournois, dans le style du calendrier. Chaque ligne ouvre le tournoi sur CueScore.
 */
function lnb_core_bloc_snooker(): string {
	$tournois = lnb_core_snooker_prochains();
	return lnb_core_bande(
		'lnb-snooker',
		'page',
		__( 'Prochains tournois', 'lnb-core' ),
		lnb_core_bouton( LNB_CORE_CUESCORE, __( 'S’inscrire sur CueScore', 'lnb-core' ), true ),
		$tournois
			? lnb_core_jours_de_tours( $tournois, array( __( 'Compétition', 'lnb-core' ), __( 'Phase', 'lnb-core' ), __( 'Club recevant', 'lnb-core' ) ) )
			: '<p>' . esc_html__( 'Aucun tournoi annoncé pour le moment.', 'lnb-core' ) . '</p>'
	);
}
