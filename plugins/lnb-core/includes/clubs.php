<?php
/**
 * Fiches des clubs : type de contenu lnb_club, département et disciplines, formulaire de la fiche.
 *
 * La page « Clubs » (/clubs/) est une page normale qui contient le bloc lnb/clubs ; chaque fiche a son adresse
 * dessous (/clubs/billard-club-de-bernay/).
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Champs d'une fiche : méta => libellé, type.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function lnb_core_champs_club(): array {
	return array(
		'lnb_numero'          => array( __( 'Numéro FFB', 'lnb-core' ), 'text' ),
		'lnb_adresse'         => array( __( 'Adresse de la salle', 'lnb-core' ), 'text' ),
		'lnb_code_postal'     => array( __( 'Code postal', 'lnb-core' ), 'text' ),
		'lnb_ville'           => array( __( 'Ville', 'lnb-core' ), 'text' ),
		'lnb_salle'           => array( __( 'Salle (municipale, privée…)', 'lnb-core' ), 'text' ),
		'lnb_labels'          => array( __( 'Labels de la fédération', 'lnb-core' ), 'text' ),
		'lnb_email'           => array( __( 'E-mail du club, jamais celui d’une personne', 'lnb-core' ), 'email' ),
		'lnb_site'            => array( __( 'Site ou page du club', 'lnb-core' ), 'url' ),
		'lnb_fiche_ffb'       => array( __( 'Fiche sur le site de la FFB', 'lnb-core' ), 'url' ),
		'lnb_acces_handicape' => array( __( 'Salle accessible en fauteuil', 'lnb-core' ), 'checkbox' ),
	);
}

/**
 * Types de billards : fin de la méta lnb_billards_… => libellé.
 *
 * @return array<string, string>
 */
function lnb_core_billards(): array {
	return array(
		'carambole_310'   => __( 'Carambole 3,10 m', 'lnb-core' ),
		'carambole_280'   => __( 'Carambole 2,80 m', 'lnb-core' ),
		'carambole_autre' => __( 'Carambole, autre taille', 'lnb-core' ),
		'blackball'       => __( 'Blackball', 'lnb-core' ),
		'snooker'         => __( 'Snooker', 'lnb-core' ),
		'americain'       => __( 'Américain', 'lnb-core' ),
	);
}

/**
 * Type de contenu et taxonomies.
 */
function lnb_core_enregistrer_clubs(): void {
	register_post_type(
		'lnb_club',
		array(
			'labels'       => array(
				'name'          => __( 'Clubs', 'lnb-core' ),
				'singular_name' => __( 'Club', 'lnb-core' ),
				'add_new_item'  => __( 'Ajouter un club', 'lnb-core' ),
				'edit_item'     => __( 'Modifier le club', 'lnb-core' ),
				'view_item'     => __( 'Voir le club', 'lnb-core' ),
				'all_items'     => __( 'Tous les clubs', 'lnb-core' ),
				'search_items'  => __( 'Chercher un club', 'lnb-core' ),
				'not_found'     => __( 'Aucun club', 'lnb-core' ),
			),
			'public'       => true,
			'has_archive'  => false,
			'show_in_rest' => true,
			'menu_icon'    => 'dashicons-location',
			'menu_position' => 20,
			'supports'     => array( 'title', 'editor', 'thumbnail', 'revisions' ),
			'rewrite'      => array(
				'slug'       => 'clubs',
				'with_front' => false,
			),
		)
	);

	$taxonomies = array(
		'lnb_departement' => array( __( 'Départements', 'lnb-core' ), __( 'Département', 'lnb-core' ) ),
		'lnb_discipline'  => array( __( 'Disciplines', 'lnb-core' ), __( 'Discipline', 'lnb-core' ) ),
	);
	foreach ( $taxonomies as $nom => [ $pluriel, $singulier ] ) {
		register_taxonomy(
			$nom,
			'lnb_club',
			array(
				'labels'             => array(
					'name'          => $pluriel,
					'singular_name' => $singulier,
				),
				'public'             => false,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'show_admin_column'  => true,
				'hierarchical'       => true,
			)
		);
	}
}
add_action( 'init', 'lnb_core_enregistrer_clubs' );

/**
 * Données d'un club, prêtes à échapper.
 *
 * @param int $id ID de la fiche.
 * @return array<string, mixed>
 */
function lnb_core_club( int $id ): array {
	$club = array(
		'id'  => $id,
		'nom' => get_the_title( $id ),
		'url' => (string) get_permalink( $id ),
	);
	foreach ( array_keys( lnb_core_champs_club() ) as $cle ) {
		$club[ substr( $cle, 4 ) ] = (string) get_post_meta( $id, $cle, true );
	}
	$club['billards'] = array();
	foreach ( array_keys( lnb_core_billards() ) as $cle ) {
		$nombre = (int) get_post_meta( $id, 'lnb_billards_' . $cle, true );
		if ( $nombre > 0 ) {
			$club['billards'][ $cle ] = $nombre;
		}
	}
	foreach ( array( 'departement', 'discipline' ) as $taxonomie ) {
		$termes                     = get_the_terms( $id, 'lnb_' . $taxonomie );
		$club[ $taxonomie . 's' ] = is_array( $termes ) ? wp_list_pluck( $termes, 'name' ) : array();
	}
	return $club;
}

/**
 * Formulaire de la fiche, entre le nom et le texte de présentation.
 *
 * @param WP_Post $club Fiche.
 */
function lnb_core_boite_club( WP_Post $club ): void {
	if ( 'lnb_club' !== $club->post_type ) {
		return;
	}
	echo '<div id="lnb-club" class="postbox"><div class="inside">';
	lnb_core_formulaire_club( $club );
	echo '</div></div><h2>' . esc_html__( 'Présentation du club (facultatif)', 'lnb-core' ) . '</h2>';
}
add_action( 'edit_form_after_title', 'lnb_core_boite_club' );

/**
 * Champs du formulaire.
 *
 * @param WP_Post $club Fiche.
 */
function lnb_core_formulaire_club( WP_Post $club ): void {
	wp_nonce_field( 'lnb_club', 'lnb_club_jeton' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( lnb_core_champs_club() as $cle => [ $libelle, $type ] ) {
		$valeur = (string) get_post_meta( $club->ID, $cle, true );
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%1$s" value="%4$s"%5$s></td></tr>',
			esc_attr( $cle ),
			esc_html( $libelle ),
			esc_attr( $type ),
			esc_attr( 'checkbox' === $type ? '1' : $valeur ),
			'checkbox' === $type ? checked( $valeur, '1', false ) : ' class="large-text"'
		);
	}
	foreach ( lnb_core_billards() as $cle => $libelle ) {
		printf(
			'<tr><th scope="row"><label for="lnb_billards_%1$s">%2$s</label></th><td><input type="number" min="0" max="99" id="lnb_billards_%1$s" name="lnb_billards_%1$s" value="%3$s" class="small-text"></td></tr>',
			esc_attr( $cle ),
			esc_html( $libelle ),
			esc_attr( (string) get_post_meta( $club->ID, 'lnb_billards_' . $cle, true ) )
		);
	}
	echo '</tbody></table>';
}

/**
 * Enregistrement du formulaire.
 *
 * @param int $id ID de la fiche.
 */
function lnb_core_enregistrer_club( int $id ): void {
	$jeton = isset( $_POST['lnb_club_jeton'] ) ? sanitize_text_field( wp_unslash( $_POST['lnb_club_jeton'] ) ) : '';
	if ( ! wp_verify_nonce( $jeton, 'lnb_club' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( lnb_core_champs_club() as $cle => $champ ) {
		$valeur = isset( $_POST[ $cle ] ) ? trim( (string) wp_unslash( $_POST[ $cle ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nettoyé à la ligne suivante.
		update_post_meta( $id, $cle, 'url' === $champ[1] ? esc_url_raw( $valeur, array( 'https', 'http' ) ) : ( 'email' === $champ[1] ? sanitize_email( $valeur ) : sanitize_text_field( $valeur ) ) );
	}
	foreach ( array_keys( lnb_core_billards() ) as $cle ) {
		$nombre = isset( $_POST[ 'lnb_billards_' . $cle ] ) ? absint( $_POST[ 'lnb_billards_' . $cle ] ) : 0;
		update_post_meta( $id, 'lnb_billards_' . $cle, $nombre ? (string) $nombre : '' );
	}
}
add_action( 'save_post_lnb_club', 'lnb_core_enregistrer_club' );

/**
 * Tous les clubs publiés, par département puis par ville.
 *
 * @return array<int, array<string, mixed>>
 */
function lnb_core_clubs(): array {
	$ids   = get_posts(
		array(
			'post_type'   => 'lnb_club',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	$clubs = array_map( 'lnb_core_club', $ids );
	usort( $clubs, static fn( array $a, array $b ): int => array( $a['departements'][0] ?? '', sanitize_title( $a['ville'] ) ) <=> array( $b['departements'][0] ?? '', sanitize_title( $b['ville'] ) ) );
	return $clubs;
}

/* Affichage --------------------------------------------------------------------------------------------------- */

/**
 * Billards d'un club, en toutes lettres : « Carambole : 2 de 3,10 m, 7 de 2,80 m », « Blackball : 1 ».
 *
 * @param array<string, int> $billards Type => nombre.
 * @return string[]
 */
function lnb_core_billards_en_lignes( array $billards ): array {
	$tailles = array(
		/* translators: %d: nombre de billards. */
		'carambole_310'   => __( '%d de 3,10 m', 'lnb-core' ),
		/* translators: %d: nombre de billards. */
		'carambole_280'   => __( '%d de 2,80 m', 'lnb-core' ),
		/* translators: %d: nombre de billards. */
		'carambole_autre' => __( '%d d’une autre taille', 'lnb-core' ),
	);
	$carambole = array();
	$lignes    = array();
	foreach ( $billards as $cle => $nombre ) {
		if ( isset( $tailles[ $cle ] ) ) {
			$carambole[] = sprintf( $tailles[ $cle ], $nombre );
		} else {
			$lignes[] = lnb_core_billards()[ $cle ] . ' : ' . $nombre;
		}
	}
	return $carambole ? array_merge( array( __( 'Carambole', 'lnb-core' ) . ' : ' . implode( ', ', $carambole ) ), $lignes ) : $lignes;
}

/**
 * Tableau des clubs : la ligne entière mène à la fiche ; sur téléphone, une carte par club.
 *
 * @param array<int, array<string, mixed>> $clubs Clubs.
 */
function lnb_core_tableau_clubs( array $clubs ): string {
	$colonnes = array_diff_key( lnb_core_billards(), array( 'carambole_autre' => 1 ) );
	$html     = '';
	foreach ( $clubs as $club ) {
		$nombres = '';
		foreach ( array_keys( $colonnes ) as $cle ) {
			$nombres .= '<td class="lnb-nombre">' . esc_html( (string) ( $club['billards'][ $cle ] ?? '' ) ) . '</td>';
		}
		$html .= sprintf(
			'<tr><th scope="row"><a href="%1$s">%2$s</a><span class="lnb-club-ville">%3$s</span><span class="lnb-club-billards">%4$s</span></th><td>%5$s</td><td>%6$s</td>%7$s<td class="lnb-fin">%8$s</td></tr>',
			esc_url( $club['url'] ),
			esc_html( $club['nom'] ),
			esc_html( implode( ', ', array_filter( array( $club['ville'], $club['departements'][0] ?? '' ) ) ) ),
			implode( '<br>', array_map( 'esc_html', lnb_core_billards_en_lignes( $club['billards'] ) ) ),
			esc_html( $club['ville'] ),
			esc_html( $club['departements'][0] ?? '' ),
			$nombres,
			lnb_core_icone( 'chevron', 22 )
		);
	}
	$tete = '';
	foreach ( array( __( 'Club', 'lnb-core' ), __( 'Ville', 'lnb-core' ), __( 'Département', 'lnb-core' ) ) as $titre ) {
		$tete .= '<th scope="col">' . esc_html( $titre ) . '</th>';
	}
	foreach ( $colonnes as $titre ) {
		$tete .= '<th scope="col" class="lnb-nombre">' . esc_html( $titre ) . '</th>';
	}
	return '<table class="lnb-table-clubs"><thead><tr>' . $tete . '<td></td></tr></thead><tbody>' . $html . '</tbody></table>';
}

/**
 * Bloc « Liste des clubs » : la page Clubs entière (bandeau, filtres, tableau), ou, avec une discipline, les seuls
 * clubs où l'on y joue.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_clubs( array $attributs ): string {
	$dans_discipline = static fn( array $clubs, string $d ): array => array_values( array_filter( $clubs, static fn( array $c ): bool => in_array( $d, array_map( 'sanitize_title', $c['disciplines'] ), true ) ) );
	$tous            = lnb_core_clubs();
	if ( '' !== $attributs['discipline'] ) {
		$clubs = $dans_discipline( $tous, (string) $attributs['discipline'] );
		return $clubs ? '<div class="wp-block-lnb-clubs">' . lnb_core_tableau_clubs( $clubs ) . '</div>' : '';
	}
	$filtres = array(
		'departement' => array( __( 'Département', 'lnb-core' ), __( 'Tous', 'lnb-core' ), 'departements' ),
		'discipline'  => array( __( 'Discipline', 'lnb-core' ), __( 'Toutes', 'lnb-core' ), 'disciplines' ),
	);
	$ici     = (string) get_permalink();
	$clubs   = $tous;
	$champs  = '';
	$actifs  = 0;
	foreach ( $filtres as $cle => [ $libelle, $tout, $donnee ] ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse demandée.
		$choix  = isset( $_GET[ $cle ] ) && is_string( $_GET[ $cle ] ) ? sanitize_title( wp_unslash( $_GET[ $cle ] ) ) : '';
		$noms   = array_unique( array_merge( array(), ...array_column( $tous, $donnee ) ) );
		$valeur = '';
		sort( $noms );
		$options = '<option value="">' . esc_html( $tout ) . '</option>';
		foreach ( $noms as $nom ) {
			$slug     = sanitize_title( $nom );
			$valeur   = $slug === $choix ? $slug : $valeur;
			$options .= '<option value="' . esc_attr( $slug ) . '"' . selected( $slug, $choix, false ) . '>' . esc_html( $nom ) . '</option>';
		}
		if ( '' !== $valeur ) {
			++$actifs;
			$clubs = array_values( array_filter( $clubs, static fn( array $c ): bool => in_array( $valeur, array_map( 'sanitize_title', $c[ $donnee ] ), true ) ) );
		}
		$champs .= '<div class="lnb-champ"><label for="lnb-' . $cle . '">' . esc_html( $libelle ) . '</label><select id="lnb-' . $cle . '" name="' . $cle . '" data-lnb-liste>' . $options . '</select></div>';
	}
	$chapeau = (string) get_post_field( 'post_excerpt', get_the_ID() );
	$bandeau = '<section class="lnb-bandeau"><div class="lnb-colonne"><h1>' . esc_html( get_the_title() ) . '</h1>' . ( '' === $chapeau ? '' : '<p class="lnb-chapeau">' . esc_html( $chapeau ) . '</p>' )
		. '<form class="lnb-filtres lnb-panneau" id="lnb-filtres" popover action="' . esc_url( $ici ) . '" aria-label="' . esc_attr__( 'Filtrer les clubs', 'lnb-core' ) . '">'
		. '<div class="lnb-panneau-tete"><p>' . esc_html__( 'Filtrer', 'lnb-core' ) . '</p><button type="button" popovertarget="lnb-filtres" popovertargetaction="hide"><span class="screen-reader-text">' . esc_html__( 'Fermer', 'lnb-core' ) . '</span></button></div>'
		. $champs . '<button type="submit" class="wp-element-button">' . esc_html__( 'Afficher', 'lnb-core' ) . '</button></form></div></section>';
	$nombre  = count( $clubs );
	$ligne   = $actifs
		/* translators: %d: nombre de clubs. */
		? '<p>' . esc_html( $nombre ? sprintf( _n( '%d club', '%d clubs', $nombre, 'lnb-core' ), $nombre ) : __( 'Aucun club avec ces filtres.', 'lnb-core' ) ) . ' <a class="lnb-lien-fort" href="' . esc_url( $ici ) . '">' . esc_html__( 'Voir tous les clubs', 'lnb-core' ) . '</a></p>'
		: '<p class="lnb-ordinateur">' . esc_html__( 'Nombre de billards par type. Une ligne ouvre la fiche du club.', 'lnb-core' ) . '</p>';
	return '<div class="wp-block-lnb-clubs">' . $bandeau . '<div class="lnb-colonne lnb-clubs-corps">' . $ligne . ( $clubs ? lnb_core_tableau_clubs( $clubs ) : '' ) . '</div>'
		. '<div class="lnb-barre-filtre"><button type="button" class="wp-element-button" popovertarget="lnb-filtres" aria-haspopup="dialog">' . lnb_core_icone( 'filtre' ) . esc_html__( 'Filtrer', 'lnb-core' ) . ( $actifs ? ' (' . $actifs . ')' : '' ) . '</button></div></div>';
}

/**
 * Bloc « Fiche du club » : dates reçues et billards d'un côté, photo de la salle et « Venir au club » de l'autre.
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
	$club = lnb_core_club( $id );

	// Prochaines dates reçues.
	$connu = lnb_core_club_calendrier( $club['ville'] );
	$tours = $connu ? lnb_core_prochaines_dates( 5, '', $connu['name'] ) : array();
	$dates = '';
	if ( $tours ) {
		$dates = '<section class="lnb-club-dates"><h2>' . esc_html__( 'Prochaines dates reçues', 'lnb-core' ) . '</h2><ul class="lnb-tours lnb-tours-club">'
			. implode( '', array_map( static fn( array $t ): string => lnb_core_ligne_tour( $t, true ), $tours ) ) . '</ul><div class="wp-block-buttons lnb-apres">'
			. lnb_core_bouton(
				lnb_core_adresse_calendrier(
					array(
						'v' => 'club',
						'h' => $connu['id'],
					)
				),
				__( 'Toutes les dates du club', 'lnb-core' ),
				false,
				'calendrier'
			) . '</div></section>';
	}

	// Billards.
	$billards = '';
	foreach ( $club['billards'] as $cle => $nombre ) {
		$billards .= '<tr><th scope="row">' . esc_html( lnb_core_billards()[ $cle ] ) . '</th><td>' . esc_html( (string) $nombre ) . '</td></tr>';
	}
	if ( '' !== $billards ) {
		$billards = '<section class="lnb-club-types"><h2>' . esc_html__( 'Billards', 'lnb-core' ) . '</h2><table class="lnb-table-billards"><thead><tr><th scope="col">' . esc_html__( 'Type de billard', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'Nombre', 'lnb-core' ) . '</th></tr></thead><tbody>' . $billards . '</tbody></table>'
			/* translators: %s: labels. */
			. ( '' === $club['labels'] ? '' : '<p>' . esc_html( sprintf( __( 'Labels de la fédération : %s.', 'lnb-core' ), rtrim( $club['labels'], '.' ) ) ) . '</p>' ) . '</section>';
	}

	// Venir au club.
	$adresse = array_filter( array( $club['adresse'], trim( $club['code_postal'] . ' ' . $club['ville'] ) ) );
	$infos   = '';
	foreach (
		array_filter(
			array(
				__( 'Adresse', 'lnb-core' )       => implode( '<br>', array_map( 'esc_html', $adresse ) ),
				__( 'Salle', 'lnb-core' )         => esc_html( $club['salle'] ),
				__( 'Accessibilité', 'lnb-core' ) => '1' === $club['acces_handicape'] ? esc_html__( 'Salle accessible en fauteuil', 'lnb-core' ) : '',
			)
		) as $libelle => $valeur
	) {
		$infos .= '<div><dt>' . esc_html( $libelle ) . '</dt><dd>' . $valeur . '</dd></div>';
	}
	$boutons = array();
	if ( '' !== $club['adresse'] ) {
		$boutons[] = array( 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $club['nom'] . ', ' . implode( ', ', $adresse ) ), __( 'Itinéraire', 'lnb-core' ), '' );
	}
	if ( '' !== $club['site'] ) {
		$boutons[] = array( $club['site'], str_contains( $club['site'], 'facebook.com' ) ? __( 'Page Facebook du club', 'lnb-core' ) : __( 'Site du club', 'lnb-core' ), '' );
	}
	if ( '' !== $club['email'] ) {
		$boutons[] = array( 'mailto:' . antispambot( $club['email'] ), __( 'Écrire au club', 'lnb-core' ), 'enveloppe' );
	}
	if ( '' !== $club['fiche_ffb'] ) {
		$boutons[] = array( $club['fiche_ffb'], __( 'Fiche FFB', 'lnb-core' ), '' );
	}
	$liens = '';
	foreach ( $boutons as $rang => [ $url, $libelle, $icone ] ) {
		$liens .= lnb_core_bouton( $url, $libelle, 0 === $rang, $icone );
	}
	$venir = '<section class="lnb-venir lnb-cadre"><h2>' . esc_html__( 'Venir au club', 'lnb-core' ) . '</h2><dl>' . $infos . '</dl>' . $liens . '</section>';
	$photo = has_post_thumbnail( $id ) ? '<div class="lnb-club-photo">' . get_the_post_thumbnail( $id, 'large' ) . '</div>' : '';
	return '<div class="wp-block-lnb-club"><div class="lnb-club-gauche">' . $dates . $billards . '</div><div class="lnb-club-droite">' . $photo . $venir . '</div></div>';
}
