<?php
/**
 * Calendrier de la ligue : le calendrier public dans la page Calendrier, et ses prochaines dates sur les autres pages
 * (fichier calendar.json de l'outil).
 *
 * Le site ne garde aucune date : il lit le calendrier au plus une fois par heure. S'il ne répond pas, rien ne
 * s'affiche, et les liens vers le calendrier restent.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Page Calendrier du site quand le calendrier s'y affiche ; vide s'il ne répond pas : les liens mènent alors à
 * l'adresse de l'outil.
 */
function lnb_core_page_calendrier(): string {
	return 'publish' === get_post_status( 23 ) && lnb_core_lignes_calendrier() ? (string) get_permalink( 23 ) : '';
}

/**
 * Adresse du calendrier, avec une vue déjà choisie : dans la page du site (/calendrier/#v=club&h=club-rouen), sinon dans
 * l'outil (?v=club&h=club-rouen).
 *
 * @param array<string, string> $vue Paramètres du calendrier.
 */
function lnb_core_adresse_calendrier( array $vue = array() ): string {
	$page = lnb_core_page_calendrier();
	if ( '' !== $page ) {
		return $page . ( $vue ? '#' . http_build_query( $vue ) : '' );
	}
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
					array_intersect_key( $ligne, array_flip( array( 'start', 'end', 'kind', 'mode', 'title', 'category', 'phase', 'committee', 'host' ) ) )
				) + array( 'poules' => is_array( $ligne['pools'] ?? null ) ? count( $ligne['pools'] ) : 0 );
			}
		}
		$recherche = static fn( string $cle, array $champs ): array => array_values(
			array_filter(
				array_map(
					static fn( $r ): array => is_array( $r ) ? array_filter( array_map( static fn( $v ): string => is_string( $v ) ? $v : '', array_intersect_key( $r, array_flip( $champs ) ) ) ) : array(),
					is_array( $donnees[ $cle ] ?? null ) ? $donnees[ $cle ] : array()
				),
				static fn( array $r ): bool => isset( $r['id'], $r['name'] )
			)
		);
		set_transient( 'lnb_calendrier_clubs', $recherche( 'clubs', array( 'id', 'name' ) ), DAY_IN_SECONDS );
		set_transient( 'lnb_calendrier_joueurs', $recherche( 'players', array( 'id', 'name', 'club' ) ), DAY_IN_SECONDS );
	}
	if ( $lignes ) {
		lnb_core_noter_lecture( 'calendrier' );
	}
	// Un calendrier muet est redemandé plus vite, sans ralentir chaque page.
	set_transient( 'lnb_calendrier', $lignes, $lignes ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $lignes;
}

/**
 * Clubs ou joueurs du calendrier : id, name (et club pour un joueur).
 *
 * @param string $quoi « clubs » ou « joueurs ».
 * @return array<int, array<string, string>>
 */
function lnb_core_liste_calendrier( string $quoi ): array {
	lnb_core_lignes_calendrier();
	$liste = get_transient( 'lnb_calendrier_' . $quoi );
	return is_array( $liste ) ? $liste : array();
}

/**
 * Un club du site dans le calendrier : la ligue y écrit les villes en plus court (« St Nicolas », « Cormelles »).
 *
 * @param string $ville Ville de la fiche.
 * @return array{id: string, name: string}|null
 */
function lnb_core_club_calendrier( string $ville ): ?array {
	$simple = static fn( string $nom ): string => (string) preg_replace( '/^st-/', 'saint-', sanitize_title( $nom ) );
	// Le club de La Hague joue à Urville-Nacqueville.
	$cherche = array( 'la-hague' => 'urville' )[ $simple( $ville ) ] ?? $simple( $ville );
	foreach ( lnb_core_liste_calendrier( 'clubs' ) as $club ) {
		$nom = $simple( $club['name'] );
		if ( $nom === $cherche || str_starts_with( $cherche, $nom . '-' ) ) {
			return $club;
		}
	}
	return null;
}

/**
 * Prochaines dates, dans l'ordre, chacune avec le nom de ses poules (« 2 poules : A et B »).
 *
 * @param int    $nombre Nombre de lignes.
 * @param string $mode   Mode de jeu (« Libre »), ou tous.
 * @param string $club   Club recevant, comme l'écrit le calendrier, ou tous.
 * @return array<int, array<string, mixed>>
 */
function lnb_core_prochaines_dates( int $nombre, string $mode = '', string $club = '' ): array {
	$aujourdhui = wp_date( 'Y-m-d' );
	$premiere   = array();
	$lignes     = array();
	foreach ( lnb_core_lignes_calendrier() as $l ) {
		// Les poules d'un même tour se suivent d'un club à l'autre : A à Bernay, B à La Saussaye.
		$tour              = implode( '|', array( $l['start'], $l['mode'] ?? '', $l['title'] ?? '' ) );
		$l['poules']       = lnb_core_noms_des_poules( $l['poules'], $premiere[ $tour ] ?? 0, $rang );
		$premiere[ $tour ] = $rang;
		if ( ( empty( $l['end'] ) ? $l['start'] : $l['end'] ) >= $aujourdhui
			&& ( '' === $mode || sanitize_title( $mode ) === sanitize_title( $l['mode'] ?? '' ) )
			&& ( '' === $club || $club === ( $l['host'] ?? '' ) ) ) {
			$lignes[] = $l;
		}
	}
	usort( $lignes, static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] ) );
	return array_slice( $lignes, 0, $nombre );
}

/**
 * « 1 poule : B », « 2 poules : A et B », ou rien.
 *
 * @param int      $nombre  Nombre de poules.
 * @param int      $debut   Rang de la première (0 pour A).
 * @param int|null $suivant Rang de la suivante, pour le club d'après.
 */
function lnb_core_noms_des_poules( int $nombre, int $debut, ?int &$suivant = null ): string {
	$suivant = $debut + $nombre;
	$noms    = array_slice( range( 'A', 'Z' ), $debut, $nombre );
	if ( ! $nombre || count( $noms ) !== $nombre ) {
		return '';
	}
	$dernier = (string) array_pop( $noms );
	/* translators: 1: nombre de poules, 2: leurs noms. */
	return sprintf( _n( '%1$d poule : %2$s', '%1$d poules : %2$s', $nombre, 'lnb-core' ), $nombre, $noms ? implode( ', ', $noms ) . ' ' . __( 'et', 'lnb-core' ) . ' ' . $dernier : $dernier );
}

/**
 * Dates inventées, pour l'aperçu et la page Design system.
 *
 * @return array<int, array<string, mixed>>
 */
function lnb_core_dates_exemple(): array {
	$exemples = array(
		array( 0, 0, 'Libre', 'R1', 'Tour 2', '', 'Ville A', '1 poule : A' ),
		array( 0, 0, 'Libre', 'R1', 'Tour 2', '', 'Ville B', '1 poule : B' ),
		array( 0, 0, 'Libre', 'R2', 'Tour 2', 'Eure', 'Ville C', '2 poules : A et B' ),
		array( 6, 6, '3 Bandes', 'N2', 'Journée 3', '', 'Ville D', '3 poules : A, B et C' ),
		array( 13, 14, 'Cadre', 'N3', 'Finale de ligue', '', 'Ville E', '' ),
	);
	// À partir d'un dimanche, comme les vrais tours.
	$dimanche = time() + ( 14 - (int) wp_date( 'w' ) ) * DAY_IN_SECONDS;
	return array_map(
		static fn( array $e ): array => array(
			'start'     => wp_date( 'Y-m-d', $dimanche + $e[0] * DAY_IN_SECONDS ),
			'end'       => wp_date( 'Y-m-d', $dimanche + $e[1] * DAY_IN_SECONDS ),
			'mode'      => $e[2],
			'category'  => $e[3],
			'phase'     => $e[4],
			'committee' => $e[5],
			'host'      => $e[6],
			'poules'    => $e[7],
		),
		$exemples
	);
}

/**
 * Joueurs du calendrier public, pour la recherche « Trouver mes dates » : /wp-json/lnb/v1/joueurs.
 */
function lnb_core_route_joueurs(): void {
	register_rest_route(
		'lnb/v1',
		'/joueurs',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function (): WP_REST_Response {
				$joueurs = lnb_core_liste_calendrier( 'joueurs' );
				if ( ! $joueurs && lnb_core_exemples() ) {
					$joueurs = array_map(
						static fn( string $n ): array => array(
							'id'   => '',
							'name' => 'Exemple ' . $n,
							'club' => 'Ville ' . $n,
						),
						range( 'A', 'E' )
					);
				}
				$reponse = new WP_REST_Response( $joueurs );
				$reponse->header( 'Cache-Control', 'public, max-age=3600' );
				return $reponse;
			},
		)
	);
}
add_action( 'rest_api_init', 'lnb_core_route_joueurs' );

/* Affichage --------------------------------------------------------------------------------------------------- */

/**
 * Bloc « Prochaines dates » : les tours sous une barre par jour, comme dans le calendrier.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_dates( array $attributs ): string {
	$dates   = $attributs['exemple'] ? array() : lnb_core_prochaines_dates( max( 1, (int) $attributs['nombre'] ), (string) $attributs['mode'] );
	$exemple = ! $dates && ( $attributs['exemple'] || lnb_core_exemples() );
	$dates   = $exemple ? lnb_core_dates_exemple() : $dates;
	if ( ! $dates ) {
		return '';
	}
	$html       = lnb_core_jours_de_tours( $dates, array( __( 'Mode de jeu', 'lnb-core' ), __( 'Catégorie', 'lnb-core' ), __( 'Phase', 'lnb-core' ), __( 'Club recevant', 'lnb-core' ), __( 'Poules', 'lnb-core' ) ) );
	$calendrier = is_page( 23 ) ? '' : lnb_core_adresse_calendrier();
	return lnb_core_bande(
		'wp-block-lnb-prochaines-dates',
		'blanc',
		(string) $attributs['titre'],
		'' === $calendrier || $attributs['exemple'] ? '' : lnb_core_bouton( $calendrier, __( 'Tout le calendrier', 'lnb-core' ), false, 'calendrier' ),
		( $exemple ? lnb_core_mention_exemple() : '' ) . $html
	);
}

/**
 * Tours rangés sous une barre par jour, avec les titres des colonnes sous la première.
 *
 * @param array<int, array<string, mixed>> $dates    Tours, dans l'ordre.
 * @param string[]                         $colonnes Titres des colonnes.
 */
function lnb_core_jours_de_tours( array $dates, array $colonnes ): string {
	$jours = array();
	foreach ( $dates as $date ) {
		$jours[ $date['start'] . '|' . ( $date['end'] ?? '' ) ][] = $date;
	}
	$tete = '<div class="lnb-tours-tete" aria-hidden="true"><span>' . implode( '</span><span>', array_map( 'esc_html', $colonnes ) ) . '</span></div>';
	$html = '';
	foreach ( $jours as $tours ) {
		$html .= '<h3 class="lnb-jour">' . esc_html( lnb_core_jour( $tours[0]['start'], $tours[0]['end'] ?? '' ) ) . '</h3>' . $tete
			. '<ul class="lnb-tours">' . implode( '', array_map( 'lnb_core_ligne_tour', $tours ) ) . '</ul>';
		$tete  = '';
	}
	return $html;
}

/**
 * Bloc « Calendrier de la ligue » : le calendrier public dans la page (assets/js/calendrier.js du thème). S'il ne répond
 * pas, ou sans JavaScript : les prochaines dates connues et le lien vers l'outil. Au-dessus, le choix
 * « Carambole / Snooker » (includes/snooker.php).
 */
function lnb_core_bloc_calendrier(): string {
	$choix = lnb_core_choix_billard( lnb_core_vue_snooker() );
	if ( lnb_core_vue_snooker() ) {
		return $choix . lnb_core_bloc_snooker();
	}
	$adresse = lnb_core_info( 'adresse_calendrier' );
	if ( '' === $adresse ) {
		return $choix;
	}
	$repli = '<div class="lnb-calendrier-repli"><div class="lnb-colonne"><div class="wp-block-buttons">' . lnb_core_bouton( trailingslashit( $adresse ), __( 'Ouvrir le calendrier', 'lnb-core' ), true, 'calendrier' ) . '</div></div>'
		. lnb_core_bloc_dates(
			array(
				'titre'   => __( 'Prochaines dates', 'lnb-core' ),
				'nombre'  => 12,
				'mode'    => '',
				'exemple' => false,
			)
		) . '</div>';
	if ( '' === lnb_core_page_calendrier() ) {
		return $choix . '<div class="wp-block-lnb-calendrier">' . $repli . '</div>';
	}
	return $choix . '<div class="wp-block-lnb-calendrier" data-lnb-calendrier="' . esc_url( trailingslashit( $adresse ) ) . '">'
		. '<p class="lnb-calendrier-attente lnb-colonne" role="status">' . esc_html__( 'Chargement du calendrier…', 'lnb-core' ) . '</p>'
		. '<div class="lnb-barre-filtre" hidden><button type="button" class="wp-element-button">' . lnb_core_icone( 'filtre' ) . esc_html__( 'Filtrer', 'lnb-core' ) . '<span></span></button></div>'
		. $repli . '</div>';
}

/**
 * « Dimanche 3 janvier », « 9 au 10 janvier ».
 *
 * @param string $debut Premier jour (AAAA-MM-JJ).
 * @param string $fin   Dernier jour, ou rien.
 */
function lnb_core_jour( string $debut, string $fin ): string {
	$utc = new DateTimeZone( 'UTC' );
	$d   = (int) strtotime( $debut . ' 12:00 UTC' );
	$f   = (int) strtotime( ( '' === $fin ? $debut : $fin ) . ' 12:00 UTC' );
	if ( $d === $f ) {
		return ucfirst( (string) wp_date( 'l j F', $d, $utc ) );
	}
	$premier = wp_date( wp_date( 'm', $d, $utc ) === wp_date( 'm', $f, $utc ) ? 'l j' : 'l j F', $d, $utc );
	/* translators: 1: premier jour, 2: dernier jour. */
	return ucfirst( sprintf( __( '%1$s au %2$s', 'lnb-core' ), $premier, wp_date( 'l j F', $f, $utc ) ) );
}

/**
 * « janv. », « févr. » : les abréviations de WordPress n'ont ni point ni minuscule partout.
 *
 * @param int $jour Jour, à midi UTC.
 */
function lnb_core_mois_court( int $jour ): string {
	return array( 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' )[ (int) gmdate( 'n', $jour ) - 1 ];
}

/**
 * Ligne d'un tour : toute la ligne mène à sa fiche dans le calendrier, ou à une adresse à elle (« url »).
 *
 * @param array<string, mixed> $tour      Tour.
 * @param bool                 $avec_jour Avec le jour à gauche (fiche d'un club) plutôt que sous une barre de jour.
 */
function lnb_core_ligne_tour( array $tour, bool $avec_jour = false ): string {
	$equipe    = 'E' === ( $tour['kind'] ?? '' );
	$categorie = $equipe ? trim( __( 'Équipes', 'lnb-core' ) . ' ' . ( $tour['category'] ?? '' ) ) : ( $tour['category'] ?? '' );
	$phase     = $tour['phase'] ?? '';
	if ( '' === $categorie . $phase ) {
		$phase = $tour['title'] ?? '';
	}
	$comite = $tour['committee'] ?? '';
	$jour   = '';
	if ( $avec_jour ) {
		$d    = (int) strtotime( $tour['start'] . ' 12:00 UTC' );
		$jour = sprintf( '<time class="lnb-tour-jour" datetime="%1$s">%2$s <strong>%3$s</strong> %4$s</time>', esc_attr( $tour['start'] ), esc_html( array( 'dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.' )[ (int) gmdate( 'w', $d ) ] ), esc_html( gmdate( 'j', $d ) ), esc_html( lnb_core_mois_court( $d ) ) );
	}
	$corps = $jour . sprintf(
		'<span class="lnb-tour-corps"><span class="lnb-mode lnb-mode-%1$s">%2$s</span><span class="lnb-tour-nom">%3$s%4$s</span>%5$s<span class="lnb-tour-lieu"><strong>%6$s</strong><span>%7$s</span></span></span>',
		esc_attr( sanitize_title( $tour['mode'] ?? '' ) ),
		esc_html( $tour['mode'] ?? '' ),
		'<span class="lnb-tour-categorie">' . esc_html( $categorie ) . '</span>',
		'<span class="lnb-tour-phase">' . esc_html( $phase ) . '</span>',
		/* translators: %s: comité départemental. */
		in_array( $comite, array( '', 'Ligue' ), true ) ? '' : '<span class="lnb-tour-comite">' . esc_html( sprintf( __( 'Comité %s', 'lnb-core' ), $comite ) ) . '</span>',
		esc_html( $tour['host'] ?? '' ),
		esc_html( (string) ( $tour['poules'] ?? '' ) )
	);
	$url   = $tour['url'] ?? '';
	if ( '' !== $url ) {
		return '<li><a class="lnb-tour" href="' . esc_url( $url ) . '">' . $corps . lnb_core_icone( 'sortie', 22 ) . '</a></li>';
	}
	$url   = isset( $tour['rang'] ) ? lnb_core_adresse_calendrier( array( 'd' => 'f' . $tour['rang'] ) ) : '';
	return '<li>' . ( $url ? '<a class="lnb-tour" href="' . esc_url( $url ) . '">' . $corps . lnb_core_icone( 'chevron', 22 ) . '</a>' : '<span class="lnb-tour">' . $corps . '</span>' ) . '</li>';
}

/**
 * Bloc « Trouver mes dates » : un nom, et le calendrier s'ouvre sur les dates de ce joueur. Sans JavaScript, il
 * s'ouvre sur sa propre recherche.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_mes_dates( array $attributs ): string {
	$adresse = lnb_core_info( 'adresse_calendrier' );
	if ( '' === $adresse ) {
		return '';
	}
	return '<section class="wp-block-lnb-mes-dates lnb-bande lnb-bande-blanc"><div class="lnb-colonne"><div class="lnb-cadre"><div><h2>' . esc_html( (string) $attributs['titre'] ) . '</h2><p>' . esc_html__( 'Vos tours, vos poules et vos convocations.', 'lnb-core' ) . '</p></div>'
		. '<form action="' . esc_url( trailingslashit( $adresse ) ) . '" data-lnb-joueurs="' . esc_url( rest_url( 'lnb/v1/joueurs' ) ) . '" data-lnb-page="' . esc_url( lnb_core_page_calendrier() ) . '"><input type="hidden" name="v" value="player"><input type="hidden" name="p" value="" disabled>'
		. '<div class="lnb-joueur" hidden><label for="lnb-joueur">' . esc_html__( 'Nom du joueur', 'lnb-core' ) . '</label><input type="text" id="lnb-joueur" autocomplete="off" placeholder="' . esc_attr__( 'Rechercher un joueur', 'lnb-core' ) . '">' . lnb_core_icone( 'loupe', 22 ) . '</div>'
		. '<button type="submit" class="wp-element-button">' . esc_html__( 'Voir mes dates', 'lnb-core' ) . '</button></form></div></div></section>';
}
