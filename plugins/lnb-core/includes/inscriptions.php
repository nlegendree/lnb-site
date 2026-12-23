<?php
/**
 * Inscriptions aux stages, dans l'ordre d'arrivée : les premiers ont une place, les suivants attendent. Personne n'a de
 * rang enregistré ; il se lit dans l'ordre des inscriptions. Quand quelqu'un est retiré, le premier en attente a donc sa
 * place, et un mail le lui dit.
 *
 * Données personnelles : nom, club et e-mail, rien d'autre. La page du stage montre le nom et le club, jamais l'e-mail.
 * Tout est effacé LNB_CORE_INSCRIPTIONS_JOURS jours après le stage. Contre les robots, sans service extérieur : un champ
 * piège, un délai signé, un nombre d'envois limité par connexion.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

const LNB_CORE_INSCRIPTIONS_JOURS = 90;

/* Données ------------------------------------------------------------------------------------------------------- */

/**
 * Inscriptions d'un stage, dans l'ordre d'arrivée.
 *
 * @param int $stage Stage.
 * @return array<int, array{id: int, nom: string, club: string, email: string, masque: bool, etat: string, mail: string, date: string}>
 */
function lnb_core_inscrits( int $stage ): array {
	$fiches = $stage ? get_posts(
		array(
			'post_type'   => 'lnb_inscription',
			'post_status' => 'private',
			'post_parent' => $stage,
			'numberposts' => -1,
			'orderby'     => 'ID',
			'order'       => 'ASC',
		)
	) : array();
	return array_map(
		static fn( WP_Post $p ): array => array(
			'id'     => $p->ID,
			'nom'    => $p->post_title,
			'club'   => lnb_core_nom_club_inscrit( (string) get_post_meta( $p->ID, 'lnb_club', true ) ),
			'email'  => (string) get_post_meta( $p->ID, 'lnb_email', true ),
			'masque' => '1' === get_post_meta( $p->ID, 'lnb_masque', true ),
			'etat'   => (string) get_post_meta( $p->ID, 'lnb_etat', true ),
			'mail'   => (string) get_post_meta( $p->ID, 'lnb_mail', true ),
			'regle'  => (string) get_post_meta( $p->ID, 'lnb_reglement', true ),
			'date'   => $p->post_date,
		),
		$fiches
	);
}

/**
 * Choix de la liste « Club » : valeur => nom. Les clubs de la ligue par ordre alphabétique, puis les autres cas.
 *
 * @return array<string, string>
 */
function lnb_core_clubs_inscription(): array {
	$clubs = array();
	foreach ( get_posts( array( 'post_type' => 'lnb_club', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $club ) {
		$clubs[ (string) $club->ID ] = html_entity_decode( get_the_title( $club ), ENT_QUOTES, 'UTF-8' );
	}
	return $clubs + array(
		'autre' => __( 'Un autre club', 'lnb-core' ),
		'aucun' => __( 'Pas encore de club', 'lnb-core' ),
	);
}

/**
 * Nom du club d'un inscrit, d'après la valeur enregistrée.
 *
 * @param string $valeur Numéro de la fiche, « autre » ou « aucun ».
 */
function lnb_core_nom_club_inscrit( string $valeur ): string {
	if ( ctype_digit( $valeur ) ) {
		return html_entity_decode( get_the_title( (int) $valeur ), ENT_QUOTES, 'UTF-8' );
	}
	return 'autre' === $valeur ? __( 'Autre club', 'lnb-core' ) : '';
}

/**
 * Inscrit une personne, sans rien vérifier d'autre qu'un doublon (même nom, même e-mail, même stage).
 *
 * @param int    $stage Stage.
 * @param string $nom   Prénom et nom.
 * @param string $email Adresse e-mail, ou rien.
 * @param string $club  Valeur de lnb_core_clubs_inscription().
 * @return array{id: int, nouveau: bool} 0 si WordPress a refusé.
 */
function lnb_core_inscrire( int $stage, string $nom, string $email, string $club ): array {
	$cle = static fn( string $n, string $e ): string => sanitize_title( $n ) . '|' . strtolower( $e );
	$id  = wp_insert_post(
		wp_slash(
			array(
				'post_type'   => 'lnb_inscription',
				'post_status' => 'private',
				'post_parent' => $stage,
				'post_title'  => $nom,
				'post_name'   => 'inscription-' . wp_generate_uuid4(),
				'post_author' => 0,
				'meta_input'  => array(
					'lnb_email' => $email,
					'lnb_club'  => $club,
				),
			)
		)
	);
	// Vérifié après coup : deux clics rapprochés ne donnent qu'une inscription, la première.
	foreach ( $id ? lnb_core_inscrits( $stage ) : array() as $inscrit ) {
		if ( $cle( $inscrit['nom'], $inscrit['email'] ) === $cle( $nom, $email ) ) {
			if ( $inscrit['id'] !== $id ) {
				wp_delete_post( $id, true );
			}
			return array(
				'id'      => $inscrit['id'],
				'nouveau' => $inscrit['id'] === $id,
			);
		}
	}
	return array(
		'id'      => (int) $id,
		'nouveau' => (bool) $id,
	);
}

/**
 * Rang d'une inscription dans son stage, à partir de 1 ; 0 si elle n'y est plus.
 *
 * @param int $stage Stage.
 * @param int $id    Inscription.
 */
function lnb_core_rang( int $stage, int $id ): int {
	$rang = array_search( $id, array_column( lnb_core_inscrits( $stage ), 'id' ), true );
	return false === $rang ? 0 : $rang + 1;
}

/**
 * Met à jour ce que chacun sait de sa place, après une inscription, un retrait ou un changement du nombre de places.
 * Une personne qui quitte la liste d'attente reçoit un mail.
 *
 * @param int $id Stage.
 */
function lnb_core_suivre_stage( int $id ): void {
	$stage = lnb_core_stage( $id );
	if ( ! $stage['publie'] || 'annule' === $stage['etat'] || lnb_core_stage_passe( $stage ) ) {
		return;
	}
	foreach ( lnb_core_inscrits( $id ) as $rang => $inscrit ) {
		$etat = $rang < $stage['places'] ? 'place' : 'attente';
		if ( $etat === $inscrit['etat'] ) {
			continue;
		}
		update_post_meta( $inscrit['id'], 'lnb_etat', $etat );
		if ( 'attente' === $inscrit['etat'] ) {
			lnb_core_ecrire_inscrit(
				$inscrit,
				$stage,
				/* translators: %s: nom du stage. */
				sprintf( __( 'Une place pour vous : %s', 'lnb-core' ), $stage['titre'] ),
				__( 'Une place s’est libérée : vous étiez sur la liste d’attente, vous êtes maintenant inscrit.', 'lnb-core' )
			);
		}
	}
}

/* Mails --------------------------------------------------------------------------------------------------------- */

/**
 * Où écrire pour annuler : adresse des stages, sinon celle de la ligue, sinon rien (le formulaire de contact).
 */
function lnb_core_email_stages(): string {
	return lnb_core_info( 'email_stages' ) ?: lnb_core_info( 'email' );
}

/**
 * À qui écrire au sujet d'un stage, en texte simple ou avec un lien : « écrivez à … ».
 *
 * @param bool $lien Avec un lien.
 */
function lnb_core_ecrire_aux_stages( bool $lien ): string {
	$email = lnb_core_email_stages();
	if ( '' !== $email ) {
		/* translators: %s: adresse e-mail. */
		return sprintf( __( 'écrivez à %s', 'lnb-core' ), $lien ? '<a href="' . esc_url( 'mailto:' . antispambot( $email ) ) . '">' . antispambot( $email ) . '</a>' : $email );
	}
	$url = function_exists( 'lnb_url_contact' ) ? lnb_url_contact( 'Stage' ) : home_url( '/contact/' );
	/* translators: %s: adresse ou lien de la page Contact. */
	return sprintf( __( 'écrivez à la ligue : %s', 'lnb-core' ), $lien ? '<a href="' . esc_url( $url ) . '">' . esc_html__( 'page Contact', 'lnb-core' ) . '</a>' : $url );
}

/**
 * Phrase « Pour annuler » du site : le lien du mail, et une adresse pour qui ne l'a pas.
 *
 * @param bool $mail La personne a reçu, ou va recevoir, un mail.
 */
function lnb_core_phrase_annuler( bool $mail = true ): string {
	/* translators: %s: « écrivez à … ». */
	return sprintf( $mail ? __( 'Pour annuler, ouvrez le lien reçu par mail. Si vous ne l’avez plus, %s.', 'lnb-core' ) : __( 'Pour annuler, %s.', 'lnb-core' ), lnb_core_ecrire_aux_stages( true ) );
}

/**
 * Signature du lien d'annulation. Il n'est donné que dans le mail : elle diffère de celle de la page de confirmation.
 *
 * @param int $id Inscription.
 */
function lnb_core_code_annulation( int $id ): string {
	return wp_hash( 'lnb_annuler|' . $id );
}

/**
 * Lien personnel « Annuler mon inscription ».
 *
 * @param int    $id  Inscription.
 * @param string $url Page du stage.
 */
function lnb_core_lien_annulation( int $id, string $url ): string {
	return add_query_arg(
		array(
			'annuler' => $id,
			'code'    => lnb_core_code_annulation( $id ),
		),
		$url
	) . '#inscription';
}

/**
 * Écrit à un inscrit, et retient si le mail est parti : l'écran des inscrits signale ceux qu'il faut prévenir.
 *
 * @param array<string, mixed> $inscrit Inscription.
 * @param array<string, mixed> $stage   Stage.
 * @param string               $sujet   Sujet.
 * @param string               $phrase  Première phrase.
 */
function lnb_core_ecrire_inscrit( array $inscrit, array $stage, string $sujet, string $phrase ): void {
	$envoye = false;
	if ( '' !== $inscrit['email'] ) {
		$email   = lnb_core_email_stages();
		$lignes  = array_filter( array( $stage['titre'], ucfirst( lnb_core_jours_stage( $stage['debut'], $stage['fin'] ) ), $stage['horaires'], $stage['lieu'], $stage['url'] ) );
		/* translators: %s: prénom et nom. */
		$message = sprintf( __( 'Bonjour %s,', 'lnb-core' ), $inscrit['nom'] ) . "\n\n" . $phrase . "\n\n" . implode( "\n", $lignes ) . "\n\n" . __( 'Pour annuler votre inscription, ouvrez ce lien :', 'lnb-core' ) . "\n" . lnb_core_lien_annulation( $inscrit['id'], $stage['url'] ) . "\n\n"
			/* translators: %s: « écrivez à … ». */
			. sprintf( __( 'Pour toute question, %s', 'lnb-core' ), lnb_core_ecrire_aux_stages( false ) ) . ( '' === $email ? "\n" . __( 'Ne répondez pas à ce mail : la réponse ne serait pas lue.', 'lnb-core' ) : '' ) . "\n\n" . html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . "\n";
		// Le mail porte le nom de la ligue, pas « WordPress ».
		$ligue = static fn(): string => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		add_filter( 'wp_mail_from_name', $ligue );
		$envoye = wp_mail( $inscrit['email'], $sujet, $message, '' === $email ? array() : array( 'Reply-To: ' . $email ) );
		remove_filter( 'wp_mail_from_name', $ligue );
	}
	update_post_meta( $inscrit['id'], 'lnb_mail', $envoye ? '1' : '0' );
}

/**
 * Prévient le responsable des stages, si son adresse est renseignée. Le mail ne donne pas celle de l'inscrit.
 *
 * @param array<string, mixed> $inscrit Inscription.
 * @param array<string, mixed> $stage   Stage.
 * @param string               $sujet   Sujet.
 * @param string               $phrase  Ce qui s'est passé.
 */
function lnb_core_prevenir_responsable( array $inscrit, array $stage, string $sujet, string $phrase ): void {
	$email = lnb_core_info( 'email_stages' );
	if ( '' === $email ) {
		return;
	}
	wp_mail(
		$email,
		$sujet,
		implode( ', ', array_filter( array( $inscrit['nom'], $inscrit['club'] ) ) ) . "\n" . $phrase . "\n\n" . __( 'Tous les inscrits :', 'lnb-core' ) . "\n" . lnb_core_adresse_inscrits( $stage['id'] ) . "\n"
	);
}

/* Inscription en ligne ------------------------------------------------------------------------------------------- */

/**
 * Erreurs de l'envoi en cours : champ => message ; « tout » pour le formulaire entier.
 *
 * @param array<string, string>|null $nouvelles Erreurs à retenir.
 * @return array<string, string>
 */
function lnb_core_erreurs_inscription( ?array $nouvelles = null ): array {
	static $erreurs = array();
	$erreurs = $nouvelles ?? $erreurs;
	return $erreurs;
}

/**
 * Heure d'affichage du formulaire, signée.
 *
 * @param int $stage Stage.
 * @param int $heure Heure.
 */
function lnb_core_jeton_inscription( int $stage, int $heure ): string {
	return $heure . '-' . wp_hash( "lnb_inscription|$stage|$heure" );
}

/**
 * Pourquoi cet envoi ressemble à celui d'un robot, ou rien.
 *
 * @param int                   $stage Stage.
 * @param array<string, string> $recu  Champs reçus.
 */
function lnb_core_robot_inscription( int $stage, array $recu ): string {
	$heure = (int) $recu['jeton'];
	$age   = time() - $heure;
	if ( ! hash_equals( lnb_core_jeton_inscription( $stage, $heure ), $recu['jeton'] ) || '' !== $recu['suite'] || $age < 2 || $age > DAY_IN_SECONDS ) {
		return __( 'L’envoi n’a pas marché. Vérifiez les champs, puis recommencez.', 'lnb-core' );
	}
	// L'adresse de connexion n'est gardée qu'une heure, et brouillée. Un club peut inscrire plusieurs joueurs.
	$cle    = 'lnb_envois_' . substr( wp_hash( 'lnb|' . sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) ) ), 0, 20 );
	$envois = (int) get_transient( $cle );
	if ( $envois >= 20 ) {
		return __( 'Trop d’inscriptions envoyées à la suite. Réessayez dans une heure.', 'lnb-core' );
	}
	set_transient( $cle, $envois + 1, HOUR_IN_SECONDS );
	return '';
}

/**
 * Nettoie et vérifie un nom.
 *
 * @param string $nom Nom reçu.
 * @return string Nom, ou rien s'il ne convient pas.
 */
function lnb_core_nom_inscrit( string $nom ): string {
	$nom = trim( (string) preg_replace( '/\s+/u', ' ', $nom ) );
	return mb_strlen( $nom ) <= 80 && preg_match( '/^[\p{L}\p{M}\'’.\-]+( [\p{L}\p{M}\'’.\-]+)+$/u', $nom ) && ! preg_match( '/www\.|\.\p{L}{2,}$/iu', $nom ) ? $nom : '';
}

/**
 * Champs envoyés par le formulaire public.
 *
 * @return array<string, string>
 */
function lnb_core_champs_recus(): array {
	$recu = array();
	foreach ( array( 'nom', 'email', 'club', 'suite', 'jeton' ) as $champ ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- formulaire public : le jeton signé fait office de contrôle.
		$valeur         = $_POST[ 'lnb_' . $champ ] ?? '';
		$recu[ $champ ] = is_string( $valeur ) ? sanitize_text_field( wp_unslash( $valeur ) ) : '';
	}
	return $recu;
}

/**
 * Reçoit le formulaire de la page d'un stage. Réussi : la page se recharge avec le résultat. Sinon, elle s'affiche avec
 * les erreurs et les champs déjà remplis.
 */
function lnb_core_recevoir_inscription(): void {
	if ( ! is_singular( array( 'lnb_stage', 'page' ) ) ) {
		return;
	}
	$id = get_queried_object_id();
	if ( is_singular( 'lnb_stage' ) || has_block( 'lnb/stages', $id ) ) {
		nocache_headers(); // Le nombre de places doit être juste.
	}
	if ( ! is_singular( 'lnb_stage' ) || ! isset( $_POST['lnb_inscription'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- voir lnb_core_champs_recus().
		return;
	}
	$recu    = lnb_core_champs_recus();
	$stage   = lnb_core_stage( $id );
	$nom     = lnb_core_nom_inscrit( $recu['nom'] );
	$erreurs = array();
	if ( ! lnb_core_stage_ouvert( $stage ) ) {
		lnb_core_erreurs_inscription( array( 'tout' => __( 'Les inscriptions sont fermées.', 'lnb-core' ) ) );
		return;
	}
	if ( '' === $nom ) {
		$erreurs['nom'] = __( 'Écrivez le prénom et le nom.', 'lnb-core' );
	}
	if ( ! is_email( $recu['email'] ) ) {
		$erreurs['email'] = __( 'Écrivez une adresse complète, comme nom@exemple.fr.', 'lnb-core' );
	}
	if ( ! isset( lnb_core_clubs_inscription()[ $recu['club'] ] ) ) {
		$erreurs['club'] = __( 'Choisissez un club dans la liste.', 'lnb-core' );
	}
	$robot = $erreurs ? '' : lnb_core_robot_inscription( $id, $recu );
	if ( '' !== $robot ) {
		$erreurs['tout'] = $robot;
	}
	$inscription = $erreurs ? array() : lnb_core_inscrire( $id, $nom, sanitize_email( $recu['email'] ), $recu['club'] );
	if ( ! $erreurs && ! $inscription['id'] ) {
		$erreurs['tout'] = __( 'L’inscription n’a pas pu être enregistrée. Réessayez dans un moment.', 'lnb-core' );
	}
	if ( $erreurs ) {
		lnb_core_erreurs_inscription( $erreurs );
		return;
	}
	if ( $inscription['nouveau'] ) {
		lnb_core_suivre_stage( $id );
		$rang    = lnb_core_rang( $id, $inscription['id'] );
		$inscrit = lnb_core_inscrits( $id )[ $rang - 1 ] ?? null;
		if ( $inscrit ) {
			$place = $rang <= $stage['places'];
			lnb_core_ecrire_inscrit(
				$inscrit,
				$stage,
				/* translators: %s: nom du stage. */
				sprintf( $place ? __( 'Inscription : %s', 'lnb-core' ) : __( 'Liste d’attente : %s', 'lnb-core' ), $stage['titre'] ),
				$place ? __( 'Votre inscription est enregistrée, vous avez une place.', 'lnb-core' ) : __( 'Le stage est complet : vous êtes sur la liste d’attente. Si une place se libère, un mail vous le dira.', 'lnb-core' )
			);
			/* translators: %s: nom du stage. */
			lnb_core_prevenir_responsable( $inscrit, $stage, sprintf( __( 'Nouvelle inscription : %s', 'lnb-core' ), $stage['titre'] ), $place ? __( 'A une place.', 'lnb-core' ) : __( 'Sur la liste d’attente.', 'lnb-core' ) );
		}
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'inscrit' => $inscription['id'],
				'cle'     => wp_hash( 'lnb_inscrit|' . $inscription['id'] ),
			),
			$stage['url']
		) . '#inscription',
		303
	);
	exit;
}
add_action( 'template_redirect', 'lnb_core_recevoir_inscription' );

/**
 * Inscription visée par le lien d'annulation de la page demandée ; 0 sans lien, ou si sa signature est fausse.
 */
function lnb_core_annulation_demandee(): int {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lien signé, propre à une inscription.
	$id   = isset( $_GET['annuler'] ) ? absint( $_GET['annuler'] ) : 0;
	$code = isset( $_GET['code'] ) && is_string( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
	// phpcs:enable
	return $id && hash_equals( lnb_core_code_annulation( $id ), $code ) ? $id : 0;
}

/**
 * Annule une inscription, une fois l'annulation confirmée sur la page. Ouvrir le lien ne suffit pas : des messageries
 * ouvrent d'avance les liens des mails.
 */
function lnb_core_recevoir_annulation(): void {
	if ( ! is_singular( 'lnb_stage' ) || ! isset( $_POST['lnb_annulation'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- le lien signé fait office de contrôle.
		return;
	}
	$stage = lnb_core_stage( get_queried_object_id() );
	$id    = lnb_core_annulation_demandee();
	$rang  = $id ? lnb_core_rang( $stage['id'], $id ) : 0;
	if ( ! $rang || $stage['debut'] <= lnb_core_aujourdhui() ) {
		return;
	}
	$inscrit = lnb_core_inscrits( $stage['id'] )[ $rang - 1 ];
	wp_delete_post( $id, true );
	lnb_core_suivre_stage( $stage['id'] );
	/* translators: %s: règlement noté. */
	$regle = '' === $inscrit['regle'] ? '' : ' ' . sprintf( __( 'Règlement noté : %s.', 'lnb-core' ), $inscrit['regle'] );
	/* translators: %s: nom du stage. */
	lnb_core_prevenir_responsable( $inscrit, $stage, sprintf( __( 'Annulation : %s', 'lnb-core' ), $stage['titre'] ), ( $rang <= $stage['places'] && $stage['attente'] ? __( 'Inscription annulée. La première personne en attente a pris la place.', 'lnb-core' ) : __( 'Inscription annulée.', 'lnb-core' ) ) . $regle );
	wp_safe_redirect( lnb_core_lien_annulation( $id, $stage['url'] ), 303 );
	exit;
}
add_action( 'template_redirect', 'lnb_core_recevoir_annulation' );

/**
 * Section ouverte par le lien d'annulation : la question, puis la réponse. Rien sans ce lien.
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_section_annulation( array $stage ): string {
	$id = lnb_core_annulation_demandee();
	if ( ! $id ) {
		return '';
	}
	$rang = lnb_core_rang( $stage['id'], $id );
	if ( ! $rang ) {
		return '<section id="inscription"><h2>' . esc_html__( 'Inscription annulée', 'lnb-core' ) . '</h2><p class="lnb-message lnb-message-bien" role="status">' . esc_html__( 'C’est fait : vous n’êtes plus sur la liste de ce stage.', 'lnb-core' ) . '</p></section>';
	}
	$titre = '<section id="inscription"><h2>' . esc_html__( 'Annuler mon inscription', 'lnb-core' ) . '</h2>';
	if ( $stage['debut'] <= lnb_core_aujourdhui() ) {
		/* translators: %s: « écrivez à … ». */
		return $titre . '<p>' . sprintf( __( 'Le stage a commencé : on ne peut plus annuler en ligne. Pour prévenir, %s.', 'lnb-core' ), lnb_core_ecrire_aux_stages( true ) ) . '</p></section>';
	}
	/* translators: %s: prénom et nom. */
	return $titre . '<p><strong>' . esc_html( sprintf( __( 'Annuler l’inscription de %s ?', 'lnb-core' ), get_post_field( 'post_title', $id, 'raw' ) ) ) . '</strong> '
		. esc_html( $rang <= $stage['places'] ? __( 'La place sera libérée.', 'lnb-core' ) : __( 'Vous quitterez la liste d’attente.', 'lnb-core' ) ) . '</p>'
		. '<form class="lnb-annulation" method="post" action="' . esc_url( lnb_core_lien_annulation( $id, $stage['url'] ) ) . '"><button type="submit" class="wp-element-button" name="lnb_annulation" value="1">' . esc_html__( 'Oui, annuler', 'lnb-core' ) . '</button>'
		. lnb_core_bouton( $stage['url'], __( 'Non, garder', 'lnb-core' ), false ) . '</form></section>';
}

/**
 * Réponse à la personne qui vient de s'inscrire, ou rien.
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_reponse_inscription( array $stage ): string {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lien signé, simple lecture.
	$id  = isset( $_GET['inscrit'] ) ? absint( $_GET['inscrit'] ) : 0;
	$cle = isset( $_GET['cle'] ) && is_string( $_GET['cle'] ) ? sanitize_text_field( wp_unslash( $_GET['cle'] ) ) : '';
	// phpcs:enable
	$rang = $id && hash_equals( wp_hash( 'lnb_inscrit|' . $id ), $cle ) ? lnb_core_rang( $stage['id'], $id ) : 0;
	if ( ! $rang ) {
		return '';
	}
	$place  = $rang <= $stage['places'];
	$phrase = $place
		? __( 'Vous avez une place.', 'lnb-core' )
		/* translators: %d: rang. */
		: sprintf( __( 'Le stage est complet : vous êtes numéro %d sur la liste d’attente. Si une place se libère, la ligue vous prévient.', 'lnb-core' ), $rang - $stage['places'] );
	$mail = '1' === get_post_meta( $id, 'lnb_mail', true );
	if ( $mail ) {
		$phrase .= ' ' . __( 'Un mail vient de vous être envoyé.', 'lnb-core' );
	}
	/* translators: %s: prénom et nom. */
	return '<div class="lnb-message lnb-message-' . ( $place ? 'bien' : 'attente' ) . '" role="status"><p><strong>' . esc_html( sprintf( __( 'C’est noté, %s.', 'lnb-core' ), get_post_field( 'post_title', $id, 'raw' ) ) ) . '</strong> ' . esc_html( $phrase ) . '</p><p>' . lnb_core_phrase_annuler( $mail ) . '</p></div>'
		. '<div class="wp-block-buttons">' . lnb_core_bouton( $stage['url'] . '#inscription', __( 'Inscrire une autre personne', 'lnb-core' ), false ) . '</div>';
}

/**
 * Section « S'inscrire » de la page d'un stage : l'annulation demandée, la réponse, ou le formulaire. Fermé : rien.
 *
 * @param array<string, mixed> $stage Stage.
 */
function lnb_core_section_inscription( array $stage ): string {
	$annulation = lnb_core_section_annulation( $stage );
	if ( '' !== $annulation ) {
		return $annulation;
	}
	$erreurs = lnb_core_erreurs_inscription();
	$ouvert  = lnb_core_stage_ouvert( $stage );
	$titre   = $stage['restantes'] ? __( 'S’inscrire', 'lnb-core' ) : __( 'S’inscrire sur la liste d’attente', 'lnb-core' );
	$reponse = lnb_core_reponse_inscription( $stage );
	if ( '' !== $reponse ) {
		return '<section id="inscription"><h2>' . esc_html__( 'Votre inscription', 'lnb-core' ) . '</h2>' . $reponse . '</section>';
	}
	if ( ! $ouvert ) {
		return isset( $erreurs['tout'] ) ? '<section id="inscription"><p class="lnb-message lnb-message-erreur" role="alert">' . esc_html( $erreurs['tout'] ) . '</p></section>' : '';
	}
	$recu    = $erreurs ? lnb_core_champs_recus() : array_fill_keys( array( 'nom', 'email', 'club' ), '' );
	$attribs = static fn( string $champ ): string => isset( $erreurs[ $champ ] ) ? ' aria-invalid="true" aria-describedby="lnb-erreur-' . $champ . '"' : '';
	$erreur  = static fn( string $champ ): string => isset( $erreurs[ $champ ] ) ? '<p class="lnb-erreur" id="lnb-erreur-' . $champ . '">' . esc_html( $erreurs[ $champ ] ) . '</p>' : '';
	$options = '<option value="">' . esc_html__( 'Choisir un club', 'lnb-core' ) . '</option>';
	foreach ( lnb_core_clubs_inscription() as $valeur => $nom ) {
		$options .= '<option value="' . esc_attr( (string) $valeur ) . '"' . selected( (string) $valeur, $recu['club'], false ) . '>' . esc_html( $nom ) . '</option>';
	}
	$donnees = function_exists( 'lnb_url' ) ? lnb_url( 'mentions' ) : home_url( '/mentions-legales/' );
	return '<section id="inscription"><h2>' . esc_html( $titre ) . '</h2>'
		. ( $stage['restantes'] ? '' : '<p>' . esc_html__( 'Le stage est complet. Si une place se libère, elle va à la première personne en attente.', 'lnb-core' ) . '</p>' )
		. ( $erreurs ? '<p class="lnb-message lnb-message-erreur" role="alert">' . esc_html( $erreurs['tout'] ?? __( 'Vérifiez les champs signalés en rouge.', 'lnb-core' ) ) . '</p>' : '' )
		. '<form class="lnb-formulaire" method="post" action="' . esc_url( $stage['url'] . '#inscription' ) . '">'
		. '<div><label for="lnb-nom">' . esc_html__( 'Prénom et nom', 'lnb-core' ) . '</label><input type="text" id="lnb-nom" name="lnb_nom" autocomplete="name" maxlength="80" required value="' . esc_attr( $recu['nom'] ) . '"' . $attribs( 'nom' ) . '>' . $erreur( 'nom' ) . '</div>'
		. '<div><label for="lnb-email">' . esc_html__( 'E-mail', 'lnb-core' ) . '</label><input type="email" id="lnb-email" name="lnb_email" autocomplete="email" maxlength="100" required value="' . esc_attr( $recu['email'] ) . '"' . $attribs( 'email' ) . '>' . $erreur( 'email' ) . '</div>'
		. '<div><label for="lnb-club">' . esc_html__( 'Club', 'lnb-core' ) . '</label><select id="lnb-club" name="lnb_club" data-lnb-liste aria-required="true"' . $attribs( 'club' ) . '>' . $options . '</select>' . $erreur( 'club' ) . '</div>'
		. '<div class="lnb-piege" aria-hidden="true"><label for="lnb-suite">' . esc_html__( 'Laisser vide', 'lnb-core' ) . '</label><input type="text" id="lnb-suite" name="lnb_suite" tabindex="-1" autocomplete="off"></div>'
		. '<input type="hidden" name="lnb_jeton" value="' . esc_attr( lnb_core_jeton_inscription( $stage['id'], time() ) ) . '">'
		. '<p><strong>' . esc_html__( 'Le nom et le club seront affichés sur cette page.', 'lnb-core' ) . '</strong> '
		/* translators: %d: nombre de mois. */
		. esc_html( sprintf( __( 'L’e-mail reste privé. Tout est effacé %d mois après le stage. Pour un mineur, un parent fait l’inscription.', 'lnb-core' ), (int) round( LNB_CORE_INSCRIPTIONS_JOURS / 30 ) ) )
		. ' <a href="' . esc_url( $donnees . '#donnees' ) . '">' . esc_html__( 'Vos données', 'lnb-core' ) . '</a></p>'
		. '<button type="submit" class="wp-element-button" name="lnb_inscription" value="1">' . esc_html( $stage['restantes'] ? __( 'Envoyer l’inscription', 'lnb-core' ) : __( 'Rejoindre la liste d’attente', 'lnb-core' ) ) . '</button></form>'
		. '<p class="lnb-annuler">' . lnb_core_phrase_annuler() . '</p></section>';
}

/**
 * Inscrits et liste d'attente, dans l'ordre : nom et club, jamais l'e-mail.
 *
 * @param array<int, array<string, mixed>> $inscrits Inscriptions.
 * @param int                              $places   Nombre de places.
 */
function lnb_core_liste_inscrits( array $inscrits, int $places ): string {
	$html = '';
	foreach ( array( array( __( 'Inscrits', 'lnb-core' ), array_slice( $inscrits, 0, $places ) ), array( __( 'Liste d’attente', 'lnb-core' ), array_slice( $inscrits, $places ) ) ) as [ $titre, $liste ] ) {
		if ( ! $liste ) {
			continue;
		}
		$html .= '<section class="lnb-inscrits"><h2>' . esc_html( $titre ) . '</h2><ol>';
		foreach ( $liste as $i ) {
			$html .= '<li>' . ( $i['masque'] ? '<span>' . esc_html__( 'Nom masqué', 'lnb-core' ) . '</span>' : '<strong>' . esc_html( $i['nom'] ) . '</strong><span>' . esc_html( $i['club'] ) . '</span>' ) . '</li>';
		}
		$html .= '</ol></section>';
	}
	return $html;
}

/* Conservation et droits des personnes ----------------------------------------------------------------------------- */

/**
 * Chaque jour, efface les inscriptions des stages terminés depuis plus de LNB_CORE_INSCRIPTIONS_JOURS jours.
 */
function lnb_core_effacer_inscriptions(): void {
	$limite = (string) wp_date( 'Y-m-d', time() - LNB_CORE_INSCRIPTIONS_JOURS * DAY_IN_SECONDS );
	$fiches = get_posts(
		array(
			'post_type'   => 'lnb_inscription',
			'post_status' => 'any',
			'numberposts' => -1,
		)
	);
	foreach ( $fiches as $fiche ) {
		$stage = get_post( $fiche->post_parent );
		$debut = $stage ? (string) get_post_meta( $stage->ID, 'lnb_debut', true ) : '';
		$fin   = $stage ? max( $debut, (string) get_post_meta( $stage->ID, 'lnb_fin', true ) ) : '';
		// Sans date de stage, c'est la date de l'inscription qui compte.
		if ( ! $stage || ( '' === $fin ? substr( $fiche->post_date, 0, 10 ) : $fin ) < $limite ) {
			wp_delete_post( $fiche->ID, true );
		}
	}
}
add_action( 'lnb_core_inscriptions', 'lnb_core_effacer_inscriptions' );

/**
 * Planifie cet effacement.
 */
function lnb_core_inscriptions_planifier(): void {
	if ( ! wp_next_scheduled( 'lnb_core_inscriptions' ) ) {
		wp_schedule_event( time(), 'daily', 'lnb_core_inscriptions' );
	}
}
add_action( 'init', 'lnb_core_inscriptions_planifier' );

/**
 * Un stage supprimé emporte ses inscriptions.
 *
 * @param int     $id   Contenu.
 * @param WP_Post $post Contenu.
 */
function lnb_core_supprimer_inscriptions( int $id, WP_Post $post ): void {
	if ( 'lnb_stage' === $post->post_type ) {
		foreach ( lnb_core_inscrits( $id ) as $inscrit ) {
			wp_delete_post( $inscrit['id'], true );
		}
	}
}
add_action( 'before_delete_post', 'lnb_core_supprimer_inscriptions', 10, 2 );

/**
 * Inscriptions d'une adresse e-mail.
 *
 * @param string $email Adresse.
 * @return WP_Post[]
 */
function lnb_core_inscriptions_de( string $email ): array {
	return get_posts(
		array(
			'post_type'   => 'lnb_inscription',
			'post_status' => 'private',
			'numberposts' => -1,
			'meta_key'    => 'lnb_email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- quelques dizaines de fiches.
			'meta_value'  => $email, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- idem.
		)
	);
}

/**
 * Outils > Exporter ou Effacer les données personnelles : les inscriptions en font partie.
 */
add_filter(
	'wp_privacy_personal_data_exporters',
	static fn( array $liste ): array => $liste + array(
		'lnb-inscriptions' => array(
			'exporter_friendly_name' => __( 'Inscriptions aux stages', 'lnb-core' ),
			'callback'               => static fn( string $email ): array => array(
				'data' => array_map(
					static fn( WP_Post $p ): array => array(
						'group_id'    => 'lnb-inscriptions',
						'group_label' => __( 'Inscriptions aux stages', 'lnb-core' ),
						'item_id'     => 'inscription-' . $p->ID,
						'data'        => array(
							array( 'name' => __( 'Stage', 'lnb-core' ), 'value' => get_the_title( $p->post_parent ) ),
							array( 'name' => __( 'Nom', 'lnb-core' ), 'value' => $p->post_title ),
							array( 'name' => __( 'Club', 'lnb-core' ), 'value' => lnb_core_nom_club_inscrit( (string) get_post_meta( $p->ID, 'lnb_club', true ) ) ),
							array( 'name' => __( 'E-mail', 'lnb-core' ), 'value' => $email ),
							array( 'name' => __( 'Date', 'lnb-core' ), 'value' => $p->post_date ),
							array( 'name' => __( 'Règlement', 'lnb-core' ), 'value' => (string) get_post_meta( $p->ID, 'lnb_reglement', true ) ),
						),
					),
					lnb_core_inscriptions_de( $email )
				),
				'done' => true,
			),
		),
	)
);
add_filter(
	'wp_privacy_personal_data_erasers',
	static fn( array $liste ): array => $liste + array(
		'lnb-inscriptions' => array(
			'eraser_friendly_name' => __( 'Inscriptions aux stages', 'lnb-core' ),
			'callback'             => static function ( string $email ): array {
				$fiches = lnb_core_inscriptions_de( $email );
				foreach ( $fiches as $fiche ) {
					wp_delete_post( $fiche->ID, true );
				}
				array_map( 'lnb_core_suivre_stage', array_unique( wp_list_pluck( $fiches, 'post_parent' ) ) );
				return array(
					'items_removed'  => (bool) $fiches,
					'items_retained' => false,
					'messages'       => array(),
					'done'           => true,
				);
			},
		),
	)
);
