<?php
/**
 * Tableau de bord de la ligue : ce qu'on peut faire, ce qu'il reste à compléter, ce que le site relit tout seul.
 *
 * Dans l'administration simplifiée, il remplace tout le tableau de bord de WordPress ; pour un administrateur, il
 * s'affiche en tête.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retient l'heure de la dernière lecture réussie d'une source.
 *
 * @param string $source « calendrier », « drive » ou « facebook ».
 */
function lnb_core_noter_lecture( string $source ): void {
	update_option( 'lnb_lectures', array( $source => time() ) + (array) get_option( 'lnb_lectures', array() ), false );
}

/**
 * Ce qui manque sur le site : libellé, précision, adresse où le compléter.
 *
 * @return array<int, array{0: string, 1: string, 2: string}>
 */
function lnb_core_a_completer(): array {
	$lignes = array();
	foreach ( lnb_core_pages_du_site() as $id => $nom ) {
		preg_match_all( '/\[À CONFIRMER\]\s*([^<\[]*)/u', (string) get_post_field( 'post_content', $id ), $mentions );
		if ( $mentions[1] && current_user_can( 'edit_post', $id ) ) {
			/* translators: %s: nom de la page. */
			$lignes[] = array( sprintf( __( 'Page %s', 'lnb-core' ), $nom ), implode( ', ', array_filter( array_map( 'trim', $mentions[1] ) ) ), (string) get_edit_post_link( $id, 'raw' ) );
		}
	}
	if ( '' === lnb_core_info( 'email' ) && current_user_can( 'edit_others_pages' ) ) {
		$lignes[] = array( __( 'Infos de la ligue', 'lnb-core' ), __( 'e-mail de la ligue', 'lnb-core' ), admin_url( 'admin.php?page=lnb-infos' ) );
	}
	foreach ( lnb_core_clubs() as $club ) {
		$manque = lnb_core_manques_club( $club );
		if ( $manque && current_user_can( 'edit_post', $club['id'] ) ) {
			$lignes[] = array( $club['nom'], implode( ', ', $manque ), (string) get_edit_post_link( $club['id'], 'raw' ) );
		}
	}
	return $lignes;
}

/**
 * Ce qui manque à une fiche pour trouver le club : sa salle, sa ville, ses billards.
 *
 * @param array<string, mixed> $club Club.
 * @return string[]
 */
function lnb_core_manques_club( array $club ): array {
	return array_keys(
		array_filter(
			array(
				__( 'adresse de la salle', 'lnb-core' ) => '' === $club['adresse'],
				__( 'ville', 'lnb-core' )               => '' === $club['ville'],
				__( 'nombre de billards', 'lnb-core' )  => ! $club['billards'],
			)
		)
	);
}

/**
 * Sources que le site relit seul : nom, état en clair, et si elle demande une action.
 *
 * @return array<int, array{0: string, 1: string, 2: bool}>
 */
function lnb_core_etat_sources(): array {
	$lectures = (array) get_option( 'lnb_lectures', array() );
	$sources  = array(
		'calendrier' => array( __( 'Prochaines dates', 'lnb-core' ), '' !== lnb_core_info( 'adresse_calendrier' ), __( 'L’adresse du calendrier manque dans « Infos de la ligue ».', 'lnb-core' ) ),
		'drive'      => array( __( 'Documents', 'lnb-core' ), lnb_core_drive_regle(), __( 'Pas encore relié : les dossiers s’ouvrent dans Google Drive.', 'lnb-core' ) ),
		'facebook'   => array( __( 'Publications Facebook', 'lnb-core' ), lnb_core_facebook_regle(), __( 'Pas encore relié : le site montre le cadre de Facebook.', 'lnb-core' ) ),
	);
	$etats    = array();
	foreach ( $sources as $cle => [ $nom, $relie, $sinon ] ) {
		$heure = (int) ( $lectures[ $cle ] ?? 0 );
		if ( ! $relie ) {
			$etats[] = array( $nom, $sinon, true );
		} elseif ( ! $heure ) {
			$etats[] = array( $nom, __( 'Pas encore lu.', 'lnb-core' ), true );
		} else {
			/* translators: %s: durée, comme « 20 minutes ». */
			$texte   = sprintf( __( 'Lu il y a %s.', 'lnb-core' ), human_time_diff( $heure ) );
			$ancien  = $heure < time() - DAY_IN_SECONDS;
			$etats[] = array( $nom, $ancien ? $texte . ' ' . __( 'La source ne répond plus, prévenez l’administrateur du site.', 'lnb-core' ) : $texte, $ancien );
		}
	}
	return $etats;
}

/**
 * Pose le tableau de bord ; seul dans l'administration simplifiée.
 */
function lnb_core_poser_tableau_de_bord(): void {
	global $wp_meta_boxes;
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	if ( lnb_core_admin_simplifiee() ) {
		$wp_meta_boxes['dashboard'] = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- les autres panneaux ne servent pas ici.
		remove_action( 'welcome_panel', 'wp_welcome_panel' );
	}
	wp_add_dashboard_widget( 'lnb_tableau', __( 'Que voulez-vous faire ?', 'lnb-core' ), 'lnb_core_tableau_de_bord', null, null, 'normal', 'high' );
}
add_action( 'wp_dashboard_setup', 'lnb_core_poser_tableau_de_bord', 999 );

/**
 * Styles de l'administration de la ligue, là où ils servent.
 *
 * @param string $page Écran.
 */
function lnb_core_styles_admin( string $page ): void {
	$ecran = get_current_screen();
	if ( 'index.php' !== $page && 'toplevel_page_lnb-infos' !== $page && ! in_array( $ecran->post_type ?? '', array( 'lnb_club', 'page' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'lnb-core-admin', LNB_CORE_URL . 'assets/admin.css', array(), LNB_CORE_VERSION );
}
add_action( 'admin_enqueue_scripts', 'lnb_core_styles_admin' );
add_filter( 'admin_body_class', static fn( string $classes ): string => $classes . ( lnb_core_admin_simplifiee() ? ' lnb-simple' : '' ) );

/**
 * Liste de liens : chaque ligne est cliquable en entier.
 *
 * @param array<int, array{0: string, 1: string, 2: string}> $lignes Libellé, précision, adresse.
 * @param string                                             $classe Classe de la liste.
 */
function lnb_core_lignes_admin( array $lignes, string $classe = '' ): void {
	echo '<ul class="lnb-lignes ' . esc_attr( $classe ) . '">';
	foreach ( $lignes as [ $titre, $detail, $url ] ) {
		echo '<li><a href="' . esc_url( $url ) . '"><strong>' . esc_html( $titre ) . '</strong>' . ( '' === $detail ? '' : '<span>' . esc_html( $detail ) . '</span>' ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Contenu du tableau de bord.
 */
function lnb_core_tableau_de_bord(): void {
	$actions = array( array( __( 'Écrire un article', 'lnb-core' ), __( 'Une actualité, avec une photo', 'lnb-core' ), admin_url( 'post-new.php' ) ) );
	if ( current_user_can( 'edit_others_posts' ) ) {
		$actions[] = array( __( 'Mettre à jour un club', 'lnb-core' ), __( 'Salle, billards, contact du club', 'lnb-core' ), admin_url( 'edit.php?post_type=lnb_club' ) );
	}
	if ( isset( lnb_core_pages_du_site()[11] ) && current_user_can( 'edit_post', 11 ) ) {
		$actions[] = array( __( 'Changer le comité directeur', 'lnb-core' ), __( 'Noms, fonctions, photos', 'lnb-core' ), admin_url( LNB_CORE_COMITE ) );
	}
	if ( current_user_can( 'edit_others_pages' ) ) {
		$actions[] = array( __( 'Changer les infos de la ligue', 'lnb-core' ), __( 'E-mail, Facebook, adresse du calendrier', 'lnb-core' ), admin_url( 'admin.php?page=lnb-infos' ) );
	}
	lnb_core_lignes_admin( $actions, 'lnb-actions' );

	$manques = lnb_core_a_completer();
	if ( $manques ) {
		echo '<h3>' . esc_html__( 'À compléter', 'lnb-core' ) . '</h3>';
		lnb_core_lignes_admin( $manques );
	}

	echo '<h3>' . esc_html__( 'Mis à jour tout seul', 'lnb-core' ) . '</h3><dl class="lnb-etats">';
	foreach ( lnb_core_etat_sources() as [ $nom, $etat, $alerte ] ) {
		echo '<div' . ( $alerte ? ' class="lnb-alerte"' : '' ) . '><dt>' . esc_html( $nom ) . '</dt><dd>' . esc_html( $etat ) . '</dd></div>';
	}
	echo '</dl>';

	$articles = array();
	foreach ( get_posts( array( 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'numberposts' => 5 ) ) as $article ) {
		if ( current_user_can( 'edit_post', $article->ID ) ) {
			$articles[] = array( get_the_title( $article ), 'publish' === $article->post_status ? (string) get_the_date( '', $article ) : (string) get_post_status_object( $article->post_status )->label, (string) get_edit_post_link( $article->ID, 'raw' ) );
		}
	}
	if ( $articles ) {
		echo '<h3>' . esc_html__( 'Derniers articles', 'lnb-core' ) . '</h3>';
		lnb_core_lignes_admin( $articles );
	}
	echo '<p class="lnb-pied"><a class="button" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Voir le site', 'lnb-core' ) . '</a>';
	if ( current_user_can( 'edit_pages' ) ) {
		echo ' <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html__( 'Modifier une autre page', 'lnb-core' ) . '</a>';
	}
	echo '</p>';
}

/* Liste des clubs ----------------------------------------------------------------------------------------------- */

/**
 * Colonnes de la liste des clubs : ville et ce qui manque, à la place de la date.
 *
 * @param string[] $colonnes Colonnes.
 */
function lnb_core_colonnes_clubs( array $colonnes ): array {
	unset( $colonnes['date'] );
	return array_slice( $colonnes, 0, 2, true ) + array( 'lnb_ville' => __( 'Ville', 'lnb-core' ) ) + $colonnes + array( 'lnb_manque' => __( 'À compléter', 'lnb-core' ) );
}
add_filter( 'manage_lnb_club_posts_columns', 'lnb_core_colonnes_clubs' );

/**
 * Contenu de ces colonnes.
 *
 * @param string $colonne Colonne.
 * @param int    $id      Fiche.
 */
function lnb_core_colonne_club( string $colonne, int $id ): void {
	if ( 'lnb_ville' === $colonne ) {
		echo esc_html( (string) get_post_meta( $id, 'lnb_ville', true ) );
	} elseif ( 'lnb_manque' === $colonne ) {
		echo esc_html( implode( ', ', lnb_core_manques_club( lnb_core_club( $id ) ) ) );
	}
}
add_action( 'manage_lnb_club_posts_custom_column', 'lnb_core_colonne_club', 10, 2 );

/**
 * Les clubs se rangent par nom, tous sur un écran.
 *
 * @param WP_Query $requete Requête.
 */
function lnb_core_ordre_clubs( WP_Query $requete ): void {
	if ( is_admin() && $requete->is_main_query() && 'lnb_club' === $requete->get( 'post_type' ) && '' === $requete->get( 'orderby' ) ) {
		$requete->set( 'orderby', 'title' );
		$requete->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'lnb_core_ordre_clubs' );
add_filter( 'edit_lnb_club_per_page', static fn(): int => 100 );
