<?php
/**
 * Page Calendrier, faite par WordPress : la saison, un joueur, un club, une date, chacun à son adresse.
 *
 * /calendrier/ (la saison), /calendrier/joueur/ et /calendrier/club/ (chercher), /calendrier/joueur/dupont-jean/,
 * /calendrier/club/rouen/, /calendrier/date/libre-r1-tour-2/, /calendrier/snooker/ et /calendrier/agenda/….ics. Aucune
 * page n'est créée dans WordPress : elles sont toutes la page 23, faite par le bloc « Calendrier de la ligue ». Tout
 * marche sans JavaScript ; les filtres sont dans l'adresse, qui se partage.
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
	static fn( $adresse ) => in_array( lnb_core_vue(), array( '', 'saison' ), true ) ? $adresse : lnb_core_adresse_calendrier( lnb_core_vue(), (string) get_query_var( 'lnb_cle' ) )
);
add_filter(
	'document_title_parts',
	static function ( array $titre ): array {
		if ( 'saison' !== lnb_core_vue() && '' !== lnb_core_vue() ) {
			$titre['title'] = lnb_core_calendrier_titre()[0];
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
	$affiche = lnb_core_affiche();
	return match ( lnb_core_vue() ) {
		'snooker' => array( __( 'Calendrier du snooker', 'lnb-core' ), __( 'Les tournois de la ligue, lus sur CueScore.', 'lnb-core' ) ),
		'joueur'  => $affiche ? array( $affiche['name'], $affiche['club'] ) : array( __( 'Les dates d’un joueur', 'lnb-core' ), __( 'Vos tours, vos poules et vos convocations.', 'lnb-core' ) ),
		'club'    => $affiche ? array( $affiche['name'], __( 'Ce que le club reçoit cette saison.', 'lnb-core' ) ) : array( __( 'Les dates d’un club', 'lnb-core' ), __( 'Ce que chaque club reçoit cette saison.', 'lnb-core' ) ),
		'date'    => array( lnb_core_titre_tour( $affiche ), lnb_core_jour( $affiche['start'], $affiche['end'] ) . ' ' . substr( $affiche['end'], 0, 4 ) ),
		default   => array( get_the_title( 23 ), (string) get_post_field( 'post_excerpt', 23 ) ),
	};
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
		'niveau'    => array( __( 'Niveau', 'lnb-core' ), __( 'Tous', 'lnb-core' ), __( 'niveaux', 'lnb-core' ), 'niveau' ),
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
		$retour = '<div class="lnb-retour">' . lnb_core_bouton( lnb_core_adresse_calendrier(), __( 'Tout le calendrier', 'lnb-core' ), false, 'retour' ) . '</div>';
		$mode   = '<span class="lnb-mode lnb-mode-' . esc_attr( sanitize_title( $affiche['mode'] ) ) . '">' . esc_html( $affiche['mode'] ) . '</span>';
		return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( $retour . $mode, $titre, $ligne, '' ) . lnb_core_fiche_date( $affiche ) . '</div>';
	}
	$choix = lnb_core_choix_billard( 'snooker' === $vue );
	if ( 'snooker' === $vue ) {
		return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( '', $titre, $ligne, $choix ) . lnb_core_bloc_snooker() . '</div>';
	}
	$calendrier = lnb_core_calendrier();
	if ( ! $calendrier ) {
		return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( '', $titre, $ligne, $choix )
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
	// Quelques dates se lisent d'un coup d'œil : pas de filtre.
	$filtres = count( $lignes ) > 20 ? lnb_core_calendrier_panneau( $lignes, $choisis ) : '';
	$outils  = lnb_core_calendrier_onglets( $vue, 'saison' === $vue || $affiche )
		. ( 'saison' === $vue ? '' : lnb_core_recherche_nom( $vue, $affiche['name'] ?? lnb_core_nom_cherche() ) )
		. $filtres;

	$corps = '';
	if ( 'saison' !== $vue && ! $affiche ) {
		$corps = lnb_core_noms_proposes( $vue );
	} else {
		$montrees = lnb_core_calendrier_filtrer( $lignes, $choisis );
		// Pour un joueur ou un club, ses changements d'abord ; ceux des autres après ses dates.
		[ $siens, $autres ]  = lnb_core_calendrier_changements( $vue, $affiche );
		[ $avenir, $passes ] = lnb_core_calendrier_mois( $montrees );
		$corps               = $siens . ( $affiche ? lnb_core_calendrier_prochaine( $lignes ) : $autres )
			. lnb_core_calendrier_compte( count( $montrees ), $actifs )
			. $avenir . $passes . ( $affiche ? $autres : '' );
	}
	return '<div class="wp-block-lnb-calendrier">' . lnb_core_calendrier_bandeau( '', $titre, $ligne, $choix . '<div class="lnb-calendrier-outils">' . $outils . '</div>' )
		. lnb_core_bande( 'lnb-calendrier-dates', 'page', '', '', ( empty( $calendrier['exemple'] ) ? '' : lnb_core_mention_exemple() ) . $corps )
		. ( '' === $filtres ? '' : '<div class="lnb-barre-filtre"><button type="button" class="wp-element-button" popovertarget="lnb-filtres" aria-haspopup="dialog">' . lnb_core_icone( 'filtre' ) . esc_html__( 'Filtrer', 'lnb-core' ) . ( $actifs ? ' (' . $actifs . ')' : '' ) . '</button></div>' )
		. lnb_core_calendrier_abonnement( $vue, $affiche ) . '</div>';
}

/**
 * Bandeau de la page.
 *
 * @param string $avant  Au-dessus du titre (balisage échappé).
 * @param string $titre  Titre.
 * @param string $ligne  Ligne dessous, ou rien.
 * @param string $outils Sous le titre (balisage échappé).
 */
function lnb_core_calendrier_bandeau( string $avant, string $titre, string $ligne, string $outils ): string {
	return '<section class="lnb-bandeau"><div class="lnb-colonne">' . $avant . '<h1>' . esc_html( $titre ) . '</h1>' . ( '' === $ligne ? '' : '<p class="lnb-chapeau">' . esc_html( $ligne ) . '</p>' ) . $outils . '</div></section>';
}

/**
 * Onglets « Toute la saison », « Un joueur », « Un club », et le bouton d'abonnement.
 *
 * @param string $vue     Vue affichée.
 * @param bool   $abonner Avec le bouton : pas tant qu'aucun joueur ni club n'est choisi.
 */
function lnb_core_calendrier_onglets( string $vue, bool $abonner ): string {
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
	return '<div class="lnb-onglets"><nav aria-label="' . esc_attr__( 'Vue du calendrier', 'lnb-core' ) . '">' . $html . '</nav>'
		. ( $abonner ? '<button type="button" class="wp-element-button" popovertarget="lnb-abonnement" aria-haspopup="dialog">' . lnb_core_icone( 'calendrier' ) . esc_html__( 'S’abonner à l’agenda', 'lnb-core' ) . '</button>' : '' ) . '</div>';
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
	$ici    = lnb_core_adresse_calendrier( 'saison' === lnb_core_vue() ? '' : lnb_core_vue(), (string) get_query_var( 'lnb_cle' ) );
	$champs = '';
	parse_str( (string) wp_parse_url( $ici, PHP_URL_QUERY ), $parametres );
	foreach ( $parametres as $nom => $valeur ) {
		$champs .= '<input type="hidden" name="' . esc_attr( (string) $nom ) . '" value="' . esc_attr( (string) $valeur ) . '">';
	}
	if ( count( array_intersect( array( 'I', 'E' ), array_column( $lignes, 'kind' ) ) ) > 1 ) {
		$options = '';
		foreach (
			array(
				''  => __( 'Tous', 'lnb-core' ),
				'i' => __( 'Individuel', 'lnb-core' ),
				'e' => __( 'Par équipes', 'lnb-core' ),
			) as $valeur => $libelle
		) {
			$options .= '<option value="' . $valeur . '"' . selected( $valeur, $choisis['format'][0] ?? '', false ) . '>' . esc_html( $libelle ) . '</option>';
		}
		$champs .= '<div class="lnb-champ"><label for="lnb-format">' . esc_html__( 'Format', 'lnb-core' ) . '</label><select id="lnb-format" name="format" data-lnb-liste>' . $options . '</select></div>';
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
		. lnb_core_panneau_tete( 'lnb-filtres', __( 'Filtrer', 'lnb-core' ) ) . $champs . '<button type="submit" class="wp-element-button">' . esc_html__( 'Afficher', 'lnb-core' ) . '</button></form>';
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
		1                  => $choix[ $coches[0] ],
		default            => count( $coches ) . ' ' . $pluriel,
	};
	return '<div class="lnb-champ"><span class="lnb-champ-libelle" id="lnb-' . esc_attr( $nom ) . '-libelle">' . esc_html( $libelle ) . '</span><details class="lnb-cases" data-lnb-cases="' . esc_attr( $nom ) . '" data-tous="' . esc_attr( $tous ) . '" data-pluriel="' . esc_attr( $pluriel ) . '">'
		. '<summary class="lnb-liste-champ" aria-describedby="lnb-' . esc_attr( $nom ) . '-libelle">' . esc_html( $resume ) . '</summary><div class="lnb-liste-choix" role="group" aria-labelledby="lnb-' . esc_attr( $nom ) . '-libelle">' . $cases . '</div></details></div>';
}

/**
 * Noms proposés avant d'avoir choisi : tous les clubs, ou les joueurs qui ressemblent au nom écrit.
 *
 * @param string $vue « joueur » ou « club ».
 */
function lnb_core_noms_proposes( string $vue ): string {
	$cherche = lnb_core_nom_cherche();
	$noms    = lnb_core_noms_trouves( $vue, $cherche );
	$avant   = '';
	if ( ! $noms && '' !== $cherche ) {
		$avant = '<p>' . esc_html( 'club' === $vue ? __( 'Aucun club à ce nom.', 'lnb-core' ) : __( 'Aucun joueur à ce nom. Essayez le nom de famille seul.', 'lnb-core' ) ) . '</p>';
	}
	if ( ! $noms && 'club' === $vue ) {
		$noms = lnb_core_calendrier()['clubs'];
	}
	if ( ! $noms ) {
		return '' === $avant ? '<p>' . esc_html__( 'Écrivez votre nom ci-dessus pour voir vos dates et les ajouter à votre agenda.', 'lnb-core' ) . '</p>' : $avant;
	}
	$html = '';
	foreach ( array_slice( $noms, 0, 40 ) as $n ) {
		$html .= '<li><a href="' . esc_url( lnb_core_adresse_calendrier( $vue, lnb_core_cle_courte( $n['id'] ) ) ) . '"><strong>' . esc_html( $n['name'] ) . '</strong> ' . esc_html( 'club' === $vue ? $n['committee'] : $n['club'] ) . '</a></li>';
	}
	return $avant . '<ul class="wp-block-list is-style-lnb-liens lnb-noms">' . $html . '</ul>';
}

/**
 * Changements publiés depuis moins d'une semaine : ceux du joueur ou du club d'abord, les autres repliés.
 *
 * @param string               $vue     Vue.
 * @param array<string, mixed> $affiche Joueur ou club affiché.
 * @return array{0: string, 1: string} Les siens, les autres.
 */
function lnb_core_calendrier_changements( string $vue, array $affiche ): array {
	$recents = array_filter( lnb_core_calendrier()['changes'], static fn( array $c ): bool => (int) strtotime( $c['on'] ) > time() - WEEK_IN_SECONDS );
	$siens   = array_filter( $recents, static fn( array $c ): bool => $affiche && ( 'joueur' === $vue ? array_intersect( $c['fixtures'], $affiche['fixtures'] ) : in_array( $affiche['id'], $c['clubs'], true ) ) );
	$autres  = array_diff_key( $recents, $siens );
	$liste   = static function ( array $changements ): string {
		$html = '';
		foreach ( $changements as $c ) {
			$tour  = $c['fixtures'] ? lnb_core_index_dates()['tours'][ $c['fixtures'][0] ] : '';
			$texte = '<strong>' . esc_html( $c['title'] ) . '</strong> <span>' . ( '' === $c['was'] ? '' : '<s>' . esc_html( $c['was'] ) . '</s> ' ) . '<b>' . esc_html( $c['now'] ) . '</b>' . ( '' === $c['place'] ? '' : esc_html( ', ' . $c['place'] ) ) . '</span>';
			$html .= '<li>' . ( '' === $tour ? '<span>' . $texte . '</span>' : '<a href="' . esc_url( lnb_core_adresse_calendrier( 'date', $tour ) ) . '">' . $texte . '</a>' ) . '</li>';
		}
		return '<ul class="wp-block-list is-style-lnb-liens lnb-changements">' . $html . '</ul>';
	};
	$html    = array( '', '' );
	if ( $siens ) {
		$n = count( $siens );
		/* translators: %d: nombre de dates. */
		$html[0] = '<section class="lnb-changes"><h2>' . esc_html( sprintf( _n( '%d date a changé cette semaine', '%d dates ont changé cette semaine', $n, 'lnb-core' ), $n ) ) . '</h2>' . $liste( $siens ) . '</section>';
	}
	if ( $autres ) {
		$n     = count( $autres );
		$titre = $siens
			/* translators: %d: nombre de changements. */
			? sprintf( _n( '%d autre changement cette semaine', '%d autres changements cette semaine', $n, 'lnb-core' ), $n )
			/* translators: %d: nombre de changements. */
			: sprintf( _n( '%d changement cette semaine', '%d changements cette semaine', $n, 'lnb-core' ), $n );
		$html[1] = '<details class="lnb-replie"><summary>' . esc_html( $titre ) . '</summary>' . $liste( $autres ) . '</details>';
	}
	return $html;
}

/**
 * Prochaine date d'un joueur ou d'un club, en grand.
 *
 * @param array<int, array<string, mixed>> $lignes Ses dates.
 */
function lnb_core_calendrier_prochaine( array $lignes ): string {
	$aujourdhui = wp_date( 'Y-m-d' );
	$lignes     = array_filter( $lignes, static fn( array $l ): bool => $l['end'] >= $aujourdhui );
	usort( $lignes, static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] ) );
	if ( ! $lignes ) {
		return '';
	}
	$l     = $lignes[0];
	$infos = array( lnb_core_lieu( $l ), $l['poules'], empty( $l['convoque'] ) ? ( $l['selon'] ? __( 'selon qualification', 'lnb-core' ) : '' ) : __( 'convocation envoyée', 'lnb-core' ) );
	return '<section class="lnb-prochaine"><h2>' . esc_html__( 'Prochaine date', 'lnb-core' ) . '</h2><a href="' . esc_url( lnb_core_adresse_calendrier( 'date', $l['adresse'] ) ) . '"><span class="lnb-prochaine-jour">' . esc_html( lnb_core_jour( $l['start'], $l['end'] ) ) . '</span><span><strong>' . esc_html( lnb_core_titre_tour( $l ) ) . '</strong><span>' . esc_html( implode( ', ', array_filter( $infos ) ) ) . '</span></span>' . lnb_core_icone( 'chevron', 22 ) . '</a></section>';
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

/**
 * « Saison 2026-2027, 257 dates. Mis à jour le 5 octobre 2026. »
 *
 * @param int $nombre Dates montrées.
 * @param int $actifs Filtres actifs.
 */
function lnb_core_calendrier_compte( int $nombre, int $actifs ): string {
	$calendrier = lnb_core_calendrier();
	$texte      = $nombre
		/* translators: 1: saison, 2: nombre de dates. */
		? sprintf( _n( 'Saison %1$s, %2$d date.', 'Saison %1$s, %2$d dates.', $nombre, 'lnb-core' ), $calendrier['season'], $nombre )
		: ( $actifs ? __( 'Aucune date avec ces filtres.', 'lnb-core' ) : __( 'Aucune date cette saison.', 'lnb-core' ) );
	$publie     = (int) strtotime( substr( $calendrier['published_at'], 0, 10 ) . ' 12:00 UTC' );
	if ( '' !== $calendrier['published_at'] && $publie ) {
		/* translators: %s: jour. */
		$texte .= ' ' . sprintf( __( 'Mis à jour le %s.', 'lnb-core' ), wp_date( 'j F Y', $publie, new DateTimeZone( 'UTC' ) ) );
	}
	$tout = lnb_core_adresse_calendrier( 'saison' === lnb_core_vue() ? '' : lnb_core_vue(), (string) get_query_var( 'lnb_cle' ) );
	return '<p class="lnb-calendrier-compte">' . esc_html( $texte ) . ( $actifs ? ' <a class="lnb-lien-fort" href="' . esc_url( $tout ) . '">' . esc_html__( 'Effacer les filtres', 'lnb-core' ) . '</a>' : '' ) . '</p>';
}

/**
 * Les dates par mois, puis par jour. Un week-end est écrit à chacun de ses jours ; les jours passés sont repliés.
 *
 * @param array<int, array<string, mixed>> $lignes Lignes.
 * @return array{0: string, 1: string} Dates à venir, dates passées.
 */
function lnb_core_calendrier_mois( array $lignes ): array {
	$jours = array();
	foreach ( $lignes as $l ) {
		$debut  = (int) strtotime( $l['start'] . ' 12:00 UTC' );
		$nombre = (int) round( ( (int) strtotime( $l['end'] . ' 12:00 UTC' ) - $debut ) / DAY_IN_SECONDS ) + 1;
		for ( $n = 0; $n < ( $nombre > 3 ? 1 : $nombre ); $n++ ) {
			$jour = gmdate( 'Y-m-d', $debut + $n * DAY_IN_SECONDS );
			// Plus long que trois jours : une seule fois, sous sa période.
			$jours[ $nombre > 3 ? $l['start'] . '|' . $l['end'] : $jour . '|' . $jour ][] = $l;
		}
	}
	ksort( $jours );
	$aujourdhui = wp_date( 'Y-m-d' );
	$parties    = array(
		'passe'  => array(),
		'avenir' => array(),
	);
	foreach ( $jours as $jour => $tours ) {
		$parties[ substr( $jour, 11 ) < $aujourdhui ? 'passe' : 'avenir' ][ substr( $jour, 0, 7 ) ][ $jour ] = $tours;
	}
	$tete  = '<div class="lnb-tours-tete" aria-hidden="true"><span>' . implode( '</span><span>', array_map( 'esc_html', array( __( 'Mode de jeu', 'lnb-core' ), __( 'Catégorie', 'lnb-core' ), __( 'Phase', 'lnb-core' ), __( 'Club recevant', 'lnb-core' ), __( 'Poules', 'lnb-core' ) ) ) ) . '</span></div>';
	$ecrire = static function ( array $mois ) use ( $tete ): string {
		$html = '';
		foreach ( $mois as $cle => $jours ) {
			$html .= '<section class="lnb-mois"><h2>' . esc_html( ucfirst( (string) wp_date( 'F Y', (int) strtotime( $cle . '-15 12:00 UTC' ), new DateTimeZone( 'UTC' ) ) ) ) . '</h2>' . $tete;
			foreach ( $jours as $jour => $tours ) {
				$html .= '<h3 class="lnb-jour">' . esc_html( lnb_core_jour( substr( $jour, 0, 10 ), substr( $jour, 11 ) ) ) . '</h3><ul class="lnb-tours">' . implode( '', array_map( 'lnb_core_ligne_tour', $tours ) ) . '</ul>';
			}
			$html .= '</section>';
		}
		return $html;
	};
	$passe = $parties['passe'] ? '<details class="lnb-replie"' . ( $parties['avenir'] ? '' : ' open' ) . '><summary>' . esc_html__( 'Dates passées', 'lnb-core' ) . '</summary>' . $ecrire( $parties['passe'] ) . '</details>' : '';
	return array( $ecrire( $parties['avenir'] ), $passe );
}

/**
 * Fenêtre d'abonnement : l'agenda de la vue, puis les autres.
 *
 * @param string               $vue     Vue.
 * @param array<string, mixed> $affiche Joueur ou club affiché.
 */
function lnb_core_calendrier_abonnement( string $vue, array $affiche ): string {
	$cle      = $affiche ? $affiche['id'] : 'saison';
	$adresse  = lnb_core_adresse_calendrier( 'agenda', $cle );
	$abonner  = (string) preg_replace( '/^https?:/', 'webcal:', $adresse );
	$boutons  = '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $abonner, array( 'webcal' ) ) . '">' . esc_html__( 'iPhone, Outlook', 'lnb-core' ) . '</a></div>'
		. '<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' . esc_url( 'https://calendar.google.com/calendar/r?cid=' . rawurlencode( $abonner ) ) . '">' . esc_html__( 'Google Agenda', 'lnb-core' ) . '</a></div>';
	$autres   = array();
	if ( $affiche ) {
		$autres[ lnb_core_adresse_calendrier() ] = __( 'Tout le calendrier', 'lnb-core' );
	}
	$autres[ lnb_core_adresse_calendrier( 'joueur' ) ] = __( 'Les dates d’un joueur', 'lnb-core' );
	$autres[ lnb_core_adresse_calendrier( 'club' ) ]   = __( 'Ce que reçoit un club', 'lnb-core' );
	$liens    = '';
	foreach ( $autres as $url => $libelle ) {
		$liens .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $libelle ) . '</a></li>';
	}
	return '<div class="lnb-panneau lnb-abonnement" id="lnb-abonnement" popover role="dialog" aria-label="' . esc_attr__( 'S’abonner à l’agenda', 'lnb-core' ) . '">' . lnb_core_panneau_tete( 'lnb-abonnement', __( 'S’abonner à l’agenda', 'lnb-core' ) )
		. '<p><strong>' . esc_html( $affiche ? $affiche['name'] : __( 'Tout le calendrier de la ligue', 'lnb-core' ) ) . '</strong><br>' . esc_html__( 'Ajouté une fois, il suit les changements de date.', 'lnb-core' ) . '</p>'
		. '<div class="wp-block-buttons">' . $boutons . '</div><p class="lnb-abonnement-autres">' . esc_html__( 'Un autre agenda :', 'lnb-core' ) . '</p><ul class="wp-block-list is-style-lnb-liens">' . $liens . '</ul></div>';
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
	$infos      = array( array( __( 'Lieu', 'lnb-core' ), lnb_core_lieu( $tour ), $dates && 1 !== count( $tour['clubs'] ) ? __( 'La convocation précisera le club.', 'lnb-core' ) : '' ) );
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
	$html = '<dl class="lnb-fiche-infos">' . $html . '</dl><div class="wp-block-buttons">' . lnb_core_bouton( lnb_core_adresse_calendrier( 'agenda', 'date-' . $tour['adresse'] ), __( 'Ajouter à l’agenda', 'lnb-core' ), true, 'calendrier' );
	// La fiche du club qui reçoit : adresse, itinéraire.
	$fiche = 1 === count( $tour['clubs'] ) && $dates ? lnb_core_fiche_du_club( $tour['clubs'][0] ) : '';
	$html .= ( '' === $fiche ? '' : lnb_core_bouton( $fiche, __( 'Venir au club', 'lnb-core' ), false, 'lieu' ) ) . '</div>';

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
	foreach ( $noms as [ $nom, $club, $url ] ) {
		$texte = '<strong>' . esc_html( $nom ) . '</strong>' . ( '' === $club ? '' : ' <span>' . esc_html( $club ) . '</span>' );
		$html .= '<li>' . ( '' === $url ? $texte : '<a href="' . esc_url( $url ) . '">' . $texte . '</a>' ) . '</li>';
	}
	return '<section class="lnb-fiche-noms"><h2>' . esc_html( $titre ) . '</h2>' . ( '' === $note ? '' : '<p>' . esc_html( $note ) . '</p>' ) . '<ul>' . $html . '</ul></section>';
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
