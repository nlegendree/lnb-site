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
		'lnb_site'            => array( __( 'Site ou page du club', 'lnb-core' ), 'url' ),
		'lnb_fiche_ffb'       => array( __( 'Fiche sur le site de la FFB', 'lnb-core' ), 'url' ),
		'lnb_acces_handicape' => array( __( 'Salle accessible en fauteuil', 'lnb-core' ), 'checkbox' ),
	);
}

/**
 * Billards d'un club : fin de la méta lnb_billards_… => libellé au singulier, au pluriel.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function lnb_core_billards(): array {
	return array(
		'carambole_310'   => array( __( 'carambole 3,10 m', 'lnb-core' ), __( 'caramboles 3,10 m', 'lnb-core' ) ),
		'carambole_280'   => array( __( 'carambole 2,80 m', 'lnb-core' ), __( 'caramboles 2,80 m', 'lnb-core' ) ),
		'carambole_autre' => array( __( 'carambole d’une autre taille', 'lnb-core' ), __( 'caramboles d’une autre taille', 'lnb-core' ) ),
		'blackball'       => array( __( 'blackball', 'lnb-core' ), __( 'blackballs', 'lnb-core' ) ),
		'snooker'         => array( __( 'snooker', 'lnb-core' ), __( 'snookers', 'lnb-core' ) ),
		'americain'       => array( __( 'billard américain', 'lnb-core' ), __( 'billards américains', 'lnb-core' ) ),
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
	foreach ( lnb_core_billards() as $cle => $libelles ) {
		$nombre = (int) get_post_meta( $id, 'lnb_billards_' . $cle, true );
		if ( $nombre > 0 ) {
			$club['billards'][] = $nombre . ' ' . $libelles[ $nombre > 1 ? 1 : 0 ];
		}
	}
	foreach ( array( 'departement', 'discipline' ) as $taxonomie ) {
		$termes                     = get_the_terms( $id, 'lnb_' . $taxonomie );
		$club[ $taxonomie . 's' ] = is_array( $termes ) ? wp_list_pluck( $termes, 'name' ) : array();
	}
	return $club;
}

/**
 * Formulaire de la fiche, sous le texte de présentation.
 */
function lnb_core_boite_club(): void {
	add_meta_box( 'lnb-club', __( 'Le club', 'lnb-core' ), 'lnb_core_formulaire_club', 'lnb_club', 'normal', 'high' );
}
add_action( 'add_meta_boxes_lnb_club', 'lnb_core_boite_club' );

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
	foreach ( lnb_core_billards() as $cle => $libelles ) {
		printf(
			'<tr><th scope="row"><label for="lnb_billards_%1$s">%2$s</label></th><td><input type="number" min="0" max="99" id="lnb_billards_%1$s" name="lnb_billards_%1$s" value="%3$s" class="small-text"></td></tr>',
			esc_attr( $cle ),
			esc_html( ucfirst( $libelles[1] ) ),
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
		update_post_meta( $id, $cle, 'url' === $champ[1] ? esc_url_raw( $valeur, array( 'https', 'http' ) ) : sanitize_text_field( $valeur ) );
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
 * @return array<string, array<int, array<string, mixed>>> Département => clubs.
 */
function lnb_core_clubs_par_departement(): array {
	$groupes = array();
	$ids     = get_posts(
		array(
			'post_type'   => 'lnb_club',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		$club = lnb_core_club( $id );
		$groupes[ $club['departements'][0] ?? '' ][] = $club;
	}
	ksort( $groupes );
	foreach ( $groupes as &$clubs ) {
		usort( $clubs, static fn( array $a, array $b ): int => strcasecmp( remove_accents( $a['ville'] ), remove_accents( $b['ville'] ) ) );
	}
	return $groupes;
}
