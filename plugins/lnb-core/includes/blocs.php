<?php
/**
 * Blocs de la ligue, rendus par le serveur : liste des clubs, fiche d'un club, prochaines dates.
 *
 * Balisage nu et classes lnb- : la mise en forme est dans le thème. Ces blocs restent provisoires tant que les
 * maquettes des pages Clubs et Calendrier ne sont pas livrées.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Blocs : nom => titre, description, attributs, rendu.
 *
 * @return array<string, array<string, mixed>>
 */
function lnb_core_blocs(): array {
	return array(
		'lnb/clubs'            => array(
			'title'           => __( 'Liste des clubs', 'lnb-core' ),
			'description'     => __( 'Tous les clubs, par département, avec leurs billards.', 'lnb-core' ),
			'icon'            => 'location',
			'attributes'      => array(
				'discipline' => array(
					'type'    => 'string',
					'default' => '',
				),
			),
			'render_callback' => 'lnb_core_bloc_clubs',
		),
		'lnb/club'             => array(
			'title'           => __( 'Fiche du club', 'lnb-core' ),
			'description'     => __( 'Adresse, billards et liens du club affiché.', 'lnb-core' ),
			'icon'            => 'id',
			'attributes'      => array(),
			'uses_context'    => array( 'postId', 'postType' ),
			'render_callback' => 'lnb_core_bloc_club',
		),
		'lnb/prochaines-dates' => array(
			'title'           => __( 'Prochaines dates', 'lnb-core' ),
			'description'     => __( 'Les prochaines dates du calendrier de la ligue.', 'lnb-core' ),
			'icon'            => 'calendar-alt',
			'attributes'      => array(
				'titre'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'nombre'  => array(
					'type'    => 'integer',
					'default' => 5,
				),
				'mode'    => array(
					'type'    => 'string',
					'default' => '',
				),
				'exemple' => array(
					'type'    => 'boolean',
					'default' => false,
				),
			),
			'render_callback' => 'lnb_core_bloc_dates',
		),
	);
}

/**
 * Enregistre les blocs, et leur aperçu dans l'éditeur (assets/blocs.js).
 */
function lnb_core_enregistrer_blocs(): void {
	wp_register_script( 'lnb-core-blocs', LNB_CORE_URL . 'assets/blocs.js', array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render' ), LNB_CORE_VERSION, true );
	$liste = array();
	foreach ( lnb_core_blocs() as $nom => $bloc ) {
		register_block_type(
			$nom,
			$bloc + array(
				'api_version'           => 3,
				'category'              => 'widgets',
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'lnb-core-blocs' ),
			)
		);
		$liste[ $nom ] = array_intersect_key( $bloc, array_flip( array( 'title', 'description', 'icon', 'attributes' ) ) );
	}
	wp_add_inline_script( 'lnb-core-blocs', 'window.lnbBlocs = ' . wp_json_encode( $liste ) . ';', 'before' );
}
add_action( 'init', 'lnb_core_enregistrer_blocs' );

/**
 * Bloc « Liste des clubs ».
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_clubs( array $attributs ): string {
	$html       = '';
	$discipline = (string) $attributs['discipline'];
	// Par discipline, la liste se place sous un titre de section de la page ; entière, elle est la page.
	$niveau = '' === $discipline ? 'h2' : 'h3';
	foreach ( lnb_core_clubs_par_departement() as $departement => $clubs ) {
		if ( '' !== $discipline ) {
			$clubs = array_filter( $clubs, static fn( array $c ): bool => in_array( $discipline, array_map( 'sanitize_title', $c['disciplines'] ), true ) );
		}
		if ( ! $clubs ) {
			continue;
		}
		$lignes = '';
		foreach ( $clubs as $club ) {
			$lignes .= sprintf(
				'<li class="lnb-ligne"><a href="%1$s"><strong class="lnb-ligne-titre">%2$s</strong><span class="lnb-ligne-lieu">%3$s</span><span class="lnb-ligne-detail">%4$s</span></a></li>',
				esc_url( $club['url'] ),
				esc_html( $club['nom'] ),
				esc_html( $club['ville'] ),
				esc_html( implode( ', ', $club['disciplines'] ) )
			);
		}
		$html .= sprintf( '<section class="lnb-groupe"><%4$s id="%1$s">%2$s</%4$s><ul class="lnb-lignes">%3$s</ul></section>', esc_attr( sanitize_title( $departement ) ), esc_html( $departement ), $lignes, $niveau );
	}
	return '' === $html ? '' : '<div class="wp-block-lnb-clubs lnb-groupes">' . $html . '</div>';
}

/**
 * Bloc « Fiche du club » : lignes libellé et valeur, puis les liens.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 * @param string               $contenu   Contenu (vide).
 * @param WP_Block             $bloc      Bloc, avec la fiche affichée en contexte.
 */
function lnb_core_bloc_club( array $attributs, string $contenu, WP_Block $bloc ): string {
	$id = (int) ( $bloc->context['postId'] ?? get_the_ID() );
	if ( 'lnb_club' !== get_post_type( $id ) ) {
		return '';
	}
	$club    = lnb_core_club( $id );
	$adresse = trim( implode( ', ', array_filter( array( $club['adresse'], trim( $club['code_postal'] . ' ' . $club['ville'] ) ) ) ) );
	$lignes  = array(
		__( 'Adresse', 'lnb-core' )      => $adresse,
		__( 'Département', 'lnb-core' )  => implode( ', ', $club['departements'] ),
		__( 'Billards', 'lnb-core' )     => implode( ', ', $club['billards'] ),
		__( 'Accès', 'lnb-core' )        => '1' === $club['acces_handicape'] ? __( 'Salle accessible en fauteuil', 'lnb-core' ) : '',
		__( 'Numéro FFB', 'lnb-core' )   => $club['numero'],
	);
	$html    = '';
	foreach ( array_filter( $lignes ) as $libelle => $valeur ) {
		$html .= '<div><dt>' . esc_html( $libelle ) . '</dt><dd>' . esc_html( $valeur ) . '</dd></div>';
	}
	$liens = array();
	if ( '' !== $club['site'] ) {
		$liens[ $club['site'] ] = str_contains( $club['site'], 'facebook.com' ) ? __( 'Page Facebook du club', 'lnb-core' ) : __( 'Site du club', 'lnb-core' );
	}
	if ( '' !== $club['adresse'] ) {
		$liens[ 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $club['nom'] . ', ' . $adresse ) ] = __( 'Itinéraire', 'lnb-core' );
	}
	if ( '' !== $club['fiche_ffb'] ) {
		$liens[ $club['fiche_ffb'] ] = __( 'Fiche FFB', 'lnb-core' );
	}
	$boutons = '';
	foreach ( $liens as $url => $libelle ) {
		$boutons .= sprintf( '<div class="wp-block-button%3$s"><a class="wp-block-button__link wp-element-button" href="%1$s">%2$s</a></div>', esc_url( $url ), esc_html( $libelle ), '' === $boutons ? '' : ' is-style-outline' );
	}
	return '<div class="wp-block-lnb-club"><dl class="lnb-fiche">' . $html . '</dl><div class="wp-block-buttons is-layout-flex">' . $boutons . '</div></div>'
		. lnb_core_liste_dates( lnb_core_prochaines_dates( 5, '', $club['ville'] ), __( 'Prochaines réceptions', 'lnb-core' ) );
}

/**
 * Bloc « Prochaines dates ».
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_dates( array $attributs ): string {
	$dates = $attributs['exemple'] ? lnb_core_dates_exemple() : lnb_core_prochaines_dates( max( 1, (int) $attributs['nombre'] ), (string) $attributs['mode'] );
	return lnb_core_liste_dates( $dates, (string) $attributs['titre'] );
}

/**
 * Liste de dates : jour, compétition, lieu. Une ligne entière mène à sa fiche dans le calendrier.
 *
 * @param array<int, array<string, mixed>> $dates Lignes.
 * @param string                           $titre Titre de la section, ou rien.
 */
function lnb_core_liste_dates( array $dates, string $titre = '' ): string {
	if ( ! $dates ) {
		return '';
	}
	$html = '';
	foreach ( $dates as $date ) {
		$debut = (int) strtotime( $date['start'] . ' 12:00 UTC' );
		$fin   = (int) strtotime( ( empty( $date['end'] ) ? $date['start'] : $date['end'] ) . ' 12:00 UTC' );
		$utc   = new DateTimeZone( 'UTC' );
		$jour  = $debut === $fin
			? wp_date( 'l j F', $debut, $utc )
			/* translators: 1: premier jour, 2: dernier jour. */
			: sprintf( __( '%1$s au %2$s', 'lnb-core' ), wp_date( 'j', $debut, $utc ) . ( wp_date( 'm', $debut, $utc ) === wp_date( 'm', $fin, $utc ) ? '' : ' ' . wp_date( 'F', $debut, $utc ) ), wp_date( 'j F', $fin, $utc ) );
		$corps = sprintf(
			'<time class="lnb-ligne-date" datetime="%1$s">%2$s</time><strong class="lnb-ligne-titre"><span class="lnb-mode lnb-mode-%3$s">%4$s</span> %5$s</strong><span class="lnb-ligne-lieu">%6$s</span>',
			esc_attr( $date['start'] ),
			esc_html( $jour ),
			esc_attr( sanitize_title( $date['mode'] ?? '' ) ),
			esc_html( $date['mode'] ?? '' ),
			esc_html( $date['title'] ?? '' ),
			esc_html( $date['host'] ?? '' )
		);
		$url   = isset( $date['rang'] ) ? lnb_core_adresse_calendrier( array( 'd' => 'f' . $date['rang'] ) ) : '';
		$html .= '<li class="lnb-ligne">' . ( $url ? '<a href="' . esc_url( $url ) . '">' . $corps . '</a>' : '<span>' . $corps . '</span>' ) . '</li>';
	}
	return '<section class="wp-block-lnb-prochaines-dates">' . ( '' === $titre ? '' : '<h2>' . esc_html( $titre ) . '</h2>' ) . '<ul class="lnb-lignes lnb-dates">' . $html . '</ul></section>';
}
