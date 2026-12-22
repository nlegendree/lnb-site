<?php
/**
 * Tableau de bord de la ligue, comme sur le site du BCS : les actions en gros boutons, ce qu'il reste à compléter, puis
 * le site page par page (ce qui s'y change, et ce qui se met à jour tout seul).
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
 * @param string $source « calendrier », « snooker », « drive » ou « facebook ».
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
	if ( '' === lnb_core_email_stages() && lnb_core_stages_a_venir() && current_user_can( 'edit_others_pages' ) ) {
		$lignes[] = array( __( 'Stages', 'lnb-core' ), __( 'e-mail où écrire pour annuler', 'lnb-core' ), admin_url( 'admin.php?page=lnb-infos' ) );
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
 * État des sources que le site relit seul (calendrier, snooker, Drive, Facebook), en clair.
 *
 * @return array<string, string>
 */
function lnb_core_etat_sources(): array {
	$lectures = (array) get_option( 'lnb_lectures', array() );
	$sources  = array(
		'calendrier' => array( '' !== lnb_core_info( 'adresse_calendrier' ), __( 'Pas encore reçu. Il arrive quand la commission clique sur « Publier » dans son outil.', 'lnb-core' ) ),
		'snooker'    => array( true, '' ),
		'drive'      => array( lnb_core_drive_regle(), __( 'Pas encore relié : les dossiers s’ouvrent dans Google Drive.', 'lnb-core' ) ),
		'facebook'   => array( lnb_core_facebook_regle(), __( 'Facebook n’est pas encore relié : seuls les articles s’affichent.', 'lnb-core' ) ),
	);
	$etats    = array();
	foreach ( $sources as $cle => [ $relie, $sinon ] ) {
		$heure = (int) ( $lectures[ $cle ] ?? 0 );
		if ( ! $relie ) {
			$etats[ $cle ] = $sinon;
		} elseif ( ! $heure ) {
			$etats[ $cle ] = __( 'Pas encore lu.', 'lnb-core' );
		} else {
			/* translators: %s: durée, comme « 20 minutes ». */
			$etats[ $cle ] = sprintf( __( 'Lu il y a %s.', 'lnb-core' ), human_time_diff( $heure ) )
				. ( $heure < time() - DAY_IN_SECONDS ? ' ' . __( 'La source ne répond plus, prévenez l’administrateur du site.', 'lnb-core' ) : '' );
		}
	}
	$recu = get_option( 'lnb_calendrier' );
	if ( is_array( $recu ) && ! empty( $recu['heure'] ) ) {
		/* translators: %s: durée, comme « 20 minutes ». */
		$etats['calendrier'] = sprintf( __( 'Reçu il y a %s.', 'lnb-core' ), human_time_diff( (int) $recu['heure'] ) );
	}
	/* translators: %s: « Lu il y a 20 minutes. » */
	$etats['calendrier'] .= ' ' . sprintf( __( 'Snooker : %s', 'lnb-core' ), lcfirst( $etats['snooker'] ) );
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
	if ( 'index.php' !== $page && 'toplevel_page_lnb-infos' !== $page && ! in_array( $ecran->post_type ?? '', array( 'lnb_club', 'lnb_stage', 'lnb_formateur', 'page' ), true ) ) {
		return;
	}
	wp_enqueue_style( 'lnb-core-admin', LNB_CORE_URL . 'assets/admin.css', array(), LNB_CORE_VERSION );
}
add_action( 'admin_enqueue_scripts', 'lnb_core_styles_admin' );
add_filter( 'admin_body_class', static fn( string $classes ): string => $classes . ( lnb_core_admin_simplifiee() ? ' lnb-simple' : '' ) );

/**
 * Gros bouton d'action.
 *
 * @param string $url    Adresse.
 * @param string $icone  Dashicon, sans le préfixe.
 * @param string $titre  Libellé.
 * @param string $detail Précision.
 * @param bool   $fort   Bouton principal.
 */
function lnb_core_tuile( string $url, string $icone, string $titre, string $detail, bool $fort = false ): void {
	printf(
		'<a class="lnb-tuile%1$s" href="%2$s"><span class="dashicons dashicons-%3$s" aria-hidden="true"></span><strong>%4$s</strong><span>%5$s</span></a>',
		$fort ? ' lnb-tuile-forte' : '',
		esc_url( $url ),
		esc_attr( $icone ),
		esc_html( $titre ),
		esc_html( $detail )
	);
}

/**
 * Bouton d'une ligne, avec le nom de la ligne pour les lecteurs d'écran (« Modifier : Formation »).
 *
 * @param string $url     Adresse, ou rien.
 * @param string $libelle Libellé.
 * @param string $sujet   Nom de la ligne.
 * @param bool   $plein   Bouton principal.
 */
function lnb_core_bouton_ligne( string $url, string $libelle, string $sujet, bool $plein = false ): string {
	return '' === $url ? '' : sprintf(
		'<a class="button%1$s" href="%2$s">%3$s<span class="screen-reader-text"> : %4$s</span></a>',
		$plein ? ' button-primary' : '',
		esc_url( $url ),
		esc_html( $libelle ),
		esc_html( $sujet )
	);
}

/**
 * Liste du tableau de bord : une icône, un nom, une précision, et les boutons de la ligne.
 *
 * @param array<int, array{icone?: string, nom: string, detail: string, etat?: string, boutons: string}> $lignes Lignes.
 */
function lnb_core_lignes_admin( array $lignes ): void {
	echo '<ul class="lnb-lignes">';
	foreach ( $lignes as $l ) {
		echo '<li>' . ( isset( $l['icone'] ) ? '<span class="dashicons dashicons-' . esc_attr( $l['icone'] ) . '" aria-hidden="true"></span>' : '' )
			. '<div><strong>' . esc_html( $l['nom'] ) . '</strong><span>' . esc_html( $l['detail'] ) . '</span>'
			. ( empty( $l['etat'] ) ? '' : '<span class="lnb-etat">' . esc_html( $l['etat'] ) . '</span>' ) . '</div>'
			. '<p>' . $l['boutons'] . '</p></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé par lnb_core_bouton_ligne().
	}
	echo '</ul>';
}

/**
 * Pages que la ligue change de temps en temps, de la plus souvent à la plus rarement : icône et ce qui s'y change.
 *
 * @return array<int, array{0: string, 1: string}>
 */
function lnb_core_pages_a_changer(): array {
	return array(
		546  => array( 'welcome-learn-more', __( 'Chaque saison : les formations et l’arbitrage. Les stages s’y affichent tout seuls.', 'lnb-core' ) ),
		7    => array( 'admin-home', __( 'De temps en temps : la photo et les textes. Le reste se met à jour tout seul.', 'lnb-core' ) ),
		11   => array( 'groups', __( 'Après une élection : les noms, les fonctions et les photos.', 'lnb-core' ) ),
		2298 => array( 'awards', __( 'Chaque saison : les liens vers les classements.', 'lnb-core' ) ),
		52   => array( 'star-filled', __( 'Tenue par le responsable du snooker.', 'lnb-core' ) ),
		38   => array( 'building', __( 'Rarement : ce que fait la ligue et ses instances.', 'lnb-core' ) ),
		9    => array( 'info-outline', __( 'Rarement : l’histoire et le rôle de la ligue.', 'lnb-core' ) ),
	);
}

/**
 * Pages qui se remplissent toutes seules, avec l'endroit d'où vient leur contenu.
 *
 * @return array<int, array{icone: string, nom: string, detail: string, etat: string, boutons: string}>
 */
function lnb_core_pages_automatiques(): array {
	$etats = lnb_core_etat_sources();
	$pages = array(
		23 => array( 'calendar-alt', __( 'Calendrier', 'lnb-core' ), __( 'Vient de l’outil du calendrier et, pour le snooker, de CueScore.', 'lnb-core' ), 'calendrier', lnb_core_info( 'adresse_commission' ), __( 'Ouvrir l’outil', 'lnb-core' ) ),
		71 => array( 'megaphone', __( 'Actualités', 'lnb-core' ), __( 'Vos articles et les publications Facebook.', 'lnb-core' ), 'facebook', admin_url( 'edit.php' ), __( 'Gérer les articles', 'lnb-core' ) ),
		69 => array( 'media-document', __( 'Documents', 'lnb-core' ), __( 'Vient du Google Drive de la ligue.', 'lnb-core' ), 'drive', '', '' ),
		13 => array( 'location', __( 'Clubs', 'lnb-core' ), __( 'Vient des fiches des clubs.', 'lnb-core' ), '', current_user_can( 'edit_others_posts' ) ? admin_url( 'edit.php?post_type=lnb_club' ) : '', __( 'Gérer les clubs', 'lnb-core' ) ),
	);
	$lignes = array();
	foreach ( $pages as $id => [ $icone, $nom, $detail, $source, $url, $libelle ] ) {
		if ( get_post( $id ) ) {
			$lignes[] = array(
				'icone'   => $icone,
				'nom'     => $nom,
				'detail'  => $detail,
				'etat'    => $etats[ $source ] ?? '',
				'boutons' => lnb_core_bouton_ligne( $url, $libelle, $nom ) . lnb_core_bouton_ligne( (string) get_permalink( $id ), __( 'Voir', 'lnb-core' ), $nom ),
			);
		}
	}
	return $lignes;
}

/**
 * Contenu du tableau de bord.
 */
function lnb_core_tableau_de_bord(): void {
	echo '<p class="lnb-voir-site"><a class="button" href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Voir le site', 'lnb-core' ) . '</a></p><div class="lnb-tuiles">';
	lnb_core_tuile( admin_url( 'post-new.php' ), 'edit', __( 'Écrire un article', 'lnb-core' ), __( 'Une actualité, avec une photo', 'lnb-core' ), true );
	if ( current_user_can( 'edit_others_posts' ) ) {
		lnb_core_tuile( admin_url( 'post-new.php?post_type=lnb_stage' ), 'welcome-learn-more', __( 'Ajouter un stage', 'lnb-core' ), __( 'Date, places, formateur', 'lnb-core' ) );
		lnb_core_tuile( admin_url( 'edit.php?post_type=lnb_club' ), 'location', __( 'Mettre à jour un club', 'lnb-core' ), __( 'Salle, billards, contact du club', 'lnb-core' ) );
	}
	if ( current_user_can( 'edit_others_pages' ) ) {
		lnb_core_tuile( '#lnb-pages', 'edit-page', __( 'Modifier une page', 'lnb-core' ), __( 'Formation, accueil, comité directeur…', 'lnb-core' ) );
		lnb_core_tuile( admin_url( 'admin.php?page=lnb-infos' ), 'email', __( 'Infos de la ligue', 'lnb-core' ), __( 'E-mail, Facebook, adresse du calendrier', 'lnb-core' ) );
	}
	echo '</div>';

	$stages = current_user_can( 'edit_others_posts' ) ? lnb_core_lignes_stages() : array();
	if ( $stages ) {
		echo '<h3>' . esc_html__( 'Les prochains stages', 'lnb-core' ) . '</h3>';
		lnb_core_lignes_admin( $stages );
		echo '<p class="lnb-suite"><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=lnb_stage' ) ) . '">' . esc_html__( 'Tous les stages', 'lnb-core' ) . '</a></p>';
	}

	$manques = lnb_core_a_completer();
	if ( $manques ) {
		echo '<h3>' . esc_html__( 'À compléter', 'lnb-core' ) . '</h3>';
		lnb_core_lignes_admin(
			array_map(
				static fn( array $m ): array => array(
					'nom'     => $m[0],
					/* translators: %s: ce qui manque. */
					'detail'  => sprintf( __( 'Il manque : %s.', 'lnb-core' ), $m[1] ),
					'boutons' => lnb_core_bouton_ligne( $m[2], __( 'Compléter', 'lnb-core' ), $m[0] ),
				),
				$manques
			)
		);
	}

	$noms  = lnb_core_pages_du_site();
	$pages = array();
	foreach ( lnb_core_pages_a_changer() as $id => [ $icone, $detail ] ) {
		if ( isset( $noms[ $id ] ) && get_post( $id ) && current_user_can( 'edit_post', $id ) ) {
			$pages[] = array(
				'icone'   => $icone,
				'nom'     => $noms[ $id ],
				'detail'  => $detail,
				'boutons' => lnb_core_bouton_ligne( (string) get_edit_post_link( $id, 'raw' ), __( 'Modifier', 'lnb-core' ), $noms[ $id ], true ) . lnb_core_bouton_ligne( (string) get_permalink( $id ), __( 'Voir', 'lnb-core' ), $noms[ $id ] ),
			);
		}
	}
	if ( $pages ) {
		echo '<h3 id="lnb-pages">' . esc_html__( 'Les pages à modifier', 'lnb-core' ) . '</h3>';
		lnb_core_lignes_admin( $pages );
		echo '<p class="lnb-suite"><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=page' ) ) . '">' . esc_html__( 'Toutes les pages', 'lnb-core' ) . '</a></p>';
	}
	echo '<h3>' . esc_html__( 'Les pages qui se remplissent toutes seules', 'lnb-core' ) . '</h3>';
	lnb_core_lignes_admin( lnb_core_pages_automatiques() );

	$articles = array();
	foreach ( get_posts( array( 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'numberposts' => 5 ) ) as $article ) {
		if ( current_user_can( 'edit_post', $article->ID ) ) {
			$titre      = html_entity_decode( get_the_title( $article ), ENT_QUOTES, 'UTF-8' );
			$publie     = 'publish' === $article->post_status;
			$articles[] = array(
				'nom'     => $titre,
				'detail'  => $publie ? (string) get_the_date( '', $article ) : (string) get_post_status_object( $article->post_status )->label,
				'boutons' => lnb_core_bouton_ligne( (string) get_edit_post_link( $article->ID, 'raw' ), __( 'Modifier', 'lnb-core' ), $titre ) . ( $publie ? lnb_core_bouton_ligne( (string) get_permalink( $article ), __( 'Voir', 'lnb-core' ), $titre ) : '' ),
			);
		}
	}
	if ( $articles ) {
		echo '<h3>' . esc_html__( 'Derniers articles', 'lnb-core' ) . '</h3>';
		lnb_core_lignes_admin( $articles );
		echo '<p class="lnb-suite"><a class="button" href="' . esc_url( admin_url( 'edit.php' ) ) . '">' . esc_html__( 'Tous les articles', 'lnb-core' ) . '</a></p>';
	}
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
