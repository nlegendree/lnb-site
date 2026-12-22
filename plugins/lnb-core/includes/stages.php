<?php
/**
 * Stages et formateurs : types de contenu lnb_stage et lnb_formateur, et leur affichage.
 *
 * La page Formation liste les stages à venir (bloc lnb/stages) ; chaque stage a sa page dessous
 * (/formation/stages/nom-du-stage/, bloc lnb/stage) avec ses places, ses formateurs, l'inscription et les inscrits.
 * Une fiche de formateur est écrite une fois, et s'affiche dans chacun de ses stages. Les inscriptions sont dans
 * inscriptions.php, les écrans de saisie dans stages-administration.php.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Types de contenu. Seuls les comptes qui modifient les contenus des autres (Éditeur, Administrateur) y ont accès : les
 * inscriptions portent des adresses e-mail.
 */
function lnb_core_enregistrer_stages(): void {
	$droits = array_fill_keys( array( 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts', 'read_private_posts', 'create_posts' ), 'edit_others_posts' );
	$commun = array(
		'public'          => false,
		'show_in_rest'    => false,
		'has_archive'     => false,
		'capability_type' => 'post',
		'capabilities'    => $droits,
		'map_meta_cap'    => true,
	);
	register_post_type(
		'lnb_stage',
		array(
			'labels'              => array(
				'name'          => __( 'Stages', 'lnb-core' ),
				'singular_name' => __( 'Stage', 'lnb-core' ),
				'add_new'       => __( 'Ajouter un stage', 'lnb-core' ),
				'add_new_item'  => __( 'Ajouter un stage', 'lnb-core' ),
				'edit_item'     => __( 'Modifier le stage', 'lnb-core' ),
				'view_item'     => __( 'Voir le stage', 'lnb-core' ),
				'all_items'     => __( 'Tous les stages', 'lnb-core' ),
				'search_items'  => __( 'Chercher un stage', 'lnb-core' ),
				'not_found'     => __( 'Aucun stage', 'lnb-core' ),
			),
			'publicly_queryable'  => true,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'menu_icon'           => 'dashicons-welcome-learn-more',
			'menu_position'       => 20,
			'supports'            => array( 'title' ),
			'rewrite'             => array(
				'slug'       => 'formation/stages',
				'with_front' => false,
				'feeds'      => false,
				'pages'      => false,
			),
		) + $commun
	);
	register_post_type(
		'lnb_formateur',
		array(
			'labels'       => array(
				'name'                  => __( 'Formateurs', 'lnb-core' ),
				'singular_name'         => __( 'Formateur', 'lnb-core' ),
				'add_new'               => __( 'Ajouter un formateur', 'lnb-core' ),
				'add_new_item'          => __( 'Ajouter un formateur', 'lnb-core' ),
				'edit_item'             => __( 'Modifier le formateur', 'lnb-core' ),
				'all_items'             => __( 'Formateurs', 'lnb-core' ),
				'search_items'          => __( 'Chercher un formateur', 'lnb-core' ),
				'not_found'             => __( 'Aucun formateur', 'lnb-core' ),
				'featured_image'        => __( 'Photo du formateur', 'lnb-core' ),
				'set_featured_image'    => __( 'Choisir la photo', 'lnb-core' ),
				'remove_featured_image' => __( 'Retirer la photo', 'lnb-core' ),
				'use_featured_image'    => __( 'Utiliser cette photo', 'lnb-core' ),
			),
			'show_ui'      => true,
			'show_in_menu' => 'edit.php?post_type=lnb_stage',
			'supports'     => array( 'title', 'thumbnail' ),
			'rewrite'      => false,
		) + $commun
	);
	// Une inscription : le nom en titre, le stage en parent, le reste en métadonnées. Jamais visible ni exportée.
	register_post_type(
		'lnb_inscription',
		array(
			'labels'     => array( 'name' => __( 'Inscriptions', 'lnb-core' ) ),
			'show_ui'    => false,
			'can_export' => false,
			'supports'   => array( 'title' ),
			'rewrite'    => false,
		) + $commun
	);
}
add_action( 'init', 'lnb_core_enregistrer_stages' );

/* Données ------------------------------------------------------------------------------------------------------- */

/**
 * Champs d'un stage : méta => libellé, type, aide.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function lnb_core_champs_stage(): array {
	return array(
		'lnb_debut'      => array( __( 'Premier jour', 'lnb-core' ), 'date', '' ),
		'lnb_fin'        => array( __( 'Dernier jour', 'lnb-core' ), 'date', __( 'Vide : le stage dure un seul jour.', 'lnb-core' ) ),
		'lnb_horaires'   => array( __( 'Horaires', 'lnb-core' ), 'text', __( 'Par exemple : de 9 h à 17 h.', 'lnb-core' ) ),
		'lnb_club'       => array( __( 'Club qui reçoit', 'lnb-core' ), 'club', '' ),
		'lnb_lieu'       => array( __( 'Autre lieu', 'lnb-core' ), 'text', __( 'Seulement si le stage n’est pas dans un club de la liste.', 'lnb-core' ) ),
		'lnb_places'     => array( __( 'Nombre de places', 'lnb-core' ), 'number', __( 'Les suivants vont sur la liste d’attente. Si vous augmentez ce nombre, les premiers en attente ont une place et reçoivent un mail. Si vous le baissez, les derniers inscrits passent en attente, sans mail : prévenez-les.', 'lnb-core' ) ),
		'lnb_public'     => array( __( 'Pour qui', 'lnb-core' ), 'text', __( 'Par exemple : joueurs classés, débutants, jeunes.', 'lnb-core' ) ),
		'lnb_prix'       => array( __( 'Prix', 'lnb-core' ), 'text', __( 'Par exemple : 40 €, repas compris.', 'lnb-core' ) ),
		'lnb_texte'      => array( __( 'Programme', 'lnb-core' ), 'textarea', __( 'Quelques phrases suffisent.', 'lnb-core' ) ),
		'lnb_formateurs' => array( __( 'Formateurs', 'lnb-core' ), 'formateurs', '' ),
		'lnb_etat'       => array( __( 'Inscriptions', 'lnb-core' ), 'etat', __( 'Elles se ferment toutes seules le premier jour du stage.', 'lnb-core' ) ),
	);
}

/**
 * États d'un stage.
 *
 * @return array<string, string>
 */
function lnb_core_etats_stage(): array {
	return array(
		'ouvert' => __( 'Ouvertes', 'lnb-core' ),
		'ferme'  => __( 'Fermées', 'lnb-core' ),
		'annule' => __( 'Stage annulé', 'lnb-core' ),
	);
}

/**
 * Champs d'un formateur : méta => libellé, type, aide.
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function lnb_core_champs_formateur(): array {
	return array(
		'lnb_accroche' => array( __( 'En une ligne', 'lnb-core' ), 'text', __( 'Ce qu’on retient de cette personne. Par exemple : entraîneur diplômé, joueur de 3 bandes.', 'lnb-core' ) ),
		'lnb_palmares' => array( __( 'Palmarès et diplômes', 'lnb-core' ), 'textarea', __( 'Un par ligne, les trois ou quatre plus importants.', 'lnb-core' ) ),
		'lnb_texte'    => array( __( 'Présentation', 'lnb-core' ), 'textarea', __( 'Deux ou trois phrases.', 'lnb-core' ) ),
		'lnb_lien'     => array( __( 'Site ou page publique', 'lnb-core' ), 'url', '' ),
		'lnb_accord'   => array( __( 'Cette personne est d’accord pour que sa fiche et sa photo soient sur le site', 'lnb-core' ), 'checkbox', __( 'Sans son accord, seul son nom s’affiche.', 'lnb-core' ) ),
	);
}

/**
 * Aujourd'hui, à l'heure du site.
 */
function lnb_core_aujourdhui(): string {
	return (string) wp_date( 'Y-m-d' );
}

/**
 * Données d'un formateur, prêtes à échapper. Sans son accord : son nom seulement.
 *
 * @param int $id Fiche.
 * @return array<string, mixed>
 */
function lnb_core_formateur( int $id ): array {
	$accord = '1' === get_post_meta( $id, 'lnb_accord', true );
	$lire   = static fn( string $cle ): string => $accord ? (string) get_post_meta( $id, $cle, true ) : '';
	return array(
		'nom'      => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'accord'   => $accord,
		'accroche' => $lire( 'lnb_accroche' ),
		'palmares' => array_values( array_filter( array_map( 'trim', explode( "\n", $lire( 'lnb_palmares' ) ) ) ) ),
		'texte'    => $lire( 'lnb_texte' ),
		'lien'     => $lire( 'lnb_lien' ),
		'photo'    => $accord ? (int) get_post_thumbnail_id( $id ) : 0,
	);
}

/**
 * Données d'un stage, prêtes à échapper.
 *
 * @param int $id Stage.
 * @return array<string, mixed>
 */
function lnb_core_stage( int $id ): array {
	$lire       = static fn( string $cle ): string => (string) get_post_meta( $id, $cle, true );
	$club       = (int) $lire( 'lnb_club' );
	$club       = $club && 'lnb_club' === get_post_type( $club ) && 'publish' === get_post_status( $club ) ? lnb_core_club( $club ) : null;
	$formateurs = array_filter( array_map( 'intval', (array) get_post_meta( $id, 'lnb_formateurs', true ) ), static fn( int $f ): bool => $f && 'publish' === get_post_status( $f ) && 'lnb_formateur' === get_post_type( $f ) );
	$places     = (int) $lire( 'lnb_places' );
	$nombre     = count( lnb_core_inscrits( $id ) );
	$debut      = $lire( 'lnb_debut' );
	return array(
		'id'         => $id,
		'titre'      => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'url'        => (string) get_permalink( $id ),
		'debut'      => $debut,
		'fin'        => max( $debut, $lire( 'lnb_fin' ) ),
		'horaires'   => $lire( 'lnb_horaires' ),
		'club'       => $club,
		'lieu'       => $club ? html_entity_decode( $club['nom'], ENT_QUOTES, 'UTF-8' ) : $lire( 'lnb_lieu' ),
		'public'     => $lire( 'lnb_public' ),
		'prix'       => $lire( 'lnb_prix' ),
		'texte'      => $lire( 'lnb_texte' ),
		'formateurs' => array_map( 'lnb_core_formateur', array_values( $formateurs ) ),
		'etat'       => isset( lnb_core_etats_stage()[ $lire( 'lnb_etat' ) ] ) ? $lire( 'lnb_etat' ) : 'ouvert',
		'publie'     => 'publish' === get_post_status( $id ),
		'places'     => $places,
		'inscrits'   => min( $nombre, $places ),
		'attente'    => max( 0, $nombre - $places ),
		'restantes'  => max( 0, $places - $nombre ),
	);
}

/**
 * Peut-on s'inscrire en ligne ?
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_stage_ouvert( array $stage ): bool {
	return $stage['publie'] && 'ouvert' === $stage['etat'] && $stage['places'] > 0 && $stage['debut'] > lnb_core_aujourdhui();
}

/**
 * Le stage est-il terminé ?
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_stage_passe( array $stage ): bool {
	return '' !== $stage['debut'] && $stage['fin'] < lnb_core_aujourdhui();
}

/**
 * Stages publiés qui ne sont pas terminés, du plus proche au plus lointain.
 *
 * @return array<int, array<string, mixed>>
 */
function lnb_core_stages_a_venir(): array {
	$ids    = get_posts(
		array(
			'post_type'   => 'lnb_stage',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	$stages = array_filter( array_map( 'lnb_core_stage', $ids ), static fn( array $s ): bool => '' !== $s['debut'] && ! lnb_core_stage_passe( $s ) );
	usort( $stages, static fn( array $a, array $b ): int => array( $a['debut'], $a['id'] ) <=> array( $b['debut'], $b['id'] ) );
	return $stages;
}

/**
 * Jours d'un stage en toutes lettres : « samedi 9 janvier 2027 », « du 9 au 10 janvier 2027 ».
 *
 * @param string $debut Premier jour (AAAA-MM-JJ).
 * @param string $fin   Dernier jour.
 */
function lnb_core_jours_stage( string $debut, string $fin ): string {
	$a = date_create_immutable( $debut, wp_timezone() );
	$b = date_create_immutable( $fin, wp_timezone() );
	if ( '' === $debut || ! $a || ! $b ) {
		return '';
	}
	$ecrire = static fn( DateTimeImmutable $jour, string $format ): string => (string) preg_replace( '/\b1(?= |$)/u', '1er', (string) wp_date( $format, $jour->getTimestamp() ), 1 );
	if ( $debut >= $fin ) {
		return $ecrire( $a, 'l j F Y' );
	}
	$format = $a->format( 'Y-m' ) === $b->format( 'Y-m' ) ? 'j' : ( $a->format( 'Y' ) === $b->format( 'Y' ) ? 'j F' : 'j F Y' );
	/* translators: 1: premier jour, 2: dernier jour. */
	return sprintf( __( 'du %1$s au %2$s', 'lnb-core' ), $ecrire( $a, $format ), $ecrire( $b, 'j F Y' ) );
}

/**
 * Où en sont les places : texte et couleur.
 *
 * @param array<string, mixed> $stage Stage.
 * @return array{0: string, 1: string} Texte, « libre », « complet » ou « ferme ».
 */
function lnb_core_places_stage( array $stage ): array {
	if ( 'annule' === $stage['etat'] ) {
		return array( __( 'Annulé', 'lnb-core' ), 'annule' );
	}
	if ( lnb_core_stage_passe( $stage ) ) {
		return array( __( 'Terminé', 'lnb-core' ), 'ferme' );
	}
	if ( $stage['places'] > 0 && ! $stage['restantes'] ) {
		return array( __( 'Complet', 'lnb-core' ), 'complet' );
	}
	if ( ! lnb_core_stage_ouvert( $stage ) ) {
		return array( __( 'Inscriptions fermées', 'lnb-core' ), 'ferme' );
	}
	/* translators: %d: nombre de places. */
	return array( sprintf( _n( '%d place restante', '%d places restantes', $stage['restantes'], 'lnb-core' ), $stage['restantes'] ), 'libre' );
}

/* Affichage ----------------------------------------------------------------------------------------------------- */

/**
 * Étiquette des places.
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_etiquette_places( array $stage ): string {
	[ $texte, $genre ] = lnb_core_places_stage( $stage );
	return '<span class="lnb-places lnb-places-' . $genre . '">' . esc_html( $texte ) . '</span>';
}

/**
 * Un stage dans la liste : la ligne entière mène à sa page.
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_ligne_stage( array $stage ): string {
	$jour  = date_create_immutable( $stage['debut'], wp_timezone() );
	$quand = $stage['fin'] > $stage['debut'] ? ucfirst( lnb_core_jours_stage( $stage['debut'], $stage['fin'] ) ) : '';
	$noms  = wp_list_pluck( $stage['formateurs'], 'nom' );
	return '<li><a class="lnb-tour lnb-stage-ligne" href="' . esc_url( $stage['url'] ) . '"><span class="lnb-tour-jour">' . esc_html( (string) wp_date( 'D', $jour->getTimestamp() ) )
		. '<strong>' . esc_html( $jour->format( 'j' ) ) . '</strong>' . esc_html( mb_strtolower( (string) wp_date( 'M', $jour->getTimestamp() ) ) ) . '</span>'
		. '<span class="lnb-tour-corps"><span class="lnb-tour-nom">' . esc_html( $stage['titre'] ) . '</span>'
		. ( '' === $quand ? '' : '<span>' . esc_html( $quand ) . '</span>' )
		. ( '' === $stage['lieu'] ? '' : '<span>' . esc_html( $stage['lieu'] ) . '</span>' )
		/* translators: %s: noms des formateurs. */
		. ( $noms ? '<span class="lnb-tour-comite">' . esc_html( sprintf( __( 'Avec %s', 'lnb-core' ), wp_sprintf( '%l', $noms ) ) ) . '</span>' : '' )
		. '</span>' . lnb_core_etiquette_places( $stage ) . lnb_core_icone( 'chevron', 22 ) . '</a></li>';
}

/**
 * Fiche d'un formateur : photo (une silhouette sinon), ce qu'on retient de lui, palmarès, présentation.
 *
 * @param array<string, mixed> $f Formateur.
 */
function lnb_core_fiche_formateur( array $f ): string {
	if ( ! $f['accord'] ) {
		return '<p class="lnb-formateur-nom">' . esc_html( $f['nom'] ) . '</p>';
	}
	$palmares = implode( '', array_map( static fn( string $l ): string => '<li>' . esc_html( $l ) . '</li>', $f['palmares'] ) );
	return '<article class="lnb-formateur"><div class="lnb-formateur-photo">' . ( $f['photo'] ? wp_get_attachment_image( $f['photo'], 'medium_large', false, array( 'alt' => '', 'sizes' => '(min-width: 768px) 240px, 100vw' ) ) : '' ) . '</div>'
		. '<div class="lnb-formateur-corps"><h3>' . esc_html( $f['nom'] ) . '</h3>'
		. ( '' === $f['accroche'] ? '' : '<p class="lnb-formateur-accroche">' . esc_html( $f['accroche'] ) . '</p>' )
		. ( '' === $palmares ? '' : '<ul>' . $palmares . '</ul>' )
		. ( '' === $f['texte'] ? '' : wpautop( esc_html( $f['texte'] ) ) )
		. ( '' === $f['lien'] ? '' : '<p class="lnb-lien-fort"><a class="lnb-sortie" href="' . esc_url( $f['lien'] ) . '">' . esc_html__( 'En savoir plus', 'lnb-core' ) . '<span class="screen-reader-text"> : ' . esc_html( $f['nom'] ) . '</span></a></p>' )
		. '</div></article>';
}

/**
 * Bloc « Stages » : les stages à venir. Sans stage, il ne s'affiche pas.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_stages( array $attributs ): string {
	if ( $attributs['exemple'] ) {
		return lnb_core_exemple_stages();
	}
	$stages = lnb_core_stages_a_venir();
	return $stages ? '<div class="wp-block-lnb-stages">' . ( lnb_core_exemples() ? lnb_core_mention_exemple() : '' ) . '<ul class="lnb-tours lnb-tours-club">' . implode( '', array_map( 'lnb_core_ligne_stage', $stages ) ) . '</ul></div>' : '';
}

/**
 * Bloc « Stage » : la page d'un stage. L'essentiel et les places d'un côté (en haut sur téléphone), le programme, les
 * formateurs, l'inscription et les inscrits de l'autre.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 * @param string               $contenu   Contenu (vide).
 * @param WP_Block             $bloc      Bloc, avec le stage affiché en contexte.
 */
function lnb_core_bloc_stage( array $attributs, string $contenu, WP_Block $bloc ): string {
	$id = (int) ( $bloc->context['postId'] ?? get_the_ID() );
	if ( 'lnb_stage' !== get_post_type( $id ) ) {
		return '';
	}
	$stage = lnb_core_stage( $id );
	$passe = lnb_core_stage_passe( $stage );
	$lieu  = esc_html( $stage['lieu'] );
	if ( $stage['club'] ) {
		$adresse = implode( ', ', array_filter( array( $stage['club']['adresse'], trim( $stage['club']['code_postal'] . ' ' . $stage['club']['ville'] ) ) ) );
		$lieu    = '<a href="' . esc_url( $stage['club']['url'] ) . '">' . $lieu . '</a>' . ( '' === $adresse ? '' : '<br>' . esc_html( $adresse ) );
	}
	$infos = '';
	foreach (
		array_filter(
			array(
				__( 'Date', 'lnb-core' )     => esc_html( ucfirst( lnb_core_jours_stage( $stage['debut'], $stage['fin'] ) ) ),
				__( 'Horaires', 'lnb-core' ) => esc_html( $stage['horaires'] ),
				__( 'Lieu', 'lnb-core' )     => $lieu,
				__( 'Pour qui', 'lnb-core' ) => esc_html( $stage['public'] ),
				__( 'Prix', 'lnb-core' )     => esc_html( $stage['prix'] ),
			)
		) as $libelle => $valeur
	) {
		$infos .= '<div><dt>' . esc_html( $libelle ) . '</dt><dd>' . $valeur . '</dd></div>';
	}
	$detail = '';
	if ( $stage['places'] > 0 && ! $passe && 'annule' !== $stage['etat'] ) {
		/* translators: 1: inscrits, 2: places. */
		$detail = sprintf( _n( '%1$d inscrit pour %2$d places', '%1$d inscrits pour %2$d places', max( 1, $stage['inscrits'] ), 'lnb-core' ), $stage['inscrits'], $stage['places'] );
		if ( $stage['attente'] ) {
			/* translators: %d: nombre de personnes. */
			$detail .= ', ' . sprintf( __( '%d en attente', 'lnb-core' ), $stage['attente'] );
		}
	}
	$bouton = lnb_core_stage_ouvert( $stage ) ? lnb_core_bouton( '#inscription', $stage['restantes'] ? __( 'S’inscrire', 'lnb-core' ) : __( 'Liste d’attente', 'lnb-core' ) ) : '';
	$cadre  = '<section class="lnb-venir lnb-cadre"><h2 class="screen-reader-text">' . esc_html__( 'En bref', 'lnb-core' ) . '</h2><p class="lnb-stage-places">' . lnb_core_etiquette_places( $stage ) . ( '' === $detail ? '' : '<span>' . esc_html( $detail ) . '</span>' ) . '</p><dl>' . $infos . '</dl>' . $bouton . '</section>';

	$corps = '' === $stage['texte'] ? '' : '<section><h2>' . esc_html__( 'Programme', 'lnb-core' ) . '</h2>' . wpautop( esc_html( $stage['texte'] ) ) . '</section>';
	if ( $stage['formateurs'] ) {
		$corps .= '<section><h2>' . esc_html( _n( 'Le formateur', 'Les formateurs', count( $stage['formateurs'] ), 'lnb-core' ) ) . '</h2>' . implode( '', array_map( 'lnb_core_fiche_formateur', $stage['formateurs'] ) ) . '</section>';
	}
	$corps .= lnb_core_section_inscription( $stage );
	// Les noms ne restent pas en ligne une fois le stage terminé ou annulé.
	if ( ! $passe && 'annule' !== $stage['etat'] ) {
		$corps .= lnb_core_liste_inscrits( lnb_core_inscrits( $id ), $stage['places'] );
	}
	return '<div class="wp-block-lnb-stage">' . ( lnb_core_exemples() ? lnb_core_mention_exemple() : '' ) . '<div class="lnb-stage-colonnes">' . $cadre . '<div class="lnb-stage-corps">' . $corps . '</div></div></div>';
}

/**
 * Exemples pour la page Design system : lignes de stages, fiche d'un formateur, liste des inscrits.
 */
function lnb_core_exemple_stages(): string {
	$jour      = static fn( int $n ): string => (string) wp_date( 'Y-m-d', time() + $n * DAY_IN_SECONDS );
	$formateur = array(
		'nom'      => __( 'Prénom Nom', 'lnb-core' ),
		'accord'   => true,
		'accroche' => __( 'Ce qu’on retient de cette personne', 'lnb-core' ),
		'palmares' => array( __( 'Un titre', 'lnb-core' ), __( 'Un diplôme', 'lnb-core' ) ),
		'texte'    => __( 'Deux ou trois phrases de présentation.', 'lnb-core' ),
		'lien'     => '',
		'photo'    => 0,
	);
	$stage     = array(
		'titre'      => __( 'Stage avec des places', 'lnb-core' ),
		'url'        => '#stage',
		'debut'      => $jour( 20 ),
		'fin'        => $jour( 21 ),
		'lieu'       => __( 'Nom du club', 'lnb-core' ),
		'formateurs' => array( $formateur ),
		'etat'       => 'ouvert',
		'publie'     => true,
		'places'     => 8,
		'restantes'  => 3,
	);
	$complet   = array(
		'titre'     => __( 'Stage complet', 'lnb-core' ),
		'fin'       => $jour( 20 ),
		'restantes' => 0,
	) + $stage;
	$inscrits  = array();
	foreach ( array( 1, 2, 3 ) as $n ) {
		$inscrits[] = array(
			'id'     => $n,
			'nom'    => __( 'Prénom Nom', 'lnb-core' ),
			'club'   => __( 'Nom du club', 'lnb-core' ),
			'masque' => 2 === $n,
		);
	}
	return '<div class="wp-block-lnb-stages">' . lnb_core_mention_exemple() . '<ul class="lnb-tours lnb-tours-club">' . lnb_core_ligne_stage( $stage ) . lnb_core_ligne_stage( $complet ) . '</ul></div>'
		. '<div class="wp-block-lnb-stage"><div class="lnb-stage-corps">' . lnb_core_fiche_formateur( $formateur ) . lnb_core_liste_inscrits( $inscrits, 2 ) . '</div></div>';
}

/* Moteurs de recherche ------------------------------------------------------------------------------------------ */

/**
 * La page d'un stage montre des noms : elle reste hors des moteurs de recherche. La page Formation, elle, y est.
 *
 * @param array<string, bool|string> $robots Consignes.
 * @return array<string, bool|string>
 */
function lnb_core_stage_sans_moteurs( array $robots ): array {
	return is_singular( 'lnb_stage' ) ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'lnb_core_stage_sans_moteurs' );
add_filter( 'wp_sitemaps_post_types', static fn( array $types ): array => array_diff_key( $types, array( 'lnb_stage' => 1 ) ) );
