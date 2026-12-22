<?php
/**
 * Mise en place du site : pose sur le vrai site les pages, les articles et les clubs que l'aperçu montre
 * (donnees/reprise.json, écrit par tools/export/reprise.mjs).
 *
 * Outils > Mise en place du site, pour un administrateur : la liste de ce qui va changer, un bouton pour le faire, un
 * autre pour revenir en arrière. En ligne de commande : wp lnb reprise [--essai|--annuler].
 *
 * Rien n'est supprimé. L'état d'origine de chaque page et de chaque article est gardé (méta lnb_origine) ; les pages
 * en double passent en brouillon. La page Snooker garde son contenu, un article modifié depuis le relevé aussi.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ce qu'il faut poser.
 *
 * @return array<string, mixed>
 */
function lnb_core_reprise_donnees(): array {
	static $donnees = null;
	$donnees ??= (array) wp_json_file_decode( LNB_CORE_DIR . 'donnees/reprise.json', array( 'associative' => true ) );
	return $donnees;
}

/**
 * Ce que la mise en place a changé : date, contenus créés, réglages et catégories d'avant.
 *
 * @return array{date: int, crees: int[], reglages: array<string, mixed>, categories: array<int, string>}
 */
function lnb_core_reprise_etat(): array {
	return (array) get_option( 'lnb_reprise', array() ) + array(
		'date'       => 0,
		'crees'      => array(),
		'reglages'   => array(),
		'categories' => array(),
	);
}

/**
 * Réglages posés.
 *
 * @return array<string, mixed>
 */
function lnb_core_reprise_reglages(): array {
	$reglages = array(
		'show_on_front'  => 'page',
		'page_on_front'  => 7,
		'page_for_posts' => 71,
		'posts_per_page' => 12,
	);
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		$reglages['permalink_structure'] = '/%year%/%monthnum%/%day%/%postname%/';
	}
	if ( ! get_option( 'lnb_infos' ) ) {
		$reglages['lnb_infos'] = array( 'facebook' => 'https://www.facebook.com/normandiebillard/' );
	}
	return $reglages;
}

/**
 * Ce qui empêche la mise en place.
 *
 * @return string[]
 */
function lnb_core_reprise_blocages(): array {
	$blocages = array();
	if ( ! WP_Block_Patterns_Registry::get_instance()->is_registered( 'lnb/accueil-contenu' ) ) {
		$blocages[] = __( 'Le thème LNB n’est pas activé.', 'lnb-core' );
	}
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		$blocages[] = __( 'L’extension Contact Form 7 n’est pas activée.', 'lnb-core' );
	}
	foreach ( lnb_core_reprise_donnees()['pages'] ?? array() as $page ) {
		if ( $page['id'] && 'page' !== get_post_type( $page['id'] ) ) {
			/* translators: 1: titre, 2: numéro. */
			$blocages[] = sprintf( __( 'La page « %1$s » (numéro %2$d) n’existe pas : ce n’est pas le site de la ligue.', 'lnb-core' ), $page['titre'], $page['id'] );
		}
	}
	return $blocages;
}

/**
 * Page du site qui correspond, ou 0 si elle est à créer.
 *
 * @param array<string, mixed> $page Page de reprise.json.
 */
function lnb_core_reprise_page( array $page ): int {
	$trouvee = $page['id'] ? null : get_page_by_path( $page['slug'] );
	return $page['id'] ? $page['id'] : ( $trouvee ? $trouvee->ID : 0 );
}

/**
 * Une page ou un article a-t-il changé depuis le relevé ? Le texte d'un article n'est alors pas remplacé.
 *
 * @param WP_Post $article Page ou article.
 */
function lnb_core_reprise_change( WP_Post $article ): bool {
	return ! get_post_meta( $article->ID, 'lnb_origine', true ) && $article->post_modified_gmt > str_replace( 'T', ' ', lnb_core_reprise_donnees()['releve'] );
}

/**
 * Ce qui va se passer, contenu par contenu : nom, action.
 *
 * @return array<string, array<int, array{0: string, 1: string}>> Groupe => lignes.
 */
function lnb_core_reprise_plan(): array {
	$donnees = lnb_core_reprise_donnees();
	$fait    = static fn( int $id ): bool => (bool) get_post_meta( $id, 'lnb_origine', true );
	$crees   = lnb_core_reprise_etat()['crees'];
	$plan    = array();
	$pages   = __( 'Pages', 'lnb-core' );
	$retrait = __( 'Pages en double', 'lnb-core' );
	$texte   = __( 'Articles', 'lnb-core' );
	$clubs   = __( 'Clubs', 'lnb-core' );
	foreach ( $donnees['pages'] as $page ) {
		$id = lnb_core_reprise_page( $page );
		if ( $id && ( $fait( $id ) || in_array( $id, $crees, true ) ) ) {
			$action = __( 'déjà en place', 'lnb-core' );
		} elseif ( ! $id ) {
			$action = __( 'à créer', 'lnb-core' );
		} else {
			$action = '' === $page['composition'] ? __( 'nouvelle adresse, contenu gardé', 'lnb-core' ) : __( 'nouveau contenu et nouvelle adresse', 'lnb-core' );
			if ( '' !== $page['composition'] && lnb_core_reprise_change( get_post( $id ) ) ) {
				$action .= ' ' . __( '(modifiée depuis le relevé : y reporter les changements)', 'lnb-core' );
			}
		}
		$plan[ $pages ][] = array( $page['titre'], $action );
	}
	foreach ( $donnees['retirer'] as $id ) {
		if ( 'page' === get_post_type( $id ) ) {
			$plan[ $retrait ][] = array( get_the_title( $id ) . ' (' . $id . ')', $fait( $id ) ? __( 'déjà en brouillon', 'lnb-core' ) : __( 'à passer en brouillon, son adresse mène à la nouvelle page', 'lnb-core' ) );
		}
	}
	foreach ( $donnees['articles'] as $recu ) {
		$article = get_post( $recu['id'] );
		if ( ! $article || 'post' !== $article->post_type ) {
			continue;
		}
		if ( $fait( $article->ID ) ) {
			$action = __( 'déjà en place', 'lnb-core' );
		} else {
			$action = lnb_core_reprise_change( $article ) ? __( 'modifié depuis le relevé : laissé tel quel, à revoir à la main', 'lnb-core' ) : __( 'même texte, mis en forme pour le nouveau site', 'lnb-core' );
		}
		$plan[ $texte ][] = array( get_the_title( $article ), $action );
	}
	foreach ( $donnees['clubs'] as $club ) {
		$plan[ $clubs ][] = array( $club['titre'], lnb_core_reprise_club( $club['slug'] ) ? __( 'déjà en place', 'lnb-core' ) : __( 'fiche à créer', 'lnb-core' ) );
	}
	return $plan;
}

/**
 * Fiche d'un club déjà présente, ou 0.
 *
 * @param string $slug Identifiant dans l'adresse.
 */
function lnb_core_reprise_club( string $slug ): int {
	$club = get_page_by_path( $slug, OBJECT, 'lnb_club' );
	return $club && 'trash' !== $club->post_status ? $club->ID : 0;
}

/**
 * Garde l'état d'origine d'un contenu, une seule fois.
 *
 * @param int $id Contenu.
 */
function lnb_core_reprise_retenir( int $id ): void {
	if ( get_post_meta( $id, 'lnb_origine', true ) ) {
		return;
	}
	$champs  = array( 'post_title', 'post_content', 'post_excerpt', 'post_name', 'post_parent', 'post_status', 'post_modified', 'post_modified_gmt' );
	$origine = array(
		'champs'     => array_intersect_key( get_post( $id, ARRAY_A ), array_flip( $champs ) ),
		'metas'      => array(),
		'categories' => 'post' === get_post_type( $id ) ? wp_get_post_categories( $id ) : array(),
	);
	foreach ( array( '_elementor_edit_mode', '_wp_page_template', '_thumbnail_id' ) as $cle ) {
		$origine['metas'][ $cle ] = (string) get_post_meta( $id, $cle, true );
	}
	update_post_meta( $id, 'lnb_origine', wp_slash( $origine ) );
}

/**
 * Enregistre un contenu ; s'arrête à la première erreur, pour ne pas laisser croire que tout est en place.
 *
 * @param array<string, mixed> $champs Champs ; sans ID, le contenu est créé.
 * @throws RuntimeException Si WordPress refuse.
 */
function lnb_core_reprise_ecrire( array $champs ): int {
	$id = isset( $champs['ID'] ) ? wp_update_post( wp_slash( $champs ), true ) : wp_insert_post( wp_slash( $champs ), true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( ( $champs['post_title'] ?? '#' . $champs['ID'] ) . ' : ' . $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- échappé à l'affichage.
	}
	return $id;
}

/**
 * Numéros des termes, créés au besoin. Une catégorie qui change de nom (« Administratif ») garde son adresse.
 *
 * @param array<int, array{0: string, 1: string, 2: string}> $termes Taxonomie, identifiant, nom.
 * @param array<string, mixed>                               $etat   État de la mise en place.
 * @return array<string, int[]>
 */
function lnb_core_reprise_termes( array $termes, array &$etat ): array {
	$numeros = array();
	foreach ( $termes as [ $taxonomie, $slug, $nom ] ) {
		$terme = get_term_by( 'slug', $slug, $taxonomie );
		if ( ! $terme ) {
			$cree  = wp_insert_term( $nom, $taxonomie, array( 'slug' => $slug ) );
			$terme = is_wp_error( $cree ) ? null : get_term( $cree['term_id'], $taxonomie );
		} elseif ( 'category' === $taxonomie && $terme->name !== $nom ) {
			$etat['categories'] += array( $terme->term_id => $terme->name );
			wp_update_term( $terme->term_id, $taxonomie, array( 'name' => $nom ) );
		}
		if ( $terme ) {
			$numeros[ $taxonomie ][] = $terme->term_id;
		}
	}
	return $numeros;
}

/**
 * Formulaire de contact du site ; rend son numéro.
 *
 * @param int $numero Numéro voulu (aperçu seulement).
 */
function lnb_core_reprise_formulaire( int $numero = 0 ): int {
	$id         = lnb_core_reprise_ecrire(
		array(
			'import_id'   => $numero,
			'post_type'   => 'wpcf7_contact_form',
			'post_status' => 'publish',
			'post_title'  => 'Contact',
		)
	);
	$proprietes = WPCF7_ContactForm::get_template()->get_properties();
	$proprietes['form']                       = trim( (string) file_get_contents( LNB_CORE_DIR . 'donnees/formulaire.txt' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier de l'extension.
	$proprietes['mail']['subject']            = '[_site_title] : [objet]';
	$proprietes['mail']['body']               = "De : [nom] <[email]>\nObjet : [objet]\n\n[message]";
	$proprietes['mail']['additional_headers'] = 'Reply-To: [email]';
	$proprietes['mail_2']['active']           = false;
	$formulaire                               = wpcf7_contact_form( $id );
	$formulaire->set_properties( $proprietes );
	$formulaire->save();
	return $id;
}

/**
 * Met tout en place. Relancée, elle termine ce qui manque sans refaire le reste.
 *
 * @throws RuntimeException Si WordPress refuse un contenu.
 */
function lnb_core_reprise_lancer(): void {
	$donnees = lnb_core_reprise_donnees();
	$etat    = lnb_core_reprise_etat();
	$noter   = static function () use ( &$etat ): void {
		$etat['date'] = time();
		update_option( 'lnb_reprise', $etat, false );
	};
	$noter();
	kses_remove_filters();

	// Les adresses d'abord : le contenu des pages contient des liens vers les autres.
	$a_remplir = array();
	foreach ( $donnees['pages'] as $page ) {
		$id = lnb_core_reprise_page( $page );
		if ( $id && ( get_post_meta( $id, 'lnb_origine', true ) || in_array( $id, $etat['crees'], true ) ) ) {
			continue;
		}
		$champs = array(
			'post_title'   => $page['titre'],
			'post_name'    => $page['slug'],
			'post_parent'  => $page['parent'],
			'post_excerpt' => $page['extrait'],
			'post_status'  => 'publish',
			'post_type'    => 'page',
		);
		if ( $id ) {
			lnb_core_reprise_retenir( $id );
			lnb_core_reprise_ecrire( array( 'ID' => $id ) + $champs );
		} else {
			$id              = lnb_core_reprise_ecrire( $champs + array( 'comment_status' => 'closed' ) );
			$etat['crees'][] = $id;
			$noter();
		}
		if ( '' !== $page['composition'] ) {
			$a_remplir[ $id ] = $page['composition'];
		}
	}
	foreach ( $donnees['retirer'] as $id ) {
		if ( 'page' === get_post_type( $id ) && ! get_post_meta( $id, 'lnb_origine', true ) ) {
			lnb_core_reprise_retenir( $id );
			lnb_core_reprise_ecrire( array( 'ID' => $id, 'post_status' => 'draft' ) );
		}
	}

	$formulaire = (int) ( $etat['formulaire'] ?? 0 );
	if ( ! $formulaire || 'publish' !== get_post_status( $formulaire ) ) {
		$formulaire         = lnb_core_reprise_formulaire();
		$etat['formulaire'] = $formulaire;
		$etat['crees'][]    = $formulaire;
		$noter();
	}
	foreach ( $a_remplir as $id => $composition ) {
		$contenu = (string) ( WP_Block_Patterns_Registry::get_instance()->get_registered( $composition )['content'] ?? '' );
		lnb_core_reprise_ecrire( array( 'ID' => $id, 'post_content' => str_replace( 'contact-form-7 id="90010"', 'contact-form-7 id="' . $formulaire . '"', $contenu ) ) );
		delete_post_meta( $id, '_elementor_edit_mode' );
		delete_post_meta( $id, '_wp_page_template' );
	}

	foreach ( $donnees['articles'] as $recu ) {
		$article = get_post( $recu['id'] );
		if ( ! $article || 'post' !== $article->post_type || get_post_meta( $article->ID, 'lnb_origine', true ) || lnb_core_reprise_change( $article ) ) {
			continue;
		}
		lnb_core_reprise_retenir( $article->ID );
		lnb_core_reprise_ecrire( array( 'ID' => $article->ID, 'post_content' => $recu['contenu'] ) );
		wp_set_post_categories( $article->ID, lnb_core_reprise_termes( $recu['termes'], $etat )['category'] ?? array() );
		delete_post_meta( $article->ID, '_elementor_edit_mode' );
		delete_post_meta( $article->ID, '_wp_page_template' );
		if ( in_array( $article->ID, $donnees['sans_photo'], true ) ) {
			delete_post_thumbnail( $article->ID );
		}
	}

	foreach ( $donnees['clubs'] as $club ) {
		if ( lnb_core_reprise_club( $club['slug'] ) ) {
			continue;
		}
		$id              = lnb_core_reprise_ecrire( array( 'post_type' => 'lnb_club', 'post_status' => 'publish', 'post_title' => $club['titre'], 'post_name' => $club['slug'], 'meta_input' => $club['metas'] ) );
		$etat['crees'][] = $id;
		$noter();
		foreach ( lnb_core_reprise_termes( $club['termes'], $etat ) as $taxonomie => $numeros ) {
			wp_set_object_terms( $id, $numeros, $taxonomie );
		}
	}

	foreach ( lnb_core_reprise_reglages() as $cle => $valeur ) {
		$etat['reglages'] += array( $cle => get_option( $cle ) );
		update_option( $cle, $valeur );
	}
	$noter();
	lnb_core_reprise_adresses();
}

/**
 * Remet tout comme avant : contenus d'origine, pages et fiches créées à la corbeille, réglages.
 *
 * @throws RuntimeException Si WordPress refuse un contenu.
 */
function lnb_core_reprise_annuler(): void {
	$etat = lnb_core_reprise_etat();
	kses_remove_filters();
	$ids = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'lnb_origine' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- une seule fois.
	foreach ( $ids as $id ) {
		$origine = get_post_meta( $id, 'lnb_origine', true );
		// La date de modification revient aussi : relancée plus tard, la mise en place reconnaît l'article d'origine.
		$dates = static fn( array $donnees ): array => array_merge( $donnees, wp_slash( array_intersect_key( $origine['champs'], array_flip( array( 'post_modified', 'post_modified_gmt' ) ) ) ) );
		add_filter( 'wp_insert_post_data', $dates );
		lnb_core_reprise_ecrire( array( 'ID' => $id ) + $origine['champs'] );
		remove_filter( 'wp_insert_post_data', $dates );
		foreach ( $origine['metas'] as $cle => $valeur ) {
			if ( '' === $valeur ) {
				delete_post_meta( $id, $cle );
			} else {
				update_post_meta( $id, $cle, wp_slash( $valeur ) );
			}
		}
		if ( $origine['categories'] ) {
			wp_set_post_categories( $id, $origine['categories'] );
		}
		delete_post_meta( $id, 'lnb_origine' );
	}
	foreach ( $etat['crees'] as $id ) {
		wp_trash_post( $id );
	}
	foreach ( $etat['categories'] as $id => $nom ) {
		wp_update_term( $id, 'category', array( 'name' => $nom ) );
	}
	foreach ( $etat['reglages'] as $cle => $valeur ) {
		if ( false === $valeur ) {
			delete_option( $cle );
		} else {
			update_option( $cle, $valeur );
		}
	}
	delete_option( 'lnb_reprise' );
	lnb_core_reprise_adresses();
}

/**
 * Les nouvelles adresses sont prises en compte tout de suite.
 */
function lnb_core_reprise_adresses(): void {
	global $wp_rewrite;
	$wp_rewrite->init();
	flush_rewrite_rules();
}

/* Écran ------------------------------------------------------------------------------------------------------- */

/**
 * Outils > Mise en place du site.
 */
function lnb_core_reprise_menu(): void {
	add_management_page( __( 'Mise en place du site', 'lnb-core' ), __( 'Mise en place du site', 'lnb-core' ), 'manage_options', 'lnb-reprise', 'lnb_core_reprise_ecran' );
}
add_action( 'admin_menu', 'lnb_core_reprise_menu' );

/**
 * L'écran : état, bouton, et le détail de ce qui change.
 */
function lnb_core_reprise_ecran(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$etat     = lnb_core_reprise_etat();
	$blocages = lnb_core_reprise_blocages();
	$erreur   = get_transient( 'lnb_reprise_erreur' );
	delete_transient( 'lnb_reprise_erreur' );
	echo '<div class="wrap"><h1>' . esc_html__( 'Mise en place du site', 'lnb-core' ) . '</h1>';
	if ( $erreur ) {
		/* translators: %s: erreur. */
		wp_admin_notice( esc_html( sprintf( __( 'Arrêt en cours de route : %s. Relancez pour terminer, ou annulez.', 'lnb-core' ), $erreur ) ), array( 'type' => 'error' ) );
	} elseif ( $etat['date'] ) {
		/* translators: %s: date et heure. */
		wp_admin_notice( esc_html( sprintf( __( 'Le site a été mis en place le %s.', 'lnb-core' ), wp_date( 'j F Y à G\hi', $etat['date'] ) ) ), array( 'type' => 'success' ) );
	}
	foreach ( $blocages as $blocage ) {
		wp_admin_notice( esc_html( $blocage ), array( 'type' => 'error' ) );
	}
	echo '<p>' . esc_html__( 'Pose les pages, les articles et les clubs vus dans l’aperçu. Rien n’est supprimé : l’état d’origine est gardé et peut être remis.', 'lnb-core' ) . '</p>';
	if ( ! $blocages ) {
		$bouton = static function ( string $geste, string $case, string $libelle, string $classe ): void {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="lnb_reprise"><input type="hidden" name="geste" value="' . esc_attr( $geste ) . '">';
			wp_nonce_field( 'lnb_reprise', 'lnb_core_jeton' );
			echo '<p><label><input type="checkbox" name="accord" value="1" required> ' . esc_html( $case ) . '</label></p>';
			submit_button( $libelle, $classe, 'submit', false );
			echo '</form>';
		};
		$bouton( 'poser', __( 'J’ai une sauvegarde des fichiers et de la base de données.', 'lnb-core' ), $etat['date'] ? __( 'Terminer ce qui manque', 'lnb-core' ) : __( 'Mettre en place', 'lnb-core' ), $etat['date'] ? 'secondary' : 'primary' );
		if ( $etat['date'] ) {
			echo '<h2>' . esc_html__( 'Revenir en arrière', 'lnb-core' ) . '</h2>';
			$bouton( 'annuler', __( 'Les changements faits depuis sur ces pages et ces articles seront remplacés ; WordPress les garde dans leurs révisions.', 'lnb-core' ), __( 'Remettre le site comme avant', 'lnb-core' ), 'delete' );
		}
		echo '<h2>' . esc_html__( 'Le détail', 'lnb-core' ) . '</h2>';
		foreach ( lnb_core_reprise_plan() as $groupe => $lignes ) {
			echo '<details><summary><strong>' . esc_html( $groupe ) . '</strong> (' . count( $lignes ) . ')</summary><table class="widefat striped"><tbody>';
			foreach ( $lignes as [ $nom, $action ] ) {
				echo '<tr><td>' . esc_html( $nom ) . '</td><td>' . esc_html( $action ) . '</td></tr>';
			}
			echo '</tbody></table></details>';
		}
	}
	echo '</div>';
}

/**
 * Les deux boutons de l'écran.
 */
function lnb_core_reprise_agir(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Cette action est réservée aux administrateurs.', 'lnb-core' ), 403 );
	}
	check_admin_referer( 'lnb_reprise', 'lnb_core_jeton' );
	$geste = isset( $_POST['geste'] ) ? sanitize_key( $_POST['geste'] ) : '';
	if ( ! empty( $_POST['accord'] ) && ! lnb_core_reprise_blocages() ) {
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 );
		}
		try {
			if ( 'annuler' === $geste ) {
				lnb_core_reprise_annuler();
			} elseif ( 'poser' === $geste ) {
				lnb_core_reprise_lancer();
			}
		} catch ( RuntimeException $erreur ) {
			set_transient( 'lnb_reprise_erreur', $erreur->getMessage(), 5 * MINUTE_IN_SECONDS );
		}
	}
	wp_safe_redirect( admin_url( 'tools.php?page=lnb-reprise' ) );
	exit;
}
add_action( 'admin_post_lnb_reprise', 'lnb_core_reprise_agir' );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'lnb reprise',
		static function ( array $args, array $options ): void {
			foreach ( lnb_core_reprise_blocages() as $blocage ) {
				WP_CLI::error( $blocage );
			}
			if ( isset( $options['essai'] ) ) {
				foreach ( lnb_core_reprise_plan() as $groupe => $lignes ) {
					foreach ( $lignes as [ $nom, $action ] ) {
						WP_CLI::log( "$groupe | $nom | $action" );
					}
				}
				return;
			}
			try {
				isset( $options['annuler'] ) ? lnb_core_reprise_annuler() : lnb_core_reprise_lancer();
			} catch ( RuntimeException $erreur ) {
				WP_CLI::error( $erreur->getMessage() );
			}
			WP_CLI::success( isset( $options['annuler'] ) ? 'Site remis comme avant.' : 'Site mis en place.' );
		},
		array( 'shortdesc' => 'Met en place le site de la ligue (--essai : la liste des changements ; --annuler : retour en arrière).' )
	);
}
