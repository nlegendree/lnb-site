<?php
/**
 * Page Calendrier, faite par WordPress : la saison, un joueur, un club, une date, chacun à son adresse.
 *
 * /calendrier/ (la saison), /calendrier/joueur/ et /calendrier/club/ (chercher), /calendrier/joueur/dupont-jean/,
 * /calendrier/club/rouen/, /calendrier/date/libre-r1-tour-2/, /calendrier/snooker/ et /calendrier/agenda/….ics. Aucune
 * page n'est créée dans WordPress : elles sont toutes la page 23, faite par le bloc « Calendrier de la ligue ». Tout
 * marche sans JavaScript ; les filtres, le mois et la saison sont dans l'adresse, qui se partage.
 *
 * La présentation est celle de la page publique de l'outil (lnb-calendar, web/src/public), demandée par Nathan : la garder.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/* Adresses demandées --------------------------------------------------------------------------------------------- */

add_filter( 'query_vars', static fn( array $vars ): array => array_merge( $vars, array( 'lnb_vue', 'lnb_cle' ) ) );

/**
 * Reconnaît les adresses du calendrier. Une date qui a changé d'adresse mène à la nouvelle ; un joueur, un club ou une
 * date inconnus donnent la page « introuvable ».
 *
 * @param WP $wp Demande en cours.
 */
function lnb_core_calendrier_demande( WP $wp ): void {
	if ( 'publish' !== get_post_status( 23 ) ) {
		return;
	}
	$page = get_page_uri( 23 ) . '/';
	$ici  = trim( (string) $wp->request, '/' );
	if ( str_starts_with( $ici, $page ) ) {
		[ $vue, $cle, $trop ] = explode( '/', substr( $ici, strlen( $page ) ), 3 ) + array( '', '', '' );
		if ( '' !== $trop || ! in_array( $vue, array( 'joueur', 'club', 'date', 'snooker', 'agenda' ), true ) ) {
			return;
		}
	} elseif ( 23 === (int) ( $wp->query_vars['page_id'] ?? 0 ) && ! empty( $wp->query_vars['lnb_vue'] ) ) {
		$vue = sanitize_key( (string) $wp->query_vars['lnb_vue'] );
		$cle = is_string( $wp->query_vars['lnb_cle'] ?? '' ) ? $wp->query_vars['lnb_cle'] ?? '' : '';
	} else {
		return;
	}
	$cle = sanitize_title( (string) preg_replace( '/\.ics$/', '', rawurldecode( $cle ) ) );
	if ( 'agenda' === $vue ) {
		lnb_core_agenda_envoyer( $cle );
	}
	$trouve = match ( $vue ) {
		'snooker'        => '' === $cle,
		'joueur', 'club' => '' === $cle || lnb_core_sujet( $vue, $cle ),
		'date'           => lnb_core_adresse_de_date( $cle ),
		default          => false,
	};
	if ( ! $trouve ) {
		$ailleurs = in_array( $vue, array( 'joueur', 'club' ), true ) ? lnb_core_nom_autre_saison( $vue, $cle ) : '';
		if ( '' !== $ailleurs ) {
			// Connu d'une autre saison : la recherche dit qu'il n'est pas dans celle-ci.
			wp_safe_redirect( add_query_arg( 'nom', rawurlencode( $ailleurs ), lnb_core_adresse_calendrier( $vue ) ), 302, 'LNB Core' );
			exit;
		}
		$wp->query_vars = array( 'error' => '404' );
		return;
	}
	if ( is_string( $trouve ) && $trouve !== $cle ) {
		wp_safe_redirect( lnb_core_adresse_calendrier( 'date', $trouve ), 302, 'LNB Core' );
		exit;
	}
	if ( '' === $cle && in_array( $vue, array( 'joueur', 'club' ), true ) ) {
		$noms = lnb_core_noms_trouves( $vue, lnb_core_nom_cherche() );
		if ( 1 === count( $noms ) ) {
			wp_safe_redirect( lnb_core_adresse_calendrier( $vue, lnb_core_cle_courte( $noms[0]['id'] ) ), 302, 'LNB Core' );
			exit;
		}
	}
	$wp->query_vars = array(
		'page_id' => 23,
		'lnb_vue' => $vue,
		'lnb_cle' => $cle,
	);
}
add_action( 'parse_request', 'lnb_core_calendrier_demande' );

/**
 * Nom d'un joueur ou d'un club absent de la saison affichée, mais présent dans une autre.
 *
 * @param string $quoi « joueur » ou « club ».
 * @param string $cle  Clé d'adresse.
 */
function lnb_core_nom_autre_saison( string $quoi, string $cle ): string {
	foreach ( array_keys( lnb_core_saisons() ) as $saison ) {
		foreach ( lnb_core_calendrier( $saison )[ 'club' === $quoi ? 'clubs' : 'players' ] ?? array() as $sujet ) {
			if ( lnb_core_cle_courte( $sujet['id'] ) === $cle ) {
				return $sujet['name'];
			}
		}
	}
	return '';
}

/**
 * Adresse actuelle d'une date : la même, ou celle du tour quand le club qui recevait a changé ; vide si elle n'existe plus.
 *
 * @param string $cle Clé demandée.
 */
function lnb_core_adresse_de_date( string $cle ): string {
	$index = lnb_core_index_dates();
	if ( isset( $index['dates'][ $cle ] ) ) {
		$rangs = $index['dates'][ $cle ]['rangs'] ?? array();
		return 1 === count( $rangs ) ? $index['lignes'][ $rangs[0] ] : $cle;
	}
	$proches = array_filter( array_unique( $index['tours'] ), static fn( string $tour ): bool => str_starts_with( $cle, $tour . '-' ) );
	usort( $proches, static fn( string $a, string $b ): int => strlen( $b ) - strlen( $a ) );
	return $proches[0] ?? '';
}

/**
 * Vue affichée : « saison », « joueur », « club », « date » ou « snooker » ; vide ailleurs que sur la page Calendrier.
 */
function lnb_core_vue(): string {
	if ( ! is_page( 23 ) ) {
		return '';
	}
	$vue = (string) get_query_var( 'lnb_vue' );
	return '' === $vue ? 'saison' : $vue;
}

/**
 * Joueur, club ou date affichés, ou rien.
 *
 * @return array<string, mixed>
 */
function lnb_core_affiche(): array {
	$cle = (string) get_query_var( 'lnb_cle' );
	return match ( '' === $cle ? '' : lnb_core_vue() ) {
		'joueur', 'club' => lnb_core_sujet( lnb_core_vue(), $cle ),
		'date'           => lnb_core_date( $cle ),
		default          => array(),
	};
}

/**
 * Une date, par sa clé.
 *
 * @param string $cle Clé de lnb_core_index_dates().
 * @return array<string, mixed>
 */
function lnb_core_date( string $cle ): array {
	$date = lnb_core_index_dates()['dates'][ $cle ] ?? array();
	return isset( $date['rangs'] ) ? lnb_core_tour( $date['rangs'] ) : ( $date ? lnb_core_date_officielle( $date['officielle'] ) : array() );
}

// Sans cela, WordPress ramène ces adresses à /calendrier/, et les moteurs de recherche ne voient qu'une page.
add_filter( 'redirect_canonical', static fn( $adresse ) => in_array( lnb_core_vue(), array( '', 'saison' ), true ) ? $adresse : false );
add_filter(
	'get_canonical_url',
	static fn( $adresse ) => '' === lnb_core_vue() ? $adresse : lnb_core_adresse_vue()
);
add_filter(
	'document_title_parts',
	static function ( array $titre ): array {
		if ( 'saison' !== lnb_core_vue() && '' !== lnb_core_vue() ) {
			$affiche        = lnb_core_affiche();
			$titre['title'] = $affiche['name'] ?? ( 'joueur' === lnb_core_vue() ? __( 'Les dates d’un joueur', 'lnb-core' ) : ( 'club' === lnb_core_vue() ? __( 'Les dates d’un club', 'lnb-core' ) : lnb_core_calendrier_titre()[0] ) );
		}
		return $titre;
	}
);
// Les pages qui nomment des joueurs restent hors des moteurs de recherche.
add_filter( 'wp_robots', static fn( array $robots ): array => in_array( lnb_core_vue(), array( 'joueur', 'date' ), true ) ? array( 'noindex' => true ) + $robots : $robots );
// Le texte de la page suit les tournois de snooker ; sous les dates de carambole, il ne serait pas vu.
add_filter( 'render_block_core/post-content', static fn( $html ) => in_array( lnb_core_vue(), array( '', 'snooker' ), true ) ? $html : '' );

/**
 * Titre de la vue et ligne dessous.
 *
 * @return array{0: string, 1: string}
 */
function lnb_core_calendrier_titre(): array {
	$vue = lnb_core_vue();
	if ( 'snooker' === $vue ) {
		return array( __( 'Calendrier snooker', 'lnb-core' ), __( 'Les tournois de la ligue, lus sur CueScore.', 'lnb-core' ) );
	}
	$utc = new DateTimeZone( 'UTC' );
	if ( 'date' === $vue ) {
		$date = lnb_core_affiche();
		$jour = lcfirst( lnb_core_jour( $date['start'], $date['end'] ) ) . ' ' . substr( $date['end'], 0, 4 );
		return array( lnb_core_titre_tour( $date ), ( $date['start'] === $date['end'] ? '' : __( 'du', 'lnb-core' ) . ' ' ) . $jour . ', ' . lnb_core_lieu( $date ) );
	}
	$ligne  = __( 'Toutes les dates de la saison, mois par mois.', 'lnb-core' );
	$publie = date_create_immutable( (string) ( lnb_core_calendrier()['published_at'] ?? '' ) );
	if ( $publie && '' !== ( lnb_core_calendrier()['published_at'] ?? '' ) ) {
		// L'heure est celle qu'écrit l'outil, déjà à l'heure de la ligue.
		$moment = (int) strtotime( $publie->format( 'Y-m-d H:i' ) . ' UTC' );
		/* translators: 1: jour, 2: heure. */
		$ligne .= ' ' . sprintf( __( 'Mis à jour le %1$s à %2$s.', 'lnb-core' ), wp_date( 'l j F Y', $moment, $utc ), wp_date( 'G \\h i', $moment, $utc ) );
	}
	return array( __( 'Calendrier carambole', 'lnb-core' ), $ligne );
}

/**
 * Adresse de la vue affichée, sans filtre ni mois.
 *
 * @param string $saison Saison, ou rien pour celle qui est affichée.
 */
function lnb_core_adresse_vue( string $saison = '' ): string {
	return lnb_core_adresse_calendrier( 'saison' === lnb_core_vue() ? '' : lnb_core_vue(), (string) get_query_var( 'lnb_cle' ), $saison );
}

/* Recherche d'un nom --------------------------------------------------------------------------------------------- */

/**
 * Nom écrit dans la recherche.
 */
function lnb_core_nom_cherche(): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse demandée.
	return isset( $_GET['nom'] ) && is_string( $_GET['nom'] ) ? sanitize_text_field( wp_unslash( $_GET['nom'] ) ) : '';
}

/**
 * Joueurs ou clubs qui répondent à un nom : le nom exact seul, sinon tous ceux qui en contiennent chaque mot.
 *
 * @param string $quoi « joueur » ou « club ».
 * @param string $nom  Nom écrit.
 * @return array<int, array<string, mixed>>
 */
function lnb_core_noms_trouves( string $quoi, string $nom ): array {
	$cherche = sanitize_title( $nom );
	$tous    = lnb_core_calendrier()[ 'club' === $quoi ? 'clubs' : 'players' ] ?? array();
	if ( '' === $cherche ) {
		return array();
	}
	$exacts = array_filter( $tous, static fn( array $s ): bool => sanitize_title( $s['name'] ) === $cherche );
	$mots   = explode( '-', $cherche );
	return array_values(
		$exacts ? $exacts : array_filter( $tous, static fn( array $s ): bool => ! array_filter( $mots, static fn( string $m ): bool => ! str_contains( sanitize_title( $s['name'] ), $m ) ) )
	);
}

/* Dates à montrer ------------------------------------------------------------------------------------------------ */

/**
 * Dates reçues par un club.
 *
 * @param array<string, mixed> $club Club (lnb_core_sujet()).
 * @return array<int, array<string, mixed>>
 */
function lnb_core_dates_du_club( array $club ): array {
	return array_values( array_filter( lnb_core_lignes_calendrier(), static fn( array $l ): bool => $l['host'] === $club['name'] ) );
}

/**
 * Filtres : clé de l'adresse => libellé, « tous », pluriel, champ des lignes.
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
 */
function lnb_core_calendrier_filtres(): array {
	return array(
		'mode'      => array( __( 'Mode de jeu', 'lnb-core' ), __( 'Tous', 'lnb-core' ), __( 'modes', 'lnb-core' ), 'mode' ),
		'categorie' => array( __( 'Catégorie', 'lnb-core' ), __( 'Toutes', 'lnb-core' ), __( 'catégories', 'lnb-core' ), 'category' ),
		'comite'    => array( __( 'Comité', 'lnb-core' ), __( 'Tous', 'lnb-core' ), __( 'comités', 'lnb-core' ), 'committee' ),
		'niveau'    => array( __( 'Niveau', 'lnb-core' ), __( 'Tout', 'lnb-core' ), __( 'niveaux', 'lnb-core' ), 'niveau' ),
	);
}

/**
 * Choix d'un filtre, dans l'ordre du calendrier : slug => libellé.
 *
 * @param array<int, array<string, mixed>> $lignes Lignes de la vue.
 * @param string                           $cle    Filtre.
 * @return array<string, string>
 */
function lnb_core_calendrier_choix( array $lignes, string $cle ): array {
	$zone  = lnb_core_calendrier()['zone'] ?? '';
	$ordre = array(
		'mode'      => array( 'Libre', 'Cadre', 'Bande', '3 Bandes', '5 Quilles', '4 Billes', 'Jeux de série' ),
		'categorie' => array( 'N', 'R', 'T', 'F', 'D' ),
		'comite'    => array( 'Ligue' ),
		'niveau'    => array( 'Ligue', $zone, 'FFB', 'CEB', 'UMB' ),
	)[ $cle ];
	$noms  = array_values( array_unique( array_filter( array_column( $lignes, lnb_core_calendrier_filtres()[ $cle ][3] ) ) ) );
	$place = static function ( string $nom ) use ( $ordre, $cle ): int {
		$rang = array_search( 'categorie' === $cle ? substr( $nom, 0, 1 ) : $nom, $ordre, true );
		return false === $rang ? count( $ordre ) : $rang;
	};
	usort( $noms, static fn( string $a, string $b ): int => $place( $a ) <=> $place( $b ) ? $place( $a ) <=> $place( $b ) : strnatcasecmp( remove_accents( $a ), remove_accents( $b ) ) );
	return array_combine( array_map( 'sanitize_title', $noms ), $noms );
}

/**
 * Filtres demandés dans l'adresse, réduits aux choix qui existent.
 *
 * @param array<int, array<string, mixed>> $lignes Lignes de la vue.
 * @return array<string, string[]> Slugs choisis ; « format » : « i », « e » ou rien.
 */
function lnb_core_calendrier_demandes( array $lignes ): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- simple lecture de l'adresse demandée, comparée aux choix connus.
	$format  = isset( $_GET['format'] ) && in_array( $_GET['format'], array( 'i', 'e' ), true ) ? array( $_GET['format'] ) : array();
	$choisis = array( 'format' => $format );
	$lignes  = $format ? array_filter( $lignes, static fn( array $l ): bool => strtoupper( $format[0] ) === $l['kind'] ) : $lignes;
	foreach ( array_keys( lnb_core_calendrier_filtres() ) as $cle ) {
		$demande         = isset( $_GET[ $cle ] ) ? array_filter( (array) $_GET[ $cle ], 'is_string' ) : array();
		$choisis[ $cle ] = array_values( array_intersect( array_keys( lnb_core_calendrier_choix( $lignes, $cle ) ), $demande ) );
		if ( 'mode' === $cle && $choisis['mode'] ) {
			// Une catégorie n'existe que dans certains modes de jeu.
			$lignes = array_filter( $lignes, static fn( array $l ): bool => in_array( sanitize_title( $l['mode'] ), $choisis['mode'], true ) );
		}
	}
	// phpcs:enable
	return $choisis;
}

/**
 * Lignes qui répondent aux filtres.
 *
 * @param array<int, array<string, mixed>> $lignes  Lignes de la vue.
 * @param array<string, string[]>          $choisis Filtres.
 * @return array<int, array<string, mixed>>
 */
function lnb_core_calendrier_filtrer( array $lignes, array $choisis ): array {
	return array_values(
		array_filter(
			$lignes,
			static function ( array $l ) use ( $choisis ): bool {
				if ( $choisis['format'] && strtoupper( $choisis['format'][0] ) !== $l['kind'] ) {
					return false;
				}
				foreach ( lnb_core_calendrier_filtres() as $cle => $filtre ) {
					if ( $choisis[ $cle ] && ! in_array( sanitize_title( $l[ $filtre[3] ] ), $choisis[ $cle ], true ) ) {
						return false;
					}
				}
				return true;
			}
		)
	);
}

/* Affichage ------------------------------------------------------------------------------------------------------ */

/**
 * Bloc « Calendrier de la ligue » : la page Calendrier entière, bandeau compris.
 */
function lnb_core_bloc_calendrier(): string {
	$vue = lnb_core_vue();
	if ( '' === $vue ) {
		// Dans l'éditeur, quelques dates suffisent.
		return lnb_core_bloc_dates(
			array(
				'titre'   => __( 'Calendrier de la ligue', 'lnb-core' ),
				'nombre'  => 6,
				'mode'    => '',
				'exemple' => false,
			)
		);
	}
	[ $titre, $ligne ] = lnb_core_calendrier_titre();
	$affiche           = lnb_core_affiche();
	if ( 'date' === $vue ) {
		$retour = '<div class="lnb-retour">' . lnb_core_bouton( lnb_core_adresse_calendrier(), __( 'Retour au calendrier', 'lnb-core' ), false, 'retour' ) . '</div>';
		$mode   = '<span class="lnb-mode lnb-mode-' . esc_attr( sanitize_title( $affiche['mode'] ) ) . '">' . esc_html( $affiche['mode'] ) . '</span>';
		return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( $retour . $mode, $titre, $ligne, '', true ) . lnb_core_fiche_date( $affiche ) . '</div>';
	}
	if ( 'snooker' === $vue ) {
		return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( '', $titre, $ligne, lnb_core_choix_billard( true ) ) . lnb_core_bloc_snooker() . '</div>';
	}
	$calendrier = lnb_core_calendrier();
	if ( ! $calendrier ) {
		return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( '', $titre, '', lnb_core_choix_billard( false ) )
			. lnb_core_bande( 'lnb-calendrier-dates', 'page', '', '', '<p>' . esc_html__( 'Le calendrier de la saison n’est pas encore en ligne.', 'lnb-core' ) . '</p>' ) . '</div>';
	}

	$lignes  = match ( $vue ) {
		'joueur' => $affiche ? lnb_core_dates_du_joueur( $affiche ) : array(),
		'club'   => $affiche ? lnb_core_dates_du_club( $affiche ) : array(),
		default  => array_merge( lnb_core_lignes_calendrier(), array_map( 'lnb_core_date_officielle', array_keys( $calendrier['official'] ) ) ),
	};
	$choisis = lnb_core_calendrier_demandes( $lignes );
	// La saison s'ouvre sur les dates de la ligue et de sa zone ; un joueur ou un club voit toutes les siennes.
	$defaut  = 'saison' === $vue ? array_values( array_intersect( array_keys( lnb_core_calendrier_choix( $lignes, 'niveau' ) ), array( 'ligue', sanitize_title( $calendrier['zone'] ) ) ) ) : array();
	$actifs  = count( array_filter( array_diff_key( $choisis, array( 'niveau' => 1 ) ) ) ) + (int) ( $choisis['niveau'] && $choisis['niveau'] !== $defaut );
	$choisis['niveau'] = $choisis['niveau'] ? $choisis['niveau'] : $defaut;
	$filtres           = $lignes ? lnb_core_calendrier_panneau( $lignes, $choisis ) : '';
	$outils            = lnb_core_calendrier_onglets( $vue )
		. ( 'saison' === $vue ? '' : lnb_core_recherche_nom( $vue, $affiche['name'] ?? lnb_core_nom_cherche() ) )
		. $filtres;

	if ( 'saison' !== $vue && ! $affiche ) {
		$corps = lnb_core_noms_proposes( $vue );
	} else {
		$montrees = lnb_core_calendrier_filtrer( $lignes, $choisis );
		$corps    = ( $affiche ? lnb_core_calendrier_prochaine( $lignes, $vue, $affiche ) : '' )
			. lnb_core_saison_titre( count( $montrees ) )
			. ( $montrees ? lnb_core_calendrier_mois( $montrees, $actifs ? $choisis : array() ) : lnb_core_calendrier_vide( $actifs, $vue, $affiche ) );
	}
	return '<div class="wp-block-lnb-calendrier">'
		. lnb_core_calendrier_bandeau( '', $titre, $ligne, lnb_core_choix_billard( false, lnb_core_calendrier_abonnement( $vue, $affiche ) ) . '<div class="lnb-calendrier-outils">' . $outils . '</div>' )
		. lnb_core_bande( 'lnb-calendrier-dates', 'page', '', '', ( empty( $calendrier['exemple'] ) ? '' : lnb_core_mention_exemple() ) . $corps . lnb_core_saisons_voisines() )
		. ( '' === $filtres ? '' : '<div class="lnb-barre-filtre"><button type="button" class="wp-element-button" popovertarget="lnb-filtres" aria-haspopup="dialog">' . lnb_core_icone( 'filtre' ) . esc_html__( 'Filtrer', 'lnb-core' ) . ( $actifs ? ' (' . $actifs . ')' : '' ) . '</button></div>' )
		. '</div>';
}

/**
 * Bandeau de la page.
 *
 * @param string $avant  Au-dessus du titre (balisage échappé).
 * @param string $titre  Titre.
 * @param string $ligne  Ligne dessous, ou rien.
 * @param string $outils Sous le titre (balisage échappé).
 * @param bool   $long   Titre trop long pour la grande taille : une compétition et son tour.
 */
function lnb_core_calendrier_bandeau( string $avant, string $titre, string $ligne, string $outils, bool $long = false ): string {
	return '<section class="lnb-bandeau"><div class="lnb-colonne">' . $avant . '<h1' . ( $long ? ' class="lnb-titre-long"' : '' ) . '>' . esc_html( $titre ) . '</h1>' . ( '' === $ligne ? '' : '<p class="lnb-chapeau">' . esc_html( $ligne ) . '</p>' ) . $outils . '</div></section>';
}

/**
 * Onglets « Toute la saison », « Un joueur », « Un club ».
 *
 * @param string $vue Vue affichée.
 */
function lnb_core_calendrier_onglets( string $vue ): string {
	$html = '';
	foreach (
		array(
			'saison' => __( 'Toute la saison', 'lnb-core' ),
			'joueur' => __( 'Un joueur', 'lnb-core' ),
			'club'   => __( 'Un club', 'lnb-core' ),
		) as $cle => $libelle
	) {
		$html .= '<a href="' . esc_url( lnb_core_adresse_calendrier( 'saison' === $cle ? '' : $cle ) ) . '"' . ( $cle === $vue ? ' aria-current="page"' : '' ) . '>' . esc_html( $libelle ) . '</a>';
	}
	return '<div class="lnb-onglets"><nav aria-label="' . esc_attr__( 'Vue du calendrier', 'lnb-core' ) . '">' . $html . '</nav></div>';
}

/**
 * Tête d'un panneau : titre et croix.
 *
 * @param string $id    Panneau.
 * @param string $titre Titre.
 */
function lnb_core_panneau_tete( string $id, string $titre ): string {
	return '<div class="lnb-panneau-tete"><p>' . esc_html( $titre ) . '</p><button type="button" popovertarget="' . esc_attr( $id ) . '" popovertargetaction="hide"><span class="screen-reader-text">' . esc_html__( 'Fermer', 'lnb-core' ) . '</span></button></div>';
}

/**
 * Filtres : une rangée sur ordinateur, un panneau sur téléphone.
 *
 * @param array<int, array<string, mixed>> $lignes  Lignes de la vue.
 * @param array<string, string[]>          $choisis Filtres.
 */
function lnb_core_calendrier_panneau( array $lignes, array $choisis ): string {
	$ici    = lnb_core_adresse_vue();
	$champs = '';
	parse_str( (string) wp_parse_url( $ici, PHP_URL_QUERY ), $parametres );
	unset( $parametres['saison'] );
	foreach ( $parametres as $nom => $valeur ) {
		$champs .= '<input type="hidden" name="' . esc_attr( (string) $nom ) . '" value="' . esc_attr( (string) $valeur ) . '">';
	}
	$options = '';
	foreach ( array_keys( lnb_core_saisons() ) as $saison ) {
		$options .= '<option' . selected( $saison, lnb_core_saison(), false ) . '>' . esc_html( $saison ) . '</option>';
	}
	if ( count( lnb_core_saisons() ) > 1 ) {
		$champs .= '<div class="lnb-champ lnb-champ-saison"><label for="lnb-saison">' . esc_html__( 'Saison', 'lnb-core' ) . '</label><select id="lnb-saison" name="saison" data-lnb-liste>' . $options . '</select></div>';
	}
	if ( ! array_diff( array( 'I', 'E' ), array_column( $lignes, 'kind' ) ) ) {
		$champs .= lnb_core_segments(
			'format',
			__( 'Individuel ou par équipes', 'lnb-core' ),
			array(
				''  => __( 'Tout', 'lnb-core' ),
				'i' => __( 'Individuel', 'lnb-core' ),
				'e' => __( 'Par équipes', 'lnb-core' ),
			),
			$choisis['format'][0] ?? ''
		);
	}
	// Une catégorie n'est proposée que pour les modes de jeu où elle existe, un mode que pour son format (cases.js).
	$avec = array();
	foreach ( $lignes as $l ) {
		$avec['mode'][ sanitize_title( $l['mode'] ) ][ strtolower( $l['kind'] ) ]         = true;
		$avec['categorie'][ sanitize_title( $l['category'] ) ][ sanitize_title( $l['mode'] ) ] = true;
	}
	foreach ( lnb_core_calendrier_filtres() as $cle => [ $libelle, $tous, $pluriel ] ) {
		$choix = lnb_core_calendrier_choix( $lignes, $cle );
		if ( count( $choix ) > 1 ) {
			$champs .= lnb_core_choix_multiple( $cle, $libelle, $tous, $pluriel, $choix, $choisis[ $cle ], array_map( static fn( array $a ): string => implode( ' ', array_keys( $a ) ), $avec[ $cle ] ?? array() ) );
		}
	}
	return '<form class="lnb-filtres lnb-panneau" id="lnb-filtres" popover action="' . esc_url( $ici ) . '" aria-label="' . esc_attr__( 'Filtrer le calendrier', 'lnb-core' ) . '">'
		. lnb_core_panneau_tete( 'lnb-filtres', __( 'Filtrer le calendrier', 'lnb-core' ) ) . $champs . '<button type="submit" class="wp-element-button">' . esc_html__( 'Afficher', 'lnb-core' ) . '</button></form>';
}

/**
 * Quelques choix côte à côte, un seul retenu : des boutons radio, dessinés comme le choix « Carambole / Snooker ».
 *
 * @param string                $nom     Nom du champ.
 * @param string                $libelle Ce que l'on choisit, lu par les lecteurs d'écran.
 * @param array<string, string> $choix   Valeur => libellé.
 * @param string                $retenu  Valeur retenue.
 */
function lnb_core_segments( string $nom, string $libelle, array $choix, string $retenu ): string {
	$html = '';
	foreach ( $choix as $valeur => $texte ) {
		$html .= '<label><input type="radio" name="' . esc_attr( $nom ) . '" value="' . esc_attr( (string) $valeur ) . '"' . checked( (string) $valeur, $retenu, false ) . '><span>' . esc_html( $texte ) . '</span></label>';
	}
	return '<fieldset class="lnb-segments"><legend class="screen-reader-text">' . esc_html( $libelle ) . '</legend>' . $html . '</fieldset>';
}

/**
 * Liste à cocher : fermée, elle résume son choix ; ouverte, des cases. Sans JavaScript, elle s'ouvre et se coche aussi.
 *
 * @param string                $nom     Nom du champ.
 * @param string                $libelle Libellé.
 * @param string                $tous    Résumé quand rien n'est coché.
 * @param string                $pluriel « modes », pour « 3 modes ».
 * @param array<string, string> $choix   Valeur => libellé.
 * @param string[]              $coches  Valeurs cochées.
 * @param array<string, string> $avec    Valeur => valeurs d'un autre filtre avec lesquelles elle existe.
 */
function lnb_core_choix_multiple( string $nom, string $libelle, string $tous, string $pluriel, array $choix, array $coches, array $avec = array() ): string {
	$cases = '';
	foreach ( $choix as $valeur => $texte ) {
		$valeur = (string) $valeur;
		$cases .= '<label' . ( isset( $avec[ $valeur ] ) ? ' data-avec="' . esc_attr( $avec[ $valeur ] ) . '"' : '' ) . '><input type="checkbox" name="' . esc_attr( $nom ) . '[]" value="' . esc_attr( $valeur ) . '"' . checked( in_array( $valeur, $coches, true ), true, false ) . '>' . esc_html( $texte ) . '</label>';
	}
	$resume = match ( count( $coches ) ) {
		0, count( $choix ) => $tous,
		1, 2               => implode( ', ', array_intersect_key( $choix, array_flip( $coches ) ) ),
		default            => count( $coches ) . ' ' . $pluriel,
	};
	return '<div class="lnb-champ"><span class="lnb-champ-libelle" id="lnb-' . esc_attr( $nom ) . '-libelle">' . esc_html( $libelle ) . '</span><details class="lnb-cases" data-lnb-cases="' . esc_attr( $nom ) . '" data-tous="' . esc_attr( $tous ) . '" data-pluriel="' . esc_attr( $pluriel ) . '">'
		. '<summary class="lnb-liste-champ" aria-describedby="lnb-' . esc_attr( $nom ) . '-libelle">' . esc_html( $resume ) . '</summary><div class="lnb-liste-choix" role="group" aria-labelledby="lnb-' . esc_attr( $nom ) . '-libelle">' . $cases . '</div></details></div>';
}

/**
 * Sans joueur ni club choisi : quoi faire, ou les noms qui ressemblent à celui qui est écrit.
 *
 * @param string $vue « joueur » ou « club ».
 */
function lnb_core_noms_proposes( string $vue ): string {
	$noms = lnb_core_noms_trouves( $vue, lnb_core_nom_cherche() );
	if ( ! $noms ) {
		$texte = match ( true ) {
			'' !== lnb_core_nom_cherche() && count( lnb_core_saisons() ) > 1
				/* translators: %s: saison. */
				=> sprintf( __( 'Aucun nom ne correspond pour la saison %s. Vérifiez l’orthographe ou essayez le nom de famille seul.', 'lnb-core' ), lnb_core_saison() ),
			'' !== lnb_core_nom_cherche() => __( 'Aucun nom ne correspond. Vérifiez l’orthographe ou essayez le nom de famille seul.', 'lnb-core' ),
			'club' === $vue               => __( 'Écrivez le nom de votre club dans le champ ci-dessus pour voir ce qu’il reçoit cette saison.', 'lnb-core' ),
			default                       => __( 'Écrivez votre nom dans le champ ci-dessus pour voir vos dates et les ajouter à votre agenda.', 'lnb-core' ),
		};
		return '<p class="lnb-calendrier-message">' . esc_html( $texte ) . '</p>';
	}
	$html = '';
	foreach ( array_slice( $noms, 0, 40 ) as $n ) {
		$html .= '<li><a href="' . esc_url( lnb_core_adresse_calendrier( $vue, lnb_core_cle_courte( $n['id'] ) ) ) . '"><strong>' . esc_html( $n['name'] ) . '</strong> ' . esc_html( 'club' === $vue ? $n['committee'] : $n['club'] ) . '</a></li>';
	}
	return '<ul class="wp-block-list is-style-lnb-liens lnb-noms">' . $html . '</ul>';
}

/**
 * « sam. 7 nov. », « sam. 15 au dim. 16 mai ».
 *
 * @param string $debut Premier jour.
 * @param string $fin   Dernier jour.
 */
function lnb_core_jour_court( string $debut, string $fin ): string {
	$ecrire = static function ( string $jour, bool $mois ): string {
		$j = (int) strtotime( $jour . ' 12:00 UTC' );
		return array( 'dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.' )[ (int) gmdate( 'w', $j ) ] . ' ' . gmdate( 'j', $j ) . ( $mois ? ' ' . lnb_core_mois_court( $j ) : '' );
	};
	return $debut === $fin ? $ecrire( $debut, true ) : $ecrire( $debut, substr( $debut, 0, 7 ) !== substr( $fin, 0, 7 ) ) . ' ' . __( 'au', 'lnb-core' ) . ' ' . $ecrire( $fin, true );
}

/**
 * Prochaine date d'un joueur ou d'un club, en grand, avec son agenda à ajouter une fois.
 *
 * @param array<int, array<string, mixed>> $lignes  Ses dates.
 * @param string                           $vue     « joueur » ou « club ».
 * @param array<string, mixed>             $affiche Joueur ou club.
 */
function lnb_core_calendrier_prochaine( array $lignes, string $vue, array $affiche ): string {
	$aujourdhui = wp_date( 'Y-m-d' );
	$lignes     = array_filter( $lignes, static fn( array $l ): bool => $l['end'] >= $aujourdhui );
	usort( $lignes, static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] ) );
	if ( ! $lignes ) {
		return '';
	}
	$l     = $lignes[0];
	$titre = 'club' === $vue
		/* translators: %s: club. */
		? sprintf( __( 'Prochaine compétition reçue à %s', 'lnb-core' ), $affiche['name'] )
		/* translators: %s: joueur. */
		: sprintf( __( 'Prochaine date de %s', 'lnb-core' ), $affiche['name'] );
	$infos = 'club' === $vue
		? array( '' === $l['poules'] ? '' : $l['poules'] . ', ' . __( 'à préparer', 'lnb-core' ) )
		: array(
			/* translators: %s: club. */
			$l['clubs'] ? sprintf( __( 'à %s', 'lnb-core' ), lnb_core_lieu( $l ) ) : __( 'lieu à confirmer', 'lnb-core' ),
			$l['poules'],
			empty( $l['convoque'] ) ? ( $l['selon'] ? __( 'selon qualification', 'lnb-core' ) : '' ) : __( 'convocation envoyée', 'lnb-core' ),
		);
	return '<section class="lnb-prochaine"><h2>' . esc_html( $titre ) . '</h2><p class="lnb-prochaine-jour">' . esc_html( lnb_core_jour_court( $l['start'], $l['end'] ) ) . '</p>'
		. '<div><a href="' . esc_url( lnb_core_adresse_calendrier( 'date', $l['adresse'] ) ) . '">' . esc_html( lnb_core_titre_tour( $l ) ) . '</a><span>' . esc_html( implode( ', ', array_filter( $infos ) ) ) . '</span></div>'
		. '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( lnb_core_adresse_abonnement( $affiche['id'] ), array( 'webcal' ) ) . '">' . lnb_core_icone( 'agenda' ) . esc_html__( 'Ajouter à mon agenda', 'lnb-core' ) . '</a></div></section>';
}

/**
 * Où se joue une date : « Bernay », « Cany, Rouen ou Sotteville », « Lieu à confirmer ».
 *
 * @param array<string, mixed> $tour Ligne.
 */
function lnb_core_lieu( array $tour ): string {
	$clubs   = $tour['clubs'];
	$dernier = (string) array_pop( $clubs );
	return $clubs ? implode( ', ', $clubs ) . ' ' . __( 'ou', 'lnb-core' ) . ' ' . $dernier : ( '' === $dernier ? __( 'Lieu à confirmer', 'lnb-core' ) : $dernier );
}

/* Saisons et mois ------------------------------------------------------------------------------------------------ */

/**
 * « Saison 2026-2027  311 dates », et le retour quand c'est une autre saison.
 *
 * @param int $nombre Dates montrées.
 */
function lnb_core_saison_titre( int $nombre ): string {
	$cours = (string) array_key_first( lnb_core_saisons() );
	return '<div class="lnb-saison-titre" id="dates"><h2>' . esc_html__( 'Saison', 'lnb-core' ) . ' ' . esc_html( lnb_core_saison() )
		/* translators: %d: nombre de dates. */
		. ( $nombre ? ' <span>' . esc_html( sprintf( _n( '%d date', '%d dates', $nombre, 'lnb-core' ), $nombre ) ) . '</span>' : '' ) . '</h2>'
		. ( lnb_core_saison() === $cours ? '' : lnb_core_bouton( lnb_core_adresse_vue( $cours ), __( 'Revenir à la saison en cours', 'lnb-core' ), false, 'saison' ) ) . '</div>';
}

/**
 * En bas : la saison d'avant et celle d'après, quand le site les a.
 */
function lnb_core_saisons_voisines(): string {
	$saisons = array_keys( lnb_core_saisons() );
	$rang    = (int) array_search( lnb_core_saison(), $saisons, true );
	$html    = '';
	foreach ( array( array( $rang + 1, 'retour' ), array( $rang - 1, 'fleche' ) ) as [ $autre, $icone ] ) {
		if ( isset( $saisons[ $autre ] ) ) {
			$texte = esc_html__( 'Saison', 'lnb-core' ) . ' ' . esc_html( $saisons[ $autre ] );
			$html .= '<a class="lnb-saison-' . $icone . '" href="' . esc_url( lnb_core_adresse_vue( $saisons[ $autre ] ) ) . '">' . ( 'retour' === $icone ? lnb_core_icone( $icone ) . $texte : $texte . lnb_core_icone( $icone ) ) . '</a>';
		}
	}
	return '' === $html ? '' : '<nav class="lnb-pagination lnb-saisons" aria-label="' . esc_attr__( 'Autres saisons', 'lnb-core' ) . '">' . $html . '</nav>';
}

/**
 * Aucune date : pourquoi, et comment en revoir.
 *
 * @param int                  $actifs  Filtres actifs.
 * @param string               $vue     Vue.
 * @param array<string, mixed> $affiche Joueur ou club.
 */
function lnb_core_calendrier_vide( int $actifs, string $vue, array $affiche ): string {
	if ( $actifs ) {
		return '<p class="lnb-calendrier-message">' . esc_html__( 'Aucune date ne correspond à ces filtres.', 'lnb-core' ) . ' <a class="lnb-lien-fort" href="' . esc_url( lnb_core_adresse_vue() ) . '">' . esc_html__( 'Effacer les filtres', 'lnb-core' ) . '</a></p>';
	}
	return '<p class="lnb-calendrier-message">' . esc_html(
		'club' === $vue
			/* translators: %s: club. */
			? sprintf( __( '%s ne reçoit pas de compétition du calendrier cette saison.', 'lnb-core' ), $affiche['name'] )
			: __( 'Aucune date pour le moment.', 'lnb-core' )
	) . '</p>';
}

/**
 * Les dates par mois, puis par jour, un mois par page. Une longue liste s'ouvre sur le mois en cours, ou le prochain qui
 * a des dates ; une saison passée, sur son premier mois. Un week-end est écrit à chacun de ses jours.
 *
 * @param array<int, array<string, mixed>> $lignes  Lignes.
 * @param array<string, string[]>          $choisis Filtres à garder d'une page à l'autre.
 */
function lnb_core_calendrier_mois( array $lignes, array $choisis ): string {
	$mois = array();
	foreach ( $lignes as $l ) {
		$debut  = (int) strtotime( $l['start'] . ' 12:00 UTC' );
		$nombre = (int) round( ( (int) strtotime( $l['end'] . ' 12:00 UTC' ) - $debut ) / DAY_IN_SECONDS ) + 1;
		for ( $n = 0; $n < ( $nombre > 3 ? 1 : $nombre ); $n++ ) {
			$jour = gmdate( 'Y-m-d', $debut + $n * DAY_IN_SECONDS );
			// Plus long que trois jours : une seule fois, sous sa période.
			$mois[ substr( $jour, 0, 7 ) ][ $nombre > 3 ? $l['start'] . '|' . $l['end'] : $jour . '|' . $jour ][] = $l;
		}
	}
	ksort( $mois );
	$cles = array_keys( $mois );
	$page = '';
	// Une vingtaine de dates se lit d'un coup : pas de pages.
	if ( count( $lignes ) > 20 && count( $cles ) > 1 ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- simple lecture de l'adresse demandée, comparée aux mois connus.
		$demande = isset( $_GET['mois'] ) && is_string( $_GET['mois'] ) ? $_GET['mois'] : '';
		$suivants = array_filter( $cles, static fn( string $c ): bool => $c >= wp_date( 'Y-m' ) );
		$page     = in_array( $demande, array_merge( $cles, array( 'tout' ) ), true ) ? $demande : (string) ( reset( $suivants ) ?: $cles[0] );
	}
	$pages = static fn( string $libelle ): string => '' === $page ? '' : lnb_core_calendrier_pages( $cles, $page, count( $lignes ), array_filter( $choisis ), $libelle );
	$html  = '';
	foreach ( '' === $page || 'tout' === $page ? $mois : array( $page => $mois[ $page ] ) as $cle => $jours ) {
		ksort( $jours );
		$html .= '<section class="lnb-mois"><h2>' . esc_html( lnb_core_mois_long( $cle ) ) . '</h2>';
		foreach ( $jours as $jour => $tours ) {
			$passe = ! array_filter( $tours, static fn( array $t ): bool => $t['end'] >= wp_date( 'Y-m-d' ) );
			$html .= '<h3 class="lnb-jour' . ( $passe ? ' is-passe' : '' ) . '">' . esc_html( lnb_core_jour( substr( $jour, 0, 10 ), substr( $jour, 11 ) ) ) . '</h3>'
				. '<div class="lnb-tours-tete" aria-hidden="true"><span>' . implode( '</span><span>', array_map( 'esc_html', array( __( 'Mode de jeu', 'lnb-core' ), __( 'Catégorie', 'lnb-core' ), __( 'Phase', 'lnb-core' ), __( 'Club recevant', 'lnb-core' ), __( 'Poules', 'lnb-core' ) ) ) ) . '</span></div>'
				. '<ul class="lnb-tours">' . implode( '', array_map( 'lnb_core_ligne_depliable', $tours ) ) . '</ul>';
		}
		$html .= '</section>';
	}
	return $pages( __( 'Mois du calendrier', 'lnb-core' ) ) . $html . $pages( __( 'Mois du calendrier, en bas de la liste', 'lnb-core' ) );
}

/**
 * « Décembre 2026 ».
 *
 * @param string $cle Mois (« 2026-12 »).
 */
function lnb_core_mois_long( string $cle ): string {
	return ucfirst( (string) wp_date( 'F Y', (int) strtotime( $cle . '-15 12:00 UTC' ), new DateTimeZone( 'UTC' ) ) );
}

/**
 * Pagination, un mois par page : « Précédent », les mois, « Suivant », « Tout voir ». Sur téléphone, seul le mois affiché
 * est écrit entre les deux flèches.
 *
 * @param string[]                $cles    Mois qui ont des dates.
 * @param string                  $page    Mois affiché, ou « tout ».
 * @param int                     $nombre  Nombre de dates.
 * @param array<string, string[]> $choisis Filtres à garder.
 * @param string                  $libelle Nom de la navigation.
 */
function lnb_core_calendrier_pages( array $cles, string $page, int $nombre, array $choisis, string $libelle ): string {
	$base    = lnb_core_adresse_vue();
	$filtres = isset( $choisis['format'] ) ? array( 'format' => $choisis['format'][0] ) + $choisis : $choisis;
	$adresse = static function ( string $mois ) use ( $base, $filtres ): string {
		$parametres = http_build_query( $filtres + array_filter( array( 'mois' => $mois ) ) );
		return $base . ( '' === $parametres ? '' : ( str_contains( $base, '?' ) ? '&' : '?' ) . $parametres ) . '#dates';
	};
	$html    = '';
	if ( 'tout' !== $page ) {
		$rang   = (int) array_search( $page, $cles, true );
		$fleche = static fn( int $vers, string $texte ): string => isset( $cles[ $vers ] )
			? '<a class="lnb-page-fleche" href="' . esc_url( $adresse( $cles[ $vers ] ) ) . '" aria-label="' . esc_attr( wp_strip_all_tags( $texte ) . ', ' . lnb_core_mois_long( $cles[ $vers ] ) ) . '">' . $texte . '</a>'
			: '<span class="page-numbers lnb-page-fleche is-inactif" aria-hidden="true">' . $texte . '</span>';
		$html  .= $fleche( $rang - 1, lnb_core_icone( 'gauche' ) . '<span>' . esc_html__( 'Précédent', 'lnb-core' ) . '</span>' );
		foreach ( $cles as $cle ) {
			$court = esc_html( ucfirst( lnb_core_mois_court( (int) strtotime( $cle . '-15 12:00 UTC' ) ) ) );
			$html .= $cle === $page
				? '<span class="page-numbers current" aria-current="page">' . $court . '<span class="lnb-page-an"> ' . esc_html( substr( $cle, 0, 4 ) ) . '</span></span>'
				: '<a class="lnb-page-mois" href="' . esc_url( $adresse( $cle ) ) . '" aria-label="' . esc_attr( lnb_core_mois_long( $cle ) ) . '">' . $court . '</a>';
		}
		$html .= $fleche( $rang + 1, '<span>' . esc_html__( 'Suivant', 'lnb-core' ) . '</span>' . lnb_core_icone( 'chevron' ) );
	}
	$html .= '<a class="lnb-page-tout" href="' . esc_url( $adresse( 'tout' === $page ? '' : 'tout' ) ) . '">'
		/* translators: %d: nombre de dates. */
		. esc_html( 'tout' === $page ? __( 'Voir mois par mois', 'lnb-core' ) : sprintf( __( 'Tout voir (%d)', 'lnb-core' ), $nombre ) ) . '</a>';
	return '<nav class="lnb-pagination lnb-pages-mois" aria-label="' . esc_attr( $libelle ) . '">' . $html . '</nav>';
}

/**
 * Ligne d'un tour dans la page Calendrier : sur ordinateur elle se déplie (agenda, fiche), sur téléphone elle mène à la
 * fiche, qui dit la même chose sur tout l'écran.
 *
 * @param array<string, mixed> $tour Tour.
 */
function lnb_core_ligne_depliable( array $tour ): string {
	$corps = lnb_core_corps_tour( $tour );
	$fiche = lnb_core_adresse_calendrier( 'date', $tour['adresse'] );
	$lieu  = lnb_core_lieu( $tour );
	return '<li><a class="lnb-tour lnb-tour-telephone" href="' . esc_url( $fiche ) . '">' . $corps . lnb_core_icone( 'chevron', 20 ) . '</a>'
		. '<details class="lnb-tour-depliable"><summary class="lnb-tour">' . $corps . lnb_core_icone( 'bas', 20 ) . '</summary><div class="lnb-tour-suite"><div>'
		. ( $tour['selon'] ? '<span class="lnb-selon">' . esc_html__( 'selon qualification', 'lnb-core' ) . '</span>' : '' )
		. ( $lieu === $tour['host'] ? '' : '<p>' . esc_html( $lieu ) . '</p>' ) . '</div><div class="wp-block-buttons">'
		. lnb_core_bouton( lnb_core_adresse_calendrier( 'agenda', 'date-' . $tour['adresse'] ), __( 'Ajouter à mon agenda', 'lnb-core' ), true, 'agenda' )
		. lnb_core_bouton( $fiche, __( 'Voir la fiche', 'lnb-core' ), false ) . '</div></div></details></li>';
}

/* Agenda --------------------------------------------------------------------------------------------------------- */

/**
 * Adresse qui abonne un téléphone ou une messagerie à un agenda.
 *
 * @param string $cle « saison », « joueur-… » ou « club-… ».
 */
function lnb_core_adresse_abonnement( string $cle ): string {
	return (string) preg_replace( '/^https?:/', 'webcal:', lnb_core_adresse_calendrier( 'agenda', $cle, (string) array_key_first( lnb_core_saisons() ) ) );
}

/**
 * « S'abonner à l'agenda » : un bouton et ses choix dessous, sans JavaScript. L'agenda suit toujours la saison en cours.
 *
 * @param string               $vue     Vue.
 * @param array<string, mixed> $affiche Joueur ou club affiché.
 */
function lnb_core_calendrier_abonnement( string $vue, array $affiche ): string {
	$adresse = lnb_core_adresse_abonnement( $affiche['id'] ?? 'saison' );
	$cours   = (string) array_key_first( lnb_core_saisons() );
	$choix   = array();
	if ( $affiche ) {
		/* translators: %s: joueur ou club. */
		$choix[] = array( $adresse, sprintf( 'club' === $vue ? __( 'Ce que reçoit %s', 'lnb-core' ) : __( 'Les dates de %s', 'lnb-core' ), $affiche['name'] ), __( 'Dans votre agenda, à jour toute la saison', 'lnb-core' ) );
	}
	$choix[] = array( lnb_core_adresse_abonnement( 'saison' ), __( 'Tout le calendrier de la ligue', 'lnb-core' ), __( 'Toutes les dates, dans votre agenda', 'lnb-core' ) );
	if ( ! $affiche ) {
		$choix[] = array( lnb_core_adresse_calendrier( 'joueur', '', $cours ), __( 'Les dates d’un joueur', 'lnb-core' ), __( 'Choisissez votre nom, puis abonnez-vous', 'lnb-core' ) );
		$choix[] = array( lnb_core_adresse_calendrier( 'club', '', $cours ), __( 'Ce que reçoit un club', 'lnb-core' ), __( 'Choisissez le club, puis abonnez-vous', 'lnb-core' ) );
	}
	$choix[] = array( 'https://calendar.google.com/calendar/r?cid=' . rawurlencode( $adresse ), __( 'Avec Google Agenda', 'lnb-core' ), $affiche['name'] ?? __( 'Tout le calendrier, sur un téléphone Android', 'lnb-core' ) );
	$html    = '';
	foreach ( $choix as [ $url, $titre, $aide ] ) {
		$html .= '<li><a href="' . esc_url( $url, array( 'https', 'http', 'webcal' ) ) . '"><strong>' . esc_html( $titre ) . '</strong><span>' . esc_html( $aide ) . '</span></a></li>';
	}
	return '<details class="lnb-abonner" data-lnb-menu><summary class="wp-element-button" aria-label="' . esc_attr__( 'S’abonner à l’agenda', 'lnb-core' ) . '">' . lnb_core_icone( 'calendrier' )
		. '<span>' . esc_html__( 'S’abonner', 'lnb-core' ) . '<span class="lnb-ordinateur-texte"> ' . esc_html__( 'à l’agenda', 'lnb-core' ) . '</span></span></summary><ul>' . $html . '</ul></details>';
}

/* Une date ------------------------------------------------------------------------------------------------------- */

/**
 * « 2 poules de 6, 3 billards », « 3 poules de 6, 5 et 5 ».
 *
 * @param int[] $poules   Nombre de joueurs de chaque poule.
 * @param int   $billards Billards nécessaires.
 */
function lnb_core_format_poules( array $poules, int $billards ): string {
	if ( ! $poules ) {
		return '';
	}
	$nombre = count( $poules );
	$tete   = array_slice( $poules, 0, -1 );
	/* translators: 1: nombre de poules, 2: joueurs par poule. */
	$texte  = sprintf( _n( '%1$d poule de %2$s', '%1$d poules de %2$s', $nombre, 'lnb-core' ), $nombre, 1 === count( array_unique( $poules ) ) ? $poules[0] : implode( ', ', $tete ) . ' ' . __( 'et', 'lnb-core' ) . ' ' . end( $poules ) );
	/* translators: %d: nombre de billards. */
	return $billards ? $texte . ', ' . sprintf( _n( '%d billard', '%d billards', $billards, 'lnb-core' ), $billards ) : $texte;
}

/**
 * Fiche d'une date : où, comment, avec qui.
 *
 * @param array<string, mixed> $tour Ligne.
 */
function lnb_core_fiche_date( array $tour ): string {
	$calendrier = lnb_core_calendrier();
	$dates      = array_map( static fn( int $r ): array => $calendrier['fixtures'][ $r ], $tour['rangs'] ?? array() );
	$infos      = array( array( __( 'Lieu', 'lnb-core' ), lnb_core_lieu( $tour ), $dates && 1 !== count( $tour['clubs'] ) ? __( 'Le club recevant sera précisé sur la convocation.', 'lnb-core' ) : '' ) );
	$poules     = array_merge( array(), ...array_column( $dates, 'pools' ) );
	$format     = lnb_core_format_poules( $poules, (int) array_sum( array_column( $dates, 'tables' ) ) );
	if ( '' !== $format ) {
		/* translators: %s: taille des billards. */
		$infos[] = array( __( 'Format', 'lnb-core' ), $format, '' === $dates[0]['table_size'] ? '' : sprintf( __( 'Billards de %s', 'lnb-core' ), $dates[0]['table_size'] ) );
	}
	$infos[] = array( __( 'Organisation', 'lnb-core' ), '' === $tour['organisation'] ? __( 'Ligue de Normandie', 'lnb-core' ) : $tour['organisation'], $dates ? '' : __( 'Hors du calendrier de la ligue', 'lnb-core' ) );
	$html    = '';
	foreach ( $infos as [ $libelle, $valeur, $detail ] ) {
		$html .= '<div><dt>' . esc_html( $libelle ) . '</dt><dd>' . esc_html( $valeur ) . ( '' === $detail ? '' : '<span>' . esc_html( $detail ) . '</span>' ) . '</dd></div>';
	}
	$html = '<dl class="lnb-fiche-infos">' . $html . '</dl>';

	$equipes = $dates[0]['teams'] ?? array();
	if ( $equipes ) {
		$html .= lnb_core_fiche_liste( $dates[0]['team_count'] > count( $equipes ) ? __( 'Équipes de la ligue', 'lnb-core' ) : __( 'Équipes', 'lnb-core' ), '', array_map( static fn( string $e ): array => array( $e, '', '' ), $equipes ) );
	}
	$convoques = $dates && ! array_filter( $dates, static fn( array $d ): bool => null === $d['convened'] );
	$rangs     = array();
	if ( $convoques ) {
		$rangs = array_merge( ...array_column( $dates, 'convened' ) );
	} elseif ( $dates && 'I' === $tour['kind'] && ! $tour['selon'] && '' !== $dates[0]['competition'] ) {
		// Avant la convocation : les engagés, ceux du comité quand le tour est départemental.
		$comites = array_column( $calendrier['clubs'], 'committee', 'name' );
		$rangs   = array_filter( $calendrier['entrants'][ $dates[0]['competition'] ] ?? array(), static fn( int $r ): bool => in_array( $tour['committee'], array( '', 'Ligue' ), true ) || ( $comites[ $calendrier['players'][ $r ]['club'] ] ?? '' ) === $tour['committee'] );
	}
	if ( $rangs ) {
		$n     = count( $rangs );
		$titre = $convoques
			/* translators: %d: nombre de joueurs. */
			? sprintf( _n( '%d joueur convoqué', '%d joueurs convoqués', $n, 'lnb-core' ), $n )
			/* translators: %d: nombre de joueurs. */
			: sprintf( _n( '%d joueur engagé', '%d joueurs engagés', $n, 'lnb-core' ), $n );
		$note  = $convoques || ! $poules || $n <= array_sum( $poules ) ? '' : __( 'La convocation dira qui joue, et dans quel club.', 'lnb-core' );
		$html .= lnb_core_fiche_liste( $titre, $note, array_map( static fn( int $r ): array => array( $calendrier['players'][ $r ]['name'], $calendrier['players'][ $r ]['club'], lnb_core_adresse_calendrier( 'joueur', lnb_core_cle_courte( $calendrier['players'][ $r ]['id'] ) ) ), array_values( $rangs ) ) );
	}
	if ( $tour['selon'] ) {
		$html .= '<p>' . esc_html__( 'Selon qualification : les joueurs seront connus après les tours précédents.', 'lnb-core' ) . '</p>';
	}
	// La fiche du club qui reçoit : adresse, itinéraire.
	$fiche = 1 === count( $tour['clubs'] ) && $dates ? lnb_core_fiche_du_club( $tour['clubs'][0] ) : '';
	$html .= '<div class="wp-block-buttons">' . lnb_core_bouton( lnb_core_adresse_calendrier( 'agenda', 'date-' . $tour['adresse'] ), __( 'Ajouter à mon agenda', 'lnb-core' ), true, 'agenda' )
		. ( '' === $fiche ? '' : lnb_core_bouton( $fiche, __( 'Venir au club', 'lnb-core' ), false, 'lieu' ) ) . '</div>';
	return lnb_core_bande( 'lnb-fiche-date', 'page', '', '', ( empty( $calendrier['exemple'] ) ? '' : lnb_core_mention_exemple() ) . $html );
}

/**
 * Équipes ou joueurs d'une date.
 *
 * @param string                                         $titre Titre.
 * @param string                                         $note  Phrase, ou rien.
 * @param array<int, array{0: string, 1: string, 2: string}> $noms  Nom, club, adresse.
 */
function lnb_core_fiche_liste( string $titre, string $note, array $noms ): string {
	$html = '';
	// Plus de six noms : deux colonnes sur ordinateur, qui se lisent de haut en bas.
	foreach ( count( $noms ) > 6 ? array_chunk( $noms, (int) ceil( count( $noms ) / 2 ) ) : array( $noms ) as $colonne ) {
		$html .= '<ul>';
		foreach ( $colonne as [ $nom, $club, $url ] ) {
			$texte = '<strong>' . esc_html( $nom ) . '</strong>' . ( '' === $club ? '' : ' <span>' . esc_html( $club ) . '</span>' );
			$html .= '<li>' . ( '' === $url ? $texte : '<a href="' . esc_url( $url ) . '">' . $texte . '</a>' ) . '</li>';
		}
		$html .= '</ul>';
	}
	return '<section class="lnb-fiche-noms"><h2>' . esc_html( $titre ) . '</h2>' . ( '' === $note ? '' : '<p>' . esc_html( $note ) . '</p>' ) . '<div>' . $html . '</div></section>';
}

/**
 * Fiche, sur le site, d'un club du calendrier ; vide si elle n'existe pas.
 *
 * @param string $nom Nom dans le calendrier.
 */
function lnb_core_fiche_du_club( string $nom ): string {
	foreach ( lnb_core_clubs() as $club ) {
		if ( '' !== $club['ville'] && $nom === ( lnb_core_club_calendrier( $club['ville'] )['name'] ?? '' ) ) {
			return $club['url'];
		}
	}
	return '';
}
