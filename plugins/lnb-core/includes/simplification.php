<?php
/**
 * Administration simplifiée, pour tout compte qui n'est pas administrateur.
 *
 * Presque tout se remplit seul. Le menu ne garde que le reste : actualités, stages, clubs, comité directeur, infos de la ligue.
 * Les autres pages s'ouvrent depuis le tableau de bord. Les pages du site se modifient, mais ne changent ni d'adresse, ni de place, et ne se suppriment pas. Les administrateurs
 * gardent tout. On masque des écrans, on n'en supprime aucun : les droits restent ceux de WordPress.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

const LNB_CORE_COMITE = 'post.php?post=11&action=edit';

/**
 * La personne connectée a-t-elle l'administration simplifiée ?
 */
function lnb_core_admin_simplifiee(): bool {
	/**
	 * Filtre l'administration simplifiée.
	 *
	 * @param bool $simple Vrai pour tout compte sans le droit « manage_options ».
	 */
	return (bool) apply_filters( 'lnb_core_admin_simplifiee', is_user_logged_in() && ! current_user_can( 'manage_options' ) );
}

/* Pages du site ----------------------------------------------------------------------------------------------- */

/**
 * Pages du site qui se modifient, dans l'ordre du menu : ID => nom. Les pages créées pour la refonte sont
 * retrouvées par leur adresse.
 *
 * @return array<int, string>
 */
function lnb_core_pages_du_site(): array {
	$noms = array(
		7    => __( 'Accueil', 'lnb-core' ),
		23   => __( 'Calendrier', 'lnb-core' ),
		52   => __( 'Snooker', 'lnb-core' ),
		2298 => __( 'Classements de snooker', 'lnb-core' ),
		546  => __( 'Formation', 'lnb-core' ),
		38   => __( 'La ligue', 'lnb-core' ),
		9    => __( 'Présentation et rôle', 'lnb-core' ),
		11   => __( 'Comité directeur', 'lnb-core' ),
	);
	$creees = array(
		'contact'              => __( 'Contact', 'lnb-core' ),
		'plan-du-site'         => __( 'Plan du site', 'lnb-core' ),
		'mentions-legales'     => __( 'Mentions légales', 'lnb-core' ),
		'politique-de-cookies' => __( 'Politique de cookies', 'lnb-core' ),
	);
	foreach ( $creees as $chemin => $nom ) {
		$page = get_page_by_path( $chemin );
		if ( $page ) {
			$noms[ $page->ID ] = $nom;
		}
	}
	return array_filter( $noms, static fn( int $id ): bool => 'page' === get_post_type( $id ) && 'trash' !== get_post_status( $id ), ARRAY_FILTER_USE_KEY );
}

/**
 * Page dont l'adresse, la place et l'existence ne changent pas : celles du site, et les trois que LNB Core remplit
 * (Clubs, Documents, Actualités).
 *
 * @param int $id Page.
 */
function lnb_core_page_protegee( int $id ): bool {
	return 'page' === get_post_type( $id ) && ( in_array( $id, array( 13, 69, 71 ), true ) || isset( lnb_core_pages_du_site()[ $id ] ) );
}

/**
 * Une page du site ne se met pas à la corbeille : le menu et des liens y mènent.
 *
 * @param string[] $droits Droits demandés.
 * @param string   $droit  Droit d'origine.
 * @param int      $compte Compte.
 * @param array    $args   Arguments : ID du contenu.
 * @return string[]
 */
function lnb_core_garder_pages( array $droits, string $droit, int $compte, array $args ): array {
	if ( in_array( $droit, array( 'delete_post', 'delete_page' ), true ) && ! empty( $args[0] ) && ! user_can( $compte, 'manage_options' ) && lnb_core_page_protegee( (int) $args[0] ) ) {
		$droits[] = 'do_not_allow';
	}
	return $droits;
}
add_filter( 'map_meta_cap', 'lnb_core_garder_pages', 10, 4 );

/**
 * À l'enregistrement d'une page du site, son adresse, sa page parente et son état restent ceux d'avant.
 *
 * @param array $donnees Données nettoyées.
 * @param array $recues  Données reçues.
 */
function lnb_core_garder_adresse( array $donnees, array $recues ): array {
	$id = (int) ( $recues['ID'] ?? 0 );
	if ( $id && lnb_core_admin_simplifiee() && lnb_core_page_protegee( $id ) ) {
		$avant = get_post( $id );
		foreach ( array( 'post_name', 'post_parent', 'post_status' ) as $champ ) {
			$donnees[ $champ ] = $avant->$champ;
		}
	}
	return $donnees;
}
add_filter( 'wp_insert_post_data', 'lnb_core_garder_adresse', 10, 2 );

/**
 * Le modèle d'une page du site ne change pas non plus : elle perdrait sa mise en page.
 *
 * @param null|bool $valeur Réponse imposée, ou rien.
 * @param int       $id     Contenu.
 * @param string    $cle    Métadonnée.
 */
function lnb_core_garder_modele( $valeur, $id, $cle ) {
	return '_wp_page_template' === $cle && lnb_core_admin_simplifiee() && lnb_core_page_protegee( (int) $id ) ? false : $valeur;
}
foreach ( array( 'add', 'update', 'delete' ) as $lnb_action ) {
	add_filter( $lnb_action . '_post_metadata', 'lnb_core_garder_modele', 10, 3 );
}
unset( $lnb_action );

/**
 * La liste des pages : les pages du site seulement, dans l'ordre du menu.
 *
 * @param WP_Query $requete Requête.
 */
function lnb_core_liste_pages( WP_Query $requete ): void {
	$ecran = is_admin() && function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $ecran || 'edit-page' !== $ecran->id || ! $requete->is_main_query() || ! lnb_core_admin_simplifiee() ) {
		return;
	}
	$requete->set( 'post__in', array_keys( lnb_core_pages_du_site() ) );
	if ( ! isset( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple lecture du tri demandé.
		$requete->set( 'orderby', 'post__in' );
	}
}
add_action( 'pre_get_posts', 'lnb_core_liste_pages' );
add_filter( 'edit_page_per_page', static fn( $nombre ) => lnb_core_admin_simplifiee() ? 100 : $nombre );
// Les compteurs « Tous, Publiés » compteraient aussi les pages masquées.
add_filter( 'views_edit-page', static fn( array $vues ): array => lnb_core_admin_simplifiee() ? array() : $vues );
add_filter( 'manage_pages_columns', static fn( array $colonnes ): array => lnb_core_admin_simplifiee() ? array_diff_key( $colonnes, array_flip( array( 'cb', 'author', 'comments', 'date' ) ) ) : $colonnes );

/* Menu et barre du haut ----------------------------------------------------------------------------------------- */

/**
 * Les articles s'appellent « Actualités », comme sur le site.
 *
 * @param object $libelles Libellés du type « post ».
 */
function lnb_core_libelles_actualites( object $libelles ): object {
	$nouveaux = array(
		'name'           => __( 'Actualités', 'lnb-core' ),
		'menu_name'      => __( 'Actualités', 'lnb-core' ),
		'all_items'      => __( 'Tous les articles', 'lnb-core' ),
		'add_new'        => __( 'Écrire un article', 'lnb-core' ),
		'add_new_item'   => __( 'Écrire un article', 'lnb-core' ),
		'name_admin_bar' => __( 'Article', 'lnb-core' ),
	);
	foreach ( $nouveaux as $cle => $texte ) {
		$libelles->$cle = $texte;
	}
	return $libelles;
}
add_filter( 'post_type_labels_post', 'lnb_core_libelles_actualites' );

/**
 * Entrées du menu simplifié, dans l'ordre.
 *
 * @return string[]
 */
function lnb_core_entrees_menu(): array {
	return array( 'index.php', 'edit.php', 'edit.php?post_type=lnb_stage', 'edit.php?post_type=lnb_club', LNB_CORE_COMITE, 'lnb-infos', 'profile.php' );
}

/**
 * Menu simplifié : les autres entrées sont masquées, celles des extensions comprises.
 */
function lnb_core_menu_simplifie(): void {
	global $menu;
	if ( ! lnb_core_admin_simplifiee() || ! is_array( $menu ) ) {
		return;
	}
	if ( isset( lnb_core_pages_du_site()[11] ) ) {
		add_menu_page( __( 'Comité directeur', 'lnb-core' ), __( 'Comité directeur', 'lnb-core' ), 'edit_others_pages', LNB_CORE_COMITE, '', 'dashicons-groups', 22 );
	}
	foreach ( $menu as $position => $entree ) {
		if ( ! in_array( $entree[2] ?? '', lnb_core_entrees_menu(), true ) ) {
			unset( $menu[ $position ] );
		}
	}
	$retires = array(
		'edit.php'                    => array( 'edit-tags.php?taxonomy=category', 'edit-tags.php?taxonomy=post_tag' ),
		'edit.php?post_type=lnb_club' => array( 'edit-tags.php?taxonomy=lnb_departement&amp;post_type=lnb_club', 'edit-tags.php?taxonomy=lnb_discipline&amp;post_type=lnb_club' ),
	);
	foreach ( $retires as $parent => $pages ) {
		foreach ( $pages as $page ) {
			remove_submenu_page( $parent, $page );
		}
	}
}
add_action( 'admin_menu', 'lnb_core_menu_simplifie', 999 );
add_filter( 'custom_menu_order', static fn( $actif ) => lnb_core_admin_simplifiee() ? true : $actif );
add_filter( 'menu_order', static fn( $ordre ) => lnb_core_admin_simplifiee() ? lnb_core_entrees_menu() : $ordre );

/**
 * Barre du haut : « Créer » propose un article ou un club ; ni logo de WordPress, ni commentaires.
 *
 * @param WP_Admin_Bar $barre Barre d'administration.
 */
function lnb_core_barre_simplifiee( WP_Admin_Bar $barre ): void {
	if ( lnb_core_admin_simplifiee() ) {
		foreach ( array( 'wp-logo', 'comments', 'new-page', 'new-media', 'search' ) as $noeud ) {
			$barre->remove_node( $noeud );
		}
	}
}
add_action( 'admin_bar_menu', 'lnb_core_barre_simplifiee', 999 );

/* Éditeur ------------------------------------------------------------------------------------------------------- */

/**
 * Une fiche de club se remplit dans un formulaire, sans l'éditeur de blocs.
 *
 * @param bool   $blocs Éditeur de blocs.
 * @param string $type  Type de contenu.
 */
function lnb_core_club_en_formulaire( bool $blocs, string $type ): bool {
	return 'lnb_club' === $type ? false : $blocs;
}
add_filter( 'use_block_editor_for_post_type', 'lnb_core_club_en_formulaire', 10, 2 );

/**
 * Blocs proposés : texte, images, boutons, tableaux, fichiers, vidéos. Ceux déjà présents restent modifiables.
 *
 * @param bool|string[]           $permis   Blocs permis.
 * @param WP_Block_Editor_Context $contexte Contexte de l'éditeur.
 * @return bool|string[]
 */
function lnb_core_blocs_permis( $permis, WP_Block_Editor_Context $contexte ) {
	if ( ! lnb_core_admin_simplifiee() || empty( $contexte->post ) ) {
		return $permis;
	}
	return array_map(
		static fn( string $nom ): string => 'core/' . $nom,
		array( 'paragraph', 'heading', 'list', 'list-item', 'quote', 'image', 'gallery', 'media-text', 'file', 'video', 'embed', 'buttons', 'button', 'table', 'separator', 'group', 'columns', 'column', 'shortcode', 'freeform', 'pattern', 'block' )
	);
}
add_filter( 'allowed_block_types_all', 'lnb_core_blocs_permis', 10, 2 );

/**
 * Réglages de l'éditeur : ni verrous, ni code, ni images venues d'ailleurs. Les sections d'une page du site restent
 * en place ; leur contenu se modifie.
 *
 * @param array                   $reglages Réglages.
 * @param WP_Block_Editor_Context $contexte Contexte de l'éditeur.
 */
function lnb_core_reglages_editeur( array $reglages, WP_Block_Editor_Context $contexte ): array {
	if ( lnb_core_admin_simplifiee() ) {
		$reglages['canLockBlocks']                = false;
		$reglages['codeEditingEnabled']           = false;
		$reglages['enableOpenverseMediaCategory'] = false;
		if ( $contexte->post && lnb_core_page_protegee( $contexte->post->ID ) ) {
			$reglages['templateLock'] = 'all';
		}
	}
	return $reglages;
}
add_filter( 'block_editor_settings_all', 'lnb_core_reglages_editeur', 10, 2 );
add_filter( 'should_load_remote_block_patterns', static fn( bool $charger ): bool => $charger && ! lnb_core_admin_simplifiee() );

/**
 * Les compositions sont des pages entières : l'outil d'ajout ne les propose pas.
 *
 * @param WP_HTTP_Response $reponse Réponse.
 * @param WP_REST_Server   $serveur Serveur.
 * @param WP_REST_Request  $requete Requête.
 */
function lnb_core_sans_compositions( $reponse, $serveur, $requete ) {
	if ( '/wp/v2/block-patterns/patterns' === $requete->get_route() && $reponse instanceof WP_REST_Response && lnb_core_admin_simplifiee() ) {
		$reponse->set_data(
			array_map(
				static fn( $c ) => is_array( $c ) ? array( 'inserter' => false ) + $c : $c,
				(array) $reponse->get_data()
			)
		);
	}
	return $reponse;
}
add_filter( 'rest_post_dispatch', 'lnb_core_sans_compositions', 10, 3 );

/**
 * Dans l'éditeur : une phrase d'aide, et seulement les réglages utiles.
 */
function lnb_core_editeur_simplifie(): void {
	$post = get_post();
	if ( ! $post || ! lnb_core_admin_simplifiee() ) {
		return;
	}
	remove_action( 'enqueue_block_editor_assets', 'wp_enqueue_editor_block_directory_assets' );
	$page = lnb_core_page_protegee( $post->ID );
	if ( ! $page ) {
		$aide = __( 'Écrivez un titre et un texte, choisissez la photo principale (« Image mise en avant », à droite), puis « Publier ».', 'lnb-core' );
	} elseif ( 11 === $post->ID ) {
		$aide = __( 'Cliquez sur un nom, une fonction ou une photo pour changer. Pour ajouter une personne : cliquez sur un nom, puis sur la première icône de sa barre, enfin sur « ⋮ » et « Dupliquer ». Terminez par « Enregistrer ».', 'lnb-core' );
	} else {
		$aide = __( 'Cliquez sur un texte ou une photo pour le changer, puis sur « Enregistrer ». Les dates, les clubs, les documents et les actualités se remplissent tout seuls.', 'lnb-core' );
	}
	$retires = array( 'template', 'discussion-panel', 'taxonomy-panel-post_tag' );
	if ( $page ) {
		$retires = array_merge( $retires, array( 'post-link', 'page-attributes', 'featured-image' ) );
	}
	wp_add_inline_script(
		'wp-edit-post',
		sprintf(
			'wp.domReady(function(){var d=wp.data.dispatch;d("core/preferences").set("core/edit-post","welcomeGuide",false);%s.forEach(function(p){d("core/editor").removeEditorPanel(p);});d("core/notices").createInfoNotice(%s,{id:"lnb-aide",isDismissible:true});});',
			wp_json_encode( $retires ),
			wp_json_encode( $aide )
		)
	);
	// « Modifier la composition » ouvrirait la mise en page des sections : ces boutons n'ont ni icône ni menu.
	wp_add_inline_style(
		'wp-edit-post',
		'.block-editor-block-inspector-edit-contents,.block-editor-block-toolbar .components-toolbar-group:has(>.components-toolbar-button.is-compact:not(.has-icon):not([aria-expanded]):only-child)' . ( $page ? ',.editor-document-tools__inserter-toggle' : '' ) . '{display:none!important}'
	);
}
add_action( 'enqueue_block_editor_assets', 'lnb_core_editeur_simplifie', 5 );
