<?php
/**
 * Dates du calendrier carambole : lignes prêtes à afficher, adresses, prochaines dates sur les autres pages du site.
 *
 * Les données viennent de calendrier-donnees.php. La page Calendrier est dans calendrier-page.php, les agendas dans
 * calendrier-agenda.php. Sans calendrier, rien ne s'affiche, et les liens mènent à la page.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/* Adresses ------------------------------------------------------------------------------------------------------ */

/**
 * Adresse de la page Calendrier, d'une de ses vues ou d'un agenda : /calendrier/, /calendrier/joueur/dupont-jean/,
 * /calendrier/club/rouen/, /calendrier/date/libre-r1-tour-2/, /calendrier/agenda/saison.ics. Vide si la page n'est pas
 * publiée. Une saison passée suit d'une page à l'autre (« ?saison=2025-2026 »).
 *
 * @param string $vue « joueur », « club », « date », « snooker », « agenda », ou rien.
 * @param string $cle Joueur, club, date ou agenda, ou rien.
 * @param string $saison Saison, ou rien pour celle qui est affichée.
 */
function lnb_core_adresse_calendrier( string $vue = '', string $cle = '', string $saison = '' ): string {
	if ( 'publish' !== get_post_status( 23 ) ) {
		return '';
	}
	$page       = (string) get_permalink( 23 );
	$saison     = '' === $saison ? lnb_core_saison() : $saison;
	$parametres = 'snooker' === $vue || array_key_first( lnb_core_saisons() ) === $saison ? array() : array( 'saison' => $saison );
	if ( str_contains( $page, '?' ) ) {
		$parametres += array_filter( array( 'lnb_vue' => $vue, 'lnb_cle' => $cle ) );
	} elseif ( '' !== $vue ) {
		$page = trailingslashit( $page ) . $vue . '/' . ( '' === $cle ? '' : $cle . ( 'agenda' === $vue ? '.ics' : '/' ) );
	}
	return $parametres ? add_query_arg( $parametres, $page ) : $page;
}

/**
 * Nom d'un joueur ou d'un club dans une adresse : « club-rouen » devient « rouen ».
 *
 * @param string $id Identifiant du calendrier.
 */
function lnb_core_cle_courte( string $id ): string {
	return (string) preg_replace( '/^(club|joueur)-/', '', $id );
}

/**
 * Les dates et leur adresse. Un tour est joué le même jour dans un ou plusieurs clubs : « libre-r1-tour-2 » est le tour,
 * « libre-r1-tour-2-bernay » ce que reçoit Bernay. Le jour n'y est pas : un lien partagé suit un tour reporté.
 *
 * @return array{lignes: array<int, string>, tours: array<int, string>, officielles: array<int, string>, dates: array<string, array<string, mixed>>}
 */
function lnb_core_index_dates(): array {
	static $index = null;
	if ( null !== $index ) {
		return $index;
	}
	$calendrier = lnb_core_calendrier();
	$index      = array(
		'lignes'      => array(),
		'tours'       => array(),
		'officielles' => array(),
		'dates'       => array(),
	);
	$groupes    = array();
	foreach ( $calendrier['fixtures'] ?? array() as $rang => $f ) {
		$groupes[ sanitize_title( $f['mode'] . ' ' . $f['title'] ) ][ $f['start'] . '|' . $f['end'] ][] = $rang;
	}
	$libre = static function ( string $adresse ) use ( &$index ): string {
		for ( $n = 2, $essai = $adresse; isset( $index['dates'][ $essai ] ); $n++ ) {
			$essai = $adresse . '-' . $n;
		}
		return $essai;
	};
	foreach ( $groupes as $nom => $jours ) {
		foreach ( $jours as $jour => $rangs ) {
			// Deux dates du même nom : le jour les distingue.
			$tour                    = $libre( count( $jours ) > 1 ? $nom . '-' . substr( $jour, 0, 10 ) : $nom );
			$index['dates'][ $tour ] = array( 'rangs' => $rangs );
			foreach ( $rangs as $rang ) {
				$recu                    = $libre( $tour . '-' . sanitize_title( $calendrier['fixtures'][ $rang ]['host'] ) );
				$index['dates'][ $recu ] = array( 'rangs' => array( $rang ) );
				$index['tours'][ $rang ] = $tour;
				// Un seul club : une seule adresse, celle du tour.
				$index['lignes'][ $rang ] = count( $rangs ) > 1 ? $recu : $tour;
			}
		}
	}
	foreach ( $calendrier['official'] ?? array() as $rang => $o ) {
		$nom                           = sanitize_title( $o['name'] );
		$nom                           = $libre( isset( $index['dates'][ $nom ] ) ? $nom . '-' . $o['start'] : $nom );
		$index['dates'][ $nom ]        = array( 'officielle' => $rang );
		$index['officielles'][ $rang ] = $nom;
	}
	return $index;
}

/* Lignes -------------------------------------------------------------------------------------------------------- */

/**
 * Une ligne du calendrier : un tour dans un club, ou dans tous ses clubs.
 *
 * @param int[] $rangs Lignes des données, du même tour.
 * @return array<string, mixed>
 */
function lnb_core_tour( array $rangs ): array {
	static $debuts = null;
	$dates = lnb_core_calendrier()['fixtures'];
	$index = lnb_core_index_dates();
	if ( null === $debuts ) {
		// Les poules d'un même tour se suivent d'un club à l'autre : A à Bernay, B à La Saussaye.
		$debuts = array();
		$suite  = array();
		foreach ( $dates as $rang => $f ) {
			$tour            = $index['tours'][ $rang ];
			$debuts[ $rang ] = $suite[ $tour ] ?? 0;
			$suite[ $tour ]  = $debuts[ $rang ] + count( $f['pools'] );
		}
	}
	$rangs  = array_values( $rangs );
	$f      = $dates[ $rangs[0] ];
	$clubs  = array_values( array_unique( array_filter( array_map( static fn( int $r ): string => $dates[ $r ]['host'], $rangs ) ) ) );
	$poules = array_sum( array_map( static fn( int $r ): int => count( $dates[ $r ]['pools'] ), $rangs ) );
	$niveau = '' !== $f['level'] ? $f['level'] : ( '' !== $f['committee'] ? 'Ligue' : 'FFB' );
	return array(
		'rangs'        => $rangs,
		'start'        => $f['start'],
		'end'          => $f['end'],
		'kind'         => $f['kind'],
		'mode'         => $f['mode'],
		'category'     => $f['category'],
		'phase'        => $f['phase'],
		'title'        => $f['title'],
		'committee'    => $f['committee'],
		'niveau'       => $niveau,
		'organisation' => 'Ligue' !== $niveau
			? $niveau
			/* translators: %s: comité départemental. */
			: ( in_array( $f['committee'], array( '', 'Ligue' ), true ) ? '' : sprintf( __( 'Comité %s', 'lnb-core' ), $f['committee'] ) ),
		'clubs'        => $clubs,
		/* translators: %d: nombre de clubs. */
		'host'         => count( $clubs ) > 1 ? sprintf( __( '%d clubs', 'lnb-core' ), count( $clubs ) ) : ( $clubs[0] ?? '' ),
		'poules'       => $poules
			? lnb_core_noms_des_poules( $poules, $debuts[ $rangs[0] ] )
			/* translators: %d: nombre d'équipes. */
			: ( $f['team_count'] ? sprintf( _n( '%d équipe', '%d équipes', $f['team_count'], 'lnb-core' ), $f['team_count'] ) : '' ),
		'selon'        => ! $f['open'],
		// Un calendrier reçu avant les annulations n'a pas ce champ.
		'annule'       => ! array_filter( $rangs, static fn( int $r ): bool => empty( $dates[ $r ]['cancelled'] ) ),
		'adresse'      => count( $rangs ) > 1 ? $index['tours'][ $rangs[0] ] : $index['lignes'][ $rangs[0] ],
	);
}

/**
 * Une compétition de la fédération, de la CEB ou de l'UMB, hors du calendrier de la ligue.
 *
 * @param int $rang Rang dans les données.
 * @return array<string, mixed>
 */
function lnb_core_date_officielle( int $rang ): array {
	$o = lnb_core_calendrier()['official'][ $rang ];
	return array(
		'officielle'   => $rang,
		'start'        => $o['start'],
		'end'          => $o['end'],
		'kind'         => '',
		'mode'         => '' !== $o['mode'] ? $o['mode'] : __( 'Hors ligue', 'lnb-core' ),
		'category'     => '',
		'phase'        => $o['name'],
		'title'        => $o['name'],
		'committee'    => '',
		'niveau'       => $o['level'],
		'organisation' => $o['level'],
		'clubs'        => array_values( array_filter( array( implode( ', ', array_filter( array( $o['host'], $o['place'] ) ) ) ) ) ),
		'host'         => $o['place'],
		'poules'       => '',
		'selon'        => false,
		'adresse'      => lnb_core_index_dates()['officielles'][ $rang ],
	);
}

/**
 * Toutes les lignes de la ligue, une par tour et par club.
 *
 * @return array<int, array<string, mixed>>
 */
function lnb_core_lignes_calendrier(): array {
	static $lignes = null;
	return $lignes ??= array_map( static fn( int $rang ): array => lnb_core_tour( array( $rang ) ), array_keys( lnb_core_calendrier()['fixtures'] ?? array() ) );
}

/**
 * Titre d'une ligne : « Libre R1, Tour 2 », « 3 Bandes Équipes N2, Journée 3 ».
 *
 * @param array<string, mixed> $tour Ligne.
 */
function lnb_core_titre_tour( array $tour ): string {
	if ( isset( $tour['officielle'] ) || '' === $tour['category'] . $tour['phase'] ) {
		return isset( $tour['officielle'] ) ? $tour['title'] : $tour['mode'] . ' ' . $tour['title'];
	}
	return $tour['mode'] . ' ' . implode( ', ', array_filter( array( trim( ( 'E' === $tour['kind'] ? __( 'Équipes', 'lnb-core' ) . ' ' : '' ) . $tour['category'] ), $tour['phase'] ) ) );
}

/**
 * Un joueur ou un club du calendrier, par sa clé d'adresse (« rouen ») ; vide s'il n'y est pas.
 *
 * @param string $quoi « club » ou « joueur ».
 * @param string $cle  Clé.
 * @return array<string, mixed>
 */
function lnb_core_sujet( string $quoi, string $cle ): array {
	foreach ( lnb_core_calendrier()[ 'club' === $quoi ? 'clubs' : 'players' ] ?? array() as $rang => $sujet ) {
		if ( lnb_core_cle_courte( $sujet['id'] ) === $cle ) {
			return array( 'rang' => $rang ) + $sujet;
		}
	}
	return array();
}

/**
 * Dates d'un joueur. Un tour réparti sur plusieurs clubs fait une seule date ; une fois les convocations parties, celle
 * du club où le joueur est convoqué, ou aucune s'il ne l'est pas.
 *
 * @param array<string, mixed> $joueur Joueur (lnb_core_sujet()).
 * @return array<int, array<string, mixed>>
 */
function lnb_core_dates_du_joueur( array $joueur ): array {
	$dates = lnb_core_calendrier()['fixtures'];
	$tours = array();
	foreach ( $joueur['fixtures'] as $rang ) {
		$tours[ lnb_core_index_dates()['tours'][ $rang ] ][] = $rang;
	}
	$lignes = array();
	foreach ( $tours as $rangs ) {
		$ici   = array_filter( $rangs, static fn( int $r ): bool => in_array( $joueur['rang'], $dates[ $r ]['convened'] ?? array(), true ) );
		$parti = ! array_filter( $rangs, static fn( int $r ): bool => null === $dates[ $r ]['convened'] );
		if ( $parti && ! $ici ) {
			continue;
		}
		$lignes[] = array( 'convoque' => (bool) $ici ) + lnb_core_tour( $ici ? $ici : $rangs );
	}
	return array_merge( $lignes, array_map( 'lnb_core_date_officielle', $joueur['official'] ) );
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
	foreach ( lnb_core_calendrier()['clubs'] ?? array() as $club ) {
		$nom = $simple( $club['name'] );
		if ( $nom === $cherche || str_starts_with( $cherche, $nom . '-' ) ) {
			return $club;
		}
	}
	return null;
}

/**
 * Prochaines dates, sans les tours annulés, dans l'ordre, chacune avec le nom de ses poules (« 2 poules : A et B »).
 *
 * @param int    $nombre Nombre de lignes.
 * @param string $mode   Mode de jeu (« Libre »), ou tous.
 * @param string $club   Club recevant, comme l'écrit le calendrier, ou tous.
 * @return array<int, array<string, mixed>>
 */
function lnb_core_prochaines_dates( int $nombre, string $mode = '', string $club = '' ): array {
	$aujourdhui = wp_date( 'Y-m-d' );
	$lignes     = array_filter(
		lnb_core_lignes_calendrier(),
		static fn( array $l ): bool => $l['end'] >= $aujourdhui && ! $l['annule']
			&& ( '' === $mode || sanitize_title( $mode ) === sanitize_title( $l['mode'] ) )
			&& ( '' === $club || $club === $l['host'] )
	);
	usort( $lignes, static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] ) );
	return array_slice( $lignes, 0, $nombre );
}

/**
 * « 1 poule : B », « 2 poules : A et B », ou rien.
 *
 * @param int $nombre Nombre de poules.
 * @param int $debut  Rang de la première (0 pour A).
 */
function lnb_core_noms_des_poules( int $nombre, int $debut ): string {
	$noms = array_slice( range( 'A', 'Z' ), $debut, $nombre );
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
			/* translators: %s: comité départemental. */
			'organisation' => '' === $e[5] ? '' : sprintf( __( 'Comité %s', 'lnb-core' ), $e[5] ),
			'host'      => $e[6],
			'poules'    => $e[7],
		),
		$exemples
	);
}

/**
 * Noms proposés par les champs de recherche : /wp-json/lnb/v1/calendrier/joueurs et /calendrier/clubs.
 */
function lnb_core_route_noms(): void {
	register_rest_route(
		'lnb/v1',
		'/calendrier/(?P<quoi>joueurs|clubs)',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function ( WP_REST_Request $demande ): WP_REST_Response {
				$joueurs = 'joueurs' === $demande['quoi'];
				$reponse = new WP_REST_Response(
					array_map(
						static fn( array $n ): array => array(
							'name' => $n['name'],
							'club' => $joueurs ? $n['club'] : '',
						),
						lnb_core_calendrier()[ $joueurs ? 'players' : 'clubs' ] ?? array()
					)
				);
				$reponse->header( 'Cache-Control', 'public, max-age=3600' );
				return $reponse;
			},
		)
	);
}
add_action( 'rest_api_init', 'lnb_core_route_noms' );

/* Affichage --------------------------------------------------------------------------------------------------- */

/**
 * Bloc « Prochaines dates » : les tours sous une barre par jour, comme dans le calendrier.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_dates( array $attributs ): string {
	$dates   = $attributs['exemple'] ? array() : lnb_core_prochaines_dates( max( 1, (int) $attributs['nombre'] ), (string) $attributs['mode'] );
	$exemple = $attributs['exemple'] || ! empty( lnb_core_calendrier()['exemple'] );
	$dates   = $attributs['exemple'] ? lnb_core_dates_exemple() : $dates;
	if ( ! $dates ) {
		return '';
	}
	$html       = lnb_core_jours_de_tours( $dates, array( __( 'Mode de jeu', 'lnb-core' ), __( 'Catégorie', 'lnb-core' ), __( 'Phase', 'lnb-core' ), __( 'Club recevant', 'lnb-core' ), __( 'Poules', 'lnb-core' ) ) );
	$calendrier = lnb_core_adresse_calendrier();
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
 * Contenu d'une ligne : mode de jeu, catégorie, phase, comité, club recevant, poules. Ce qui est inconnu n'est pas écrit.
 *
 * @param array<string, mixed> $tour Tour.
 */
function lnb_core_corps_tour( array $tour ): string {
	$equipe    = 'E' === ( $tour['kind'] ?? '' );
	$categorie = $equipe ? trim( __( 'Équipes', 'lnb-core' ) . ' ' . ( $tour['category'] ?? '' ) ) : ( $tour['category'] ?? '' );
	$phase     = $tour['phase'] ?? '';
	if ( '' === $categorie . $phase ) {
		$phase = $tour['title'] ?? '';
	}
	$organisation = $tour['organisation'] ?? '';
	return sprintf(
		'<span class="lnb-tour-corps"><span class="lnb-mode lnb-mode-%1$s">%2$s</span><span class="lnb-tour-nom">%3$s%4$s</span>%5$s<span class="lnb-tour-lieu"><strong>%6$s</strong><span>%7$s</span></span>%8$s</span>',
		esc_attr( sanitize_title( $tour['mode'] ?? '' ) ),
		esc_html( $tour['mode'] ?? '' ),
		'<span class="lnb-tour-categorie">' . esc_html( $categorie ) . '</span>',
		'<span class="lnb-tour-phase">' . esc_html( $phase ) . '</span>',
		'' === $organisation ? '' : '<span class="lnb-tour-comite">' . esc_html( $organisation ) . '</span>',
		esc_html( $tour['host'] ?? '' ),
		esc_html( (string) ( $tour['poules'] ?? '' ) ),
		empty( $tour['annule'] )
			? ( $tour['end'] < wp_date( 'Y-m-d' ) ? '<span class="lnb-tour-passe">' . esc_html__( 'Passé', 'lnb-core' ) . '</span>' : '' )
			: '<span class="lnb-tour-passe lnb-tour-annule">' . esc_html__( 'Annulé', 'lnb-core' ) . '</span>'
	);
}

/**
 * Ligne d'un tour : toute la ligne mène à sa fiche dans le calendrier, ou à une adresse à elle (« url »).
 *
 * @param array<string, mixed> $tour      Tour.
 * @param bool                 $avec_jour Avec le jour à gauche (fiche d'un club) plutôt que sous une barre de jour.
 */
function lnb_core_ligne_tour( array $tour, bool $avec_jour = false ): string {
	$jour = '';
	if ( $avec_jour ) {
		$d    = (int) strtotime( $tour['start'] . ' 12:00 UTC' );
		$jour = sprintf( '<time class="lnb-tour-jour" datetime="%1$s">%2$s <strong>%3$s</strong> %4$s</time>', esc_attr( $tour['start'] ), esc_html( array( 'dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.' )[ (int) gmdate( 'w', $d ) ] ), esc_html( gmdate( 'j', $d ) ), esc_html( lnb_core_mois_court( $d ) ) );
	}
	$corps = $jour . lnb_core_corps_tour( $tour );
	$url   = $tour['url'] ?? '';
	if ( '' !== $url ) {
		return '<li><a class="lnb-tour" href="' . esc_url( $url ) . '">' . $corps . lnb_core_icone( 'sortie', 22 ) . '</a></li>';
	}
	$url = isset( $tour['adresse'] ) ? lnb_core_adresse_calendrier( 'date', $tour['adresse'] ) : '';
	return '<li>' . ( $url ? '<a class="lnb-tour" href="' . esc_url( $url ) . '">' . $corps . lnb_core_icone( 'chevron', 22 ) . '</a>' : '<span class="lnb-tour">' . $corps . '</span>' ) . '</li>';
}

/**
 * Champ de recherche d'un joueur ou d'un club : il propose des noms (assets/js/joueurs.js du thème). Sans JavaScript, le
 * nom écrit suffit : la page Calendrier ouvre ses dates, ou montre les noms qui y ressemblent.
 *
 * @param string $quoi   « joueur » ou « club ».
 * @param string $valeur Nom déjà écrit.
 * @param string $bouton Libellé du bouton ; sans lui, la loupe envoie.
 */
function lnb_core_recherche_nom( string $quoi, string $valeur, string $bouton = '' ): string {
	$adresse = lnb_core_adresse_calendrier( $quoi );
	$caches  = '';
	parse_str( (string) wp_parse_url( $adresse, PHP_URL_QUERY ), $parametres );
	foreach ( $parametres as $nom => $v ) {
		$caches .= '<input type="hidden" name="' . esc_attr( (string) $nom ) . '" value="' . esc_attr( (string) $v ) . '">';
	}
	$libelle = 'club' === $quoi ? __( 'Nom du club', 'lnb-core' ) : __( 'Nom du joueur', 'lnb-core' );
	$aide    = 'club' === $quoi ? __( 'Votre club', 'lnb-core' ) : __( 'Votre nom', 'lnb-core' );
	return '<form class="lnb-recherche-nom" action="' . esc_url( $adresse ) . '" data-lnb-joueurs="' . esc_url( add_query_arg( 'saison', lnb_core_saison(), rest_url( 'lnb/v1/calendrier/' . $quoi . 's' ) ) ) . '">' . $caches
		. '<div class="lnb-joueur"><label for="lnb-' . $quoi . '"' . ( '' === $bouton ? ' class="screen-reader-text"' : '' ) . '>' . esc_html( $libelle ) . '</label><input type="text" id="lnb-' . $quoi . '" name="nom" value="' . esc_attr( $valeur ) . '" autocomplete="off" required placeholder="' . esc_attr( $aide ) . '">'
		. ( '' === $bouton
			? '<button type="submit"><span class="screen-reader-text">' . esc_html__( 'Voir les dates', 'lnb-core' ) . '</span>' . lnb_core_icone( 'loupe', 22 ) . '</button></div>'
			: lnb_core_icone( 'loupe', 22 ) . '</div><button type="submit" class="wp-element-button">' . esc_html( $bouton ) . '</button>' ) . '</form>';
}

/**
 * Bloc « Trouver mes dates » : un nom, et le calendrier s'ouvre sur les dates de ce joueur.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_mes_dates( array $attributs ): string {
	if ( ! lnb_core_calendrier() || '' === lnb_core_adresse_calendrier() ) {
		return '';
	}
	return '<section class="wp-block-lnb-mes-dates lnb-bande lnb-bande-blanc"><div class="lnb-colonne"><div class="lnb-cadre"><div><h2>' . esc_html( (string) $attributs['titre'] ) . '</h2><p>' . esc_html__( 'Vos tours, vos poules et vos convocations.', 'lnb-core' ) . '</p></div>'
		. lnb_core_recherche_nom( 'joueur', '', __( 'Voir mes dates', 'lnb-core' ) ) . '</div></div></section>';
}
