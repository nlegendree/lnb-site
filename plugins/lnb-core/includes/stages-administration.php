<?php
/**
 * Stages dans l'administration : un formulaire par stage et par formateur, et un écran « Inscrits » par stage, pour
 * retirer, ajouter ou masquer quelqu'un. Pensé pour une personne qui ne connaît pas WordPress.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresse de l'écran des inscrits.
 *
 * @param int $stage Stage ; 0 pour la liste des stages.
 */
function lnb_core_adresse_inscrits( int $stage = 0 ): string {
	return admin_url( 'edit.php?post_type=lnb_stage&page=lnb-inscrits' . ( $stage ? '&stage=' . $stage : '' ) );
}

/**
 * Remplissage d'un stage en une phrase : « 8 inscrits sur 12, 2 en attente ».
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_remplissage( array $stage ): string {
	if ( ! $stage['places'] ) {
		return __( 'Nombre de places à écrire', 'lnb-core' );
	}
	/* translators: 1: inscrits, 2: places. */
	$phrase = sprintf( _n( '%1$d inscrit sur %2$d', '%1$d inscrits sur %2$d', max( 1, $stage['inscrits'] ), 'lnb-core' ), $stage['inscrits'], $stage['places'] );
	/* translators: %d: nombre de personnes. */
	return $phrase . ( $stage['attente'] ? ', ' . sprintf( __( '%d en attente', 'lnb-core' ), $stage['attente'] ) : '' );
}

/**
 * Combien de personnes ayant une place n'ont pas de règlement noté ; rien si toutes en ont un, ou si le stage n'a pas de prix.
 *
 * @param array<string, mixed>             $stage    Stage.
 * @param array<int, array<string, mixed>> $inscrits Inscriptions.
 */
function lnb_core_reglements_attendus( array $stage, array $inscrits ): string {
	$nombre = count( array_filter( array_slice( $inscrits, 0, $stage['places'] ), static fn( array $i ): bool => '' === $i['regle'] ) );
	if ( ! $nombre || '' === $stage['prix'] || preg_match( '/gratuit/i', $stage['prix'] ) ) {
		return '';
	}
	/* translators: %d: nombre de personnes. */
	return sprintf( _n( '%d règlement attendu', '%d règlements attendus', $nombre, 'lnb-core' ), $nombre );
}

/* Formulaires d'un stage et d'un formateur --------------------------------------------------------------------------- */

/**
 * Formulaire, sous le nom.
 *
 * @param WP_Post $post Stage ou formateur.
 */
function lnb_core_boite_stage( WP_Post $post ): void {
	if ( ! in_array( $post->post_type, array( 'lnb_stage', 'lnb_formateur' ), true ) ) {
		return;
	}
	$stage = 'lnb_stage' === $post->post_type;
	echo '<div class="postbox lnb-fiche"><div class="inside">';
	if ( $stage && 'publish' === $post->post_status ) {
		$donnees = lnb_core_stage( $post->ID );
		echo '<p class="lnb-fiche-inscrits"><strong>' . esc_html( lnb_core_remplissage( $donnees ) ) . '</strong> <a class="button" href="' . esc_url( lnb_core_adresse_inscrits( $post->ID ) ) . '">' . esc_html__( 'Voir les inscrits', 'lnb-core' ) . '</a></p>';
	}
	wp_nonce_field( 'lnb_stage', 'lnb_stage_jeton' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( $stage ? lnb_core_champs_stage() : lnb_core_champs_formateur() as $cle => [ $libelle, $type, $aide ] ) {
		$valeur = get_post_meta( $post->ID, $cle, true );
		echo '<tr><th scope="row">' . ( 'formateurs' === $type ? esc_html( $libelle ) : '<label for="' . esc_attr( $cle ) . '">' . esc_html( $libelle ) . '</label>' ) . '</th><td>';
		lnb_core_champ_stage( $cle, $type, $valeur );
		echo ( '' === $aide ? '' : '<p class="description" id="' . esc_attr( $cle ) . '-aide">' . esc_html( $aide ) . '</p>' ) . '</td></tr>';
	}
	// Le même bouton que « Publier », en bas du formulaire : inutile de remonter.
	$publie = 'publish' === $post->post_status;
	echo '</tbody></table><p class="lnb-actions"><input type="submit" class="button button-primary" name="' . ( $publie ? 'save' : 'publish' ) . '" value="' . esc_attr( $publie ? __( 'Enregistrer', 'lnb-core' ) : __( 'Publier', 'lnb-core' ) ) . '"></p></div></div>';
}
add_action( 'edit_form_after_title', 'lnb_core_boite_stage' );

/**
 * Pas d'enregistrement automatique sur ces formulaires : il ne garderait que le nom, et bloque « Publier » un instant.
 */
function lnb_core_sans_brouillon_auto(): void {
	if ( in_array( get_current_screen()->post_type ?? '', array( 'lnb_stage', 'lnb_formateur' ), true ) ) {
		wp_dequeue_script( 'autosave' );
	}
}
add_action( 'admin_enqueue_scripts', 'lnb_core_sans_brouillon_auto', 100 );

/**
 * Un champ du formulaire.
 *
 * @param string $cle    Méta.
 * @param string $type   Type du champ.
 * @param mixed  $valeur Valeur enregistrée.
 */
function lnb_core_champ_stage( string $cle, string $type, $valeur ): void {
	$attribs = sprintf( 'id="%1$s" name="%1$s"', esc_attr( $cle ) );
	switch ( $type ) {
		case 'textarea':
			echo '<textarea ' . $attribs . ' rows="5" class="large-text">' . esc_textarea( (string) $valeur ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé ci-dessus.
			break;
		case 'club':
		case 'etat':
			$choix = 'etat' === $type ? lnb_core_etats_stage() : array( '' => __( 'Choisir un club', 'lnb-core' ) ) + array_diff_key( lnb_core_clubs_inscription(), array_flip( array( 'autre', 'aucun' ) ) );
			echo '<select ' . $attribs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé ci-dessus.
			foreach ( $choix as $option => $nom ) {
				echo '<option value="' . esc_attr( (string) $option ) . '"' . selected( (string) $option, (string) $valeur, false ) . '>' . esc_html( $nom ) . '</option>';
			}
			echo '</select>';
			break;
		case 'formateurs':
			$fiches = get_posts( array( 'post_type' => 'lnb_formateur', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
			foreach ( $fiches as $fiche ) {
				echo '<p><label><input type="checkbox" name="' . esc_attr( $cle ) . '[]" value="' . esc_attr( (string) $fiche->ID ) . '"' . checked( in_array( $fiche->ID, array_map( 'intval', (array) $valeur ), true ), true, false ) . '> ' . esc_html( get_the_title( $fiche ) ) . '</label></p>';
			}
			echo '<p>' . esc_html( $fiches ? __( 'Il manque quelqu’un ? Enregistrez le stage, puis', 'lnb-core' ) : __( 'Aucune fiche pour l’instant. Enregistrez le stage, puis', 'lnb-core' ) ) . ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=lnb_formateur' ) ) . '">' . esc_html__( 'ajoutez un formateur', 'lnb-core' ) . '</a>.</p>';
			break;
		case 'checkbox':
			echo '<input type="checkbox" value="1" ' . $attribs . checked( $valeur, '1', false ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé ci-dessus.
			break;
		default:
			$plus = 'number' === $type ? ' min="1" max="200" required class="small-text"' : ( 'date' === $type ? ( 'lnb_debut' === $cle ? ' required' : '' ) : ' class="large-text"' );
			echo '<input type="' . esc_attr( $type ) . '" ' . $attribs . ' value="' . esc_attr( (string) $valeur ) . '"' . $plus . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé ci-dessus.
	}
}

/**
 * Enregistrement des deux formulaires.
 *
 * @param int     $id   Contenu.
 * @param WP_Post $post Contenu.
 */
function lnb_core_enregistrer_stage( int $id, WP_Post $post ): void {
	$jeton = isset( $_POST['lnb_stage_jeton'] ) ? sanitize_text_field( wp_unslash( $_POST['lnb_stage_jeton'] ) ) : '';
	if ( ! in_array( $post->post_type, array( 'lnb_stage', 'lnb_formateur' ), true ) || wp_is_post_revision( $id ) || ! wp_verify_nonce( $jeton, 'lnb_stage' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( 'lnb_stage' === $post->post_type ? lnb_core_champs_stage() : lnb_core_champs_formateur() as $cle => [ , $type ] ) {
		$recu = isset( $_POST[ $cle ] ) ? wp_unslash( $_POST[ $cle ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nettoyé selon le type ci-dessous.
		if ( 'formateurs' === $type ) {
			update_post_meta( $id, $cle, array_values( array_filter( array_map( 'absint', (array) $recu ) ) ) );
			continue;
		}
		$recu = is_string( $recu ) ? trim( $recu ) : '';
		update_post_meta(
			$id,
			$cle,
			wp_slash(
				match ( $type ) {
					'textarea' => sanitize_textarea_field( $recu ),
					'url'      => esc_url_raw( $recu, array( 'https', 'http' ) ),
					'number'   => (string) min( 200, absint( $recu ) ),
					'date'     => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $recu ) && wp_checkdate( (int) substr( $recu, 5, 2 ), (int) substr( $recu, 8, 2 ), (int) substr( $recu, 0, 4 ), $recu ) ? $recu : '',
					'checkbox' => '1' === $recu ? '1' : '',
					'club'     => absint( $recu ) ? (string) absint( $recu ) : '',
					default    => sanitize_text_field( $recu ),
				}
			)
		);
	}
	if ( 'lnb_stage' === $post->post_type ) {
		lnb_core_suivre_stage( $id );
	}
}
add_action( 'save_post', 'lnb_core_enregistrer_stage', 10, 2 );

/**
 * Le nom à écrire en haut du formulaire.
 *
 * @param string  $texte Texte grisé.
 * @param WP_Post $post  Contenu.
 */
function lnb_core_nom_a_ecrire( string $texte, WP_Post $post ): string {
	return array(
		'lnb_stage'     => __( 'Nom du stage, par exemple : Stage 3 bandes', 'lnb-core' ),
		'lnb_formateur' => __( 'Prénom et nom', 'lnb-core' ),
	)[ $post->post_type ] ?? $texte;
}
add_filter( 'enter_title_here', 'lnb_core_nom_a_ecrire', 10, 2 );

/**
 * Messages après l'enregistrement.
 *
 * @param array<string, array<int, string>> $messages Messages.
 */
function lnb_core_messages_stages( array $messages ): array {
	$lien     = ' <a href="' . esc_url( (string) get_permalink() ) . '">' . esc_html__( 'Voir le stage', 'lnb-core' ) . '</a>';
	$stage    = esc_html__( 'Stage enregistré.', 'lnb-core' ) . $lien;
	$fiche    = esc_html__( 'Fiche enregistrée. Elle s’affiche dans chaque stage où ce formateur est coché.', 'lnb-core' );
	$messages['lnb_stage']     = array( 1 => $stage, 4 => $stage, 6 => esc_html__( 'Le stage est sur le site.', 'lnb-core' ) . $lien ) + ( $messages['post'] ?? array() );
	$messages['lnb_formateur'] = array( 1 => $fiche, 4 => $fiche, 6 => $fiche ) + ( $messages['post'] ?? array() );
	return $messages;
}
add_filter( 'post_updated_messages', 'lnb_core_messages_stages' );

/* Liste des stages --------------------------------------------------------------------------------------------------- */

/**
 * Colonnes : date du stage et inscrits, à la place de la date de publication.
 *
 * @param string[] $colonnes Colonnes.
 */
function lnb_core_colonnes_stages( array $colonnes ): array {
	unset( $colonnes['date'] );
	return $colonnes + array(
		'lnb_jours'    => __( 'Date du stage', 'lnb-core' ),
		'lnb_inscrits' => __( 'Inscrits', 'lnb-core' ),
	);
}
add_filter( 'manage_lnb_stage_posts_columns', 'lnb_core_colonnes_stages' );

/**
 * Contenu de ces colonnes.
 *
 * @param string $colonne Colonne.
 * @param int    $id      Stage.
 */
function lnb_core_colonne_stage( string $colonne, int $id ): void {
	$stage = lnb_core_stage( $id );
	if ( 'lnb_jours' === $colonne ) {
		echo esc_html( ucfirst( lnb_core_jours_stage( $stage['debut'], $stage['fin'] ) ) );
	} elseif ( 'lnb_inscrits' === $colonne ) {
		echo '<p>' . esc_html( lnb_core_remplissage( $stage ) ) . '</p><p><a class="button" href="' . esc_url( lnb_core_adresse_inscrits( $id ) ) . '">' . esc_html__( 'Voir les inscrits', 'lnb-core' ) . '<span class="screen-reader-text"> : ' . esc_html( $stage['titre'] ) . '</span></a></p>';
	}
}
add_action( 'manage_lnb_stage_posts_custom_column', 'lnb_core_colonne_stage', 10, 2 );

/**
 * Le stage le plus récent d'abord ; les formateurs par nom.
 *
 * @param WP_Query $requete Requête.
 */
function lnb_core_ordre_stages( WP_Query $requete ): void {
	if ( ! is_admin() || ! $requete->is_main_query() || '' !== $requete->get( 'orderby' ) ) {
		return;
	}
	if ( 'lnb_stage' === $requete->get( 'post_type' ) ) {
		// Un stage sans date reste dans la liste.
		$requete->set( 'meta_query', array( 'relation' => 'OR', 'debut' => array( 'key' => 'lnb_debut' ), array( 'key' => 'lnb_debut', 'compare' => 'NOT EXISTS' ) ) );
		$requete->set( 'orderby', array( 'debut' => 'DESC' ) );
	} elseif ( 'lnb_formateur' === $requete->get( 'post_type' ) ) {
		$requete->set( 'orderby', 'title' );
		$requete->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'lnb_core_ordre_stages' );
add_filter( 'edit_lnb_stage_per_page', static fn(): int => 100 );
add_filter( 'edit_lnb_formateur_per_page', static fn(): int => 100 );

/* Écran des inscrits ------------------------------------------------------------------------------------------------- */

/**
 * Entrée « Inscrits » sous « Stages ».
 */
function lnb_core_menu_inscrits(): void {
	add_submenu_page( 'edit.php?post_type=lnb_stage', __( 'Inscrits', 'lnb-core' ), __( 'Inscrits', 'lnb-core' ), 'edit_others_posts', 'lnb-inscrits', 'lnb_core_page_inscrits' );
}
add_action( 'admin_menu', 'lnb_core_menu_inscrits' );

/**
 * Lignes des stages à venir, pour le tableau de bord et l'écran des inscrits.
 *
 * @return array<int, array{nom: string, detail: string, etat: string, boutons: string}>
 */
function lnb_core_lignes_stages(): array {
	return array_map(
		static fn( array $s ): array => array(
			'nom'     => $s['titre'],
			'detail'  => implode( ', ', array_filter( array( ucfirst( lnb_core_jours_stage( $s['debut'], $s['fin'] ) ), $s['lieu'] ) ) ),
			'etat'    => lnb_core_remplissage( $s ) . ( 'ouvert' === $s['etat'] ? '' : '. ' . lnb_core_places_stage( $s )[0] ),
			'boutons' => lnb_core_bouton_ligne( lnb_core_adresse_inscrits( $s['id'] ), __( 'Inscrits', 'lnb-core' ), $s['titre'], true ) . lnb_core_bouton_ligne( (string) get_edit_post_link( $s['id'], 'raw' ), __( 'Modifier', 'lnb-core' ), $s['titre'] ) . lnb_core_bouton_ligne( $s['url'], __( 'Voir', 'lnb-core' ), $s['titre'] ),
		),
		lnb_core_stages_a_venir()
	);
}

/**
 * Écran « Inscrits ».
 */
function lnb_core_page_inscrits(): void {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- simple lecture de l'écran demandé.
	$id  = isset( $_GET['stage'] ) ? absint( $_GET['stage'] ) : 0;
	$dit = isset( $_GET['fait'] ) ? sanitize_key( $_GET['fait'] ) : '';
	// phpcs:enable
	echo '<div class="wrap lnb-inscrits-admin">';
	if ( ! $id || 'lnb_stage' !== get_post_type( $id ) ) {
		$lignes = lnb_core_lignes_stages();
		echo '<h1>' . esc_html__( 'Inscrits', 'lnb-core' ) . '</h1>';
		if ( $lignes ) {
			lnb_core_lignes_admin( $lignes );
		} else {
			echo '<p>' . esc_html__( 'Aucun stage à venir.', 'lnb-core' ) . '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=lnb_stage' ) ) . '">' . esc_html__( 'Ajouter un stage', 'lnb-core' ) . '</a></p>';
		}
		echo '</div>';
		return;
	}

	$stage    = lnb_core_stage( $id );
	$inscrits = lnb_core_inscrits( $id );
	/* translators: %s: nom du stage. */
	echo '<h1>' . esc_html( sprintf( __( 'Inscrits : %s', 'lnb-core' ), $stage['titre'] ) ) . '</h1>';
	$messages = array(
		'ajoute' => array( 'success', __( 'La personne est inscrite.', 'lnb-core' ) ),
		'deja'   => array( 'info', __( 'Cette personne était déjà inscrite.', 'lnb-core' ) ),
		'retire' => array( 'success', __( 'La personne est retirée de la liste.', 'lnb-core' ) ),
		'regle'  => array( 'success', __( 'Les règlements sont enregistrés.', 'lnb-core' ) ),
		'masque' => array( 'success', __( 'C’est changé sur le site.', 'lnb-core' ) ),
		'erreur' => array( 'error', __( 'Écrivez un prénom et un nom, une adresse e-mail complète ou rien, et choisissez un club.', 'lnb-core' ) ),
	);
	if ( isset( $messages[ $dit ] ) ) {
		wp_admin_notice( esc_html( $messages[ $dit ][1] ), array( 'type' => $messages[ $dit ][0] ) );
	}
	$attendus = lnb_core_reglements_attendus( $stage, $inscrits );
	echo '<p class="lnb-resume"><strong>' . esc_html( lnb_core_remplissage( $stage ) . ( '' === $attendus ? '' : ', ' . $attendus ) ) . '</strong><br>' . esc_html( implode( ', ', array_filter( array( ucfirst( lnb_core_jours_stage( $stage['debut'], $stage['fin'] ) ), $stage['prix'] ) ) ) ) . '</p><p class="lnb-actions">'
		. '<a class="button" href="' . esc_url( (string) get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html__( 'Modifier le stage', 'lnb-core' ) . '</a>'
		. '<a class="button" href="' . esc_url( $stage['url'] ) . '">' . esc_html__( 'Voir la page', 'lnb-core' ) . '</a>';
	$emails = array_unique( array_filter( array_column( $inscrits, 'email' ) ) );
	if ( $emails ) {
		echo '<a class="button" href="' . esc_url( 'mailto:?bcc=' . implode( ',', array_map( 'rawurlencode', $emails ) ) . '&subject=' . rawurlencode( $stage['titre'] ) ) . '">' . esc_html__( 'Écrire à tous', 'lnb-core' ) . '</a>';
	}
	echo '</p>';

	if ( $inscrits ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lnb_inscrits"><input type="hidden" name="stage" value="' . esc_attr( (string) $id ) . '">';
		wp_nonce_field( 'lnb_inscrits_' . $id, 'lnb_core_jeton' );
		// La touche Entrée dans une case enregistre les règlements : sans ce bouton, elle masquerait le premier nom.
		echo '<button type="submit" class="screen-reader-text" name="regler" value="1" tabindex="-1" aria-hidden="true">' . esc_html__( 'Enregistrer les règlements', 'lnb-core' ) . '</button>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Rang', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'Nom', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'Club', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'E-mail', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'Inscrit le', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'Règlement', 'lnb-core' ) . '</th><th scope="col">' . esc_html__( 'Actions', 'lnb-core' ) . '</th></tr></thead><tbody>';
		foreach ( $inscrits as $rang => $i ) {
			if ( $rang === $stage['places'] ) {
				echo '<tr class="lnb-attente"><th colspan="7" scope="rowgroup">' . esc_html__( 'Liste d’attente', 'lnb-core' ) . '</th></tr>';
			}
			$suivant  = $rang < $stage['places'] && $stage['attente'] ? $inscrits[ $stage['places'] ]['nom'] : '';
			/* translators: %s: nom. */
			$question = sprintf( __( 'Retirer %s ? Son inscription sera effacée.', 'lnb-core' ), $i['nom'] )
				/* translators: %s: nom. */
				. ( '' === $suivant ? '' : ' ' . sprintf( __( '%s prendra sa place et recevra un mail.', 'lnb-core' ), $suivant ) )
				/* translators: %s: règlement noté. */
				. ( '' === $i['regle'] ? '' : ' ' . sprintf( __( 'Règlement noté : %s.', 'lnb-core' ), $i['regle'] ) );
			echo '<tr><td>' . esc_html( (string) ( $rang < $stage['places'] ? $rang + 1 : $rang + 1 - $stage['places'] ) ) . '</td><td><strong>' . esc_html( $i['nom'] ) . '</strong>' . ( $i['masque'] ? '<br><em>' . esc_html__( 'nom masqué sur le site', 'lnb-core' ) . '</em>' : '' ) . '</td><td>' . esc_html( $i['club'] ) . '</td><td>'
				. ( '' === $i['email'] ? '' : '<a href="' . esc_url( 'mailto:' . $i['email'] ) . '">' . esc_html( $i['email'] ) . '</a>' )
				. ( '0' === $i['mail'] ? '<br><em>' . esc_html__( 'aucun mail envoyé : à prévenir', 'lnb-core' ) . '</em>' : '' ) . '</td><td>' . esc_html( (string) mysql2date( 'j F, G\hi', $i['date'] ) ) . '</td><td class="lnb-regle">'
				/* translators: %s: nom. */
				. '<input type="text" name="reglement[' . esc_attr( (string) $i['id'] ) . ']" value="' . esc_attr( $i['regle'] ) . '" maxlength="80" aria-label="' . esc_attr( sprintf( __( 'Règlement de %s', 'lnb-core' ), $i['nom'] ) ) . '">'
				. ( '' === $i['regle'] ? '<button type="submit" class="button" name="paye" value="' . esc_attr( (string) $i['id'] ) . '">' . esc_html__( 'Payé', 'lnb-core' ) . '<span class="screen-reader-text"> : ' . esc_html( $i['nom'] ) . '</span></button>' : '' ) . '</td><td class="lnb-actions">'
				. '<button type="submit" class="button" name="masquer" value="' . esc_attr( (string) $i['id'] ) . '">' . esc_html( $i['masque'] ? __( 'Afficher le nom', 'lnb-core' ) : __( 'Masquer le nom', 'lnb-core' ) ) . '<span class="screen-reader-text"> : ' . esc_html( $i['nom'] ) . '</span></button>'
				. '<button type="submit" class="button lnb-retirer" name="retirer" value="' . esc_attr( (string) $i['id'] ) . '" data-lnb-question="' . esc_attr( $question ) . '">' . esc_html__( 'Retirer', 'lnb-core' ) . '<span class="screen-reader-text"> : ' . esc_html( $i['nom'] ) . '</span></button></td></tr>';
		}
		echo '</tbody></table><p class="lnb-regler"><button type="submit" class="button button-primary" name="regler" value="1">' . esc_html__( 'Enregistrer les règlements', 'lnb-core' ) . '</button> ' . esc_html__( '« Payé » note la date du jour. On peut aussi écrire dans la case : 10 € par chèque, gratuit, payé par la ligue… Rien de tout cela n’est montré sur le site.', 'lnb-core' ) . '</p></form>';
		wp_print_inline_script_tag( 'document.querySelectorAll("[data-lnb-question]").forEach((b)=>b.addEventListener("click",(e)=>{if(!window.confirm(b.dataset.lnbQuestion)){e.preventDefault();}}));' );
	} else {
		echo '<p>' . esc_html__( 'Personne n’est encore inscrit.', 'lnb-core' ) . '</p>';
	}

	echo '<h2>' . esc_html__( 'Inscrire quelqu’un', 'lnb-core' ) . '</h2><p>' . esc_html__( 'Pour une personne qui vous a écrit ou appelé. Elle prend la suite de la liste.', 'lnb-core' ) . '</p><form class="lnb-ajout" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lnb_inscrits"><input type="hidden" name="stage" value="' . esc_attr( (string) $id ) . '">';
	wp_nonce_field( 'lnb_inscrits_' . $id, 'lnb_core_jeton', true, true );
	echo '<p><label for="lnb-nom">' . esc_html__( 'Prénom et nom', 'lnb-core' ) . '</label><input type="text" id="lnb-nom" name="nom" maxlength="80" required></p><p><label for="lnb-email">' . esc_html__( 'E-mail (facultatif)', 'lnb-core' ) . '</label><input type="email" id="lnb-email" name="email" maxlength="100"></p><p><label for="lnb-club">' . esc_html__( 'Club', 'lnb-core' ) . '</label><select id="lnb-club" name="club" required><option value="">' . esc_html__( 'Choisir un club', 'lnb-core' ) . '</option>';
	foreach ( lnb_core_clubs_inscription() as $valeur => $nom ) {
		echo '<option value="' . esc_attr( (string) $valeur ) . '">' . esc_html( $nom ) . '</option>';
	}
	echo '</select></p><p><button type="submit" class="button button-primary" name="ajouter" value="1">' . esc_html__( 'Inscrire', 'lnb-core' ) . '</button></p></form>';
	/* translators: %d: nombre de mois. */
	echo '<p class="description">' . esc_html( sprintf( __( 'Le site montre le nom et le club, jamais l’e-mail. Les inscriptions s’effacent toutes seules %d mois après le stage.', 'lnb-core' ), (int) round( LNB_CORE_INSCRIPTIONS_JOURS / 30 ) ) ) . '</p></div>';
}

/**
 * Actions de l'écran : inscrire, retirer, noter les règlements, masquer ou afficher un nom.
 */
function lnb_core_changer_inscrits(): void {
	$stage = isset( $_POST['stage'] ) ? absint( $_POST['stage'] ) : 0;
	check_admin_referer( 'lnb_inscrits_' . $stage, 'lnb_core_jeton' );
	if ( ! current_user_can( 'edit_others_posts' ) || 'lnb_stage' !== get_post_type( $stage ) ) {
		wp_die( esc_html__( 'Vous n’avez pas le droit de changer les inscrits.', 'lnb-core' ), 403 );
	}
	$lire = static fn( string $cle ): string => isset( $_POST[ $cle ] ) && is_string( $_POST[ $cle ] ) ? sanitize_text_field( wp_unslash( $_POST[ $cle ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- vérifié ci-dessus.
	$fait = '' === $lire( 'regler' ) ? '' : 'regle';
	// Chaque bouton du tableau enregistre aussi les règlements déjà écrits, pour ne rien perdre.
	$regles = isset( $_POST['reglement'] ) && is_array( $_POST['reglement'] ) ? map_deep( wp_unslash( $_POST['reglement'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- vérifié ci-dessus, nettoyé ici.
	$paye   = (int) $lire( 'paye' );
	foreach ( $regles ? lnb_core_inscrits( $stage ) : array() as $inscrit ) {
		$regle = $regles[ $inscrit['id'] ] ?? $inscrit['regle'];
		if ( $paye === $inscrit['id'] ) {
			$fait = 'regle';
			/* translators: %s: date. */
			$regle = is_string( $regle ) && '' !== $regle ? $regle : sprintf( __( 'Payé le %s', 'lnb-core' ), wp_date( 'd/m/Y' ) );
		}
		if ( is_string( $regle ) && $regle !== $inscrit['regle'] ) {
			update_post_meta( $inscrit['id'], 'lnb_reglement', wp_slash( mb_substr( $regle, 0, 80 ) ) );
		}
	}
	$id = (int) ( $lire( 'retirer' ) ?: $lire( 'masquer' ) );
	if ( $id && lnb_core_rang( $stage, $id ) ) {
		if ( '' !== $lire( 'retirer' ) ) {
			wp_delete_post( $id, true );
			lnb_core_suivre_stage( $stage );
			$fait = 'retire';
		} else {
			update_post_meta( $id, 'lnb_masque', '1' === get_post_meta( $id, 'lnb_masque', true ) ? '' : '1' );
			$fait = 'masque';
		}
	} elseif ( '' !== $lire( 'ajouter' ) ) {
		$nom   = lnb_core_nom_inscrit( $lire( 'nom' ) );
		$email = $lire( 'email' );
		$fait  = 'erreur';
		if ( '' !== $nom && ( '' === $email || is_email( $email ) ) && isset( lnb_core_clubs_inscription()[ $lire( 'club' ) ] ) ) {
			$inscription = lnb_core_inscrire( $stage, $nom, sanitize_email( $email ), $lire( 'club' ) );
			$fait        = $inscription['nouveau'] ? 'ajoute' : ( $inscription['id'] ? 'deja' : 'erreur' );
			lnb_core_suivre_stage( $stage );
		}
	}
	wp_safe_redirect( add_query_arg( 'fait', $fait, lnb_core_adresse_inscrits( $stage ) ) );
	exit;
}
add_action( 'admin_post_lnb_inscrits', 'lnb_core_changer_inscrits' );
