<?php
/**
 * Espace ligue : une seule connexion, puis « où voulez-vous aller ? » (planche S09).
 *
 * L'adresse /espace-ligue/ demande la connexion à WordPress, puis propose l'outil de la commission sportive et
 * l'administration du site. Chacun ne voit que ce à quoi il a droit ; avec un seul choix, on y arrive directement.
 *
 * Elle ne sert que si la connexion unique est réglée (includes/connexion.php). Sinon, « Espace ligue » mène
 * toujours à l'outil, qui a sa propre connexion.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * La page d'accueil de l'espace ligue est-elle en service ? L'aperçu la montre aussi.
 */
function lnb_core_espace_actif(): bool {
	return '' !== lnb_core_info( 'adresse_commission' ) && ( lnb_core_connexion_reglee() || lnb_core_exemples() );
}

/**
 * Adresse à donner au lien « Espace ligue » ; vide si l'outil n'est pas encore en ligne.
 */
function lnb_core_adresse_espace(): string {
	return lnb_core_espace_actif() ? home_url( '/espace-ligue/' ) : lnb_core_info( 'adresse_commission' );
}

/**
 * Reconnaît l'adresse, sans page à créer dans WordPress.
 *
 * @param WP $wp Demande en cours.
 */
function lnb_core_espace_demande( WP $wp ): void {
	if ( 'espace-ligue' !== trim( (string) $wp->request, '/' ) || ! lnb_core_espace_actif() ) {
		return;
	}
	nocache_headers();
	// « Se déconnecter » dans l'outil ferme aussi le site. Venu d'ailleurs, WordPress demande confirmation.
	if ( isset( $_GET['sortie'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- origine vérifiée ci-dessous.
		$outil = wp_parse_url( lnb_core_info( 'adresse_commission' ), PHP_URL_HOST );
		$venu  = wp_parse_url( (string) wp_get_raw_referer(), PHP_URL_HOST );
		if ( is_user_logged_in() && ( ! $outil || $outil !== $venu ) ) {
			wp_safe_redirect( site_url( 'wp-login.php?action=logout' ) );
			exit;
		}
		wp_logout();
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( home_url( '/espace-ligue/' ) ) );
		exit;
	}
	$choix = lnb_core_espace_choix();
	if ( 1 === count( $choix ) ) {
		wp_redirect( $choix[0]['url'] ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- adresse réglée par un administrateur.
		exit;
	}
	$wp->query_vars = array( 'lnb_espace' => '1' );
	add_filter( 'pre_handle_404', '__return_true' );
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'pre_get_document_title', static fn(): string => __( 'Espace ligue', 'lnb-core' ) . ' | ' . get_bloginfo( 'name' ) );
	add_filter( 'template_include', static fn( string $modele ): string => get_query_template( 'espace-ligue', array( 'espace-ligue' ) ) ?: $modele );
	add_action(
		'parse_query',
		static function ( WP_Query $requete ): void {
			if ( $requete->is_main_query() ) {
				$requete->is_home = false;
			}
		}
	);
}
add_action( 'parse_request', 'lnb_core_espace_demande' );

/**
 * Ce que la personne connectée peut ouvrir.
 *
 * @return array<int, array{url: string, icone: string, titre: string, texte: string}>
 */
function lnb_core_espace_choix(): array {
	$outil = trailingslashit( lnb_core_info( 'adresse_commission' ) );
	$choix = array(
		array(
			'url'   => lnb_core_connexion_reglee() ? $outil . 'api/session/wordpress' : $outil,
			'icone' => 'calendrier',
			'titre' => __( 'Commission sportive', 'lnb-core' ),
			'texte' => __( 'Calendrier, poules, convocations, feuilles de match', 'lnb-core' ),
		),
	);
	if ( current_user_can( 'edit_pages' ) ) {
		$choix[] = array(
			'url'   => admin_url(),
			'icone' => 'modifier',
			'titre' => __( 'Modifier le site', 'lnb-core' ),
			'texte' => __( 'Pages, clubs, infos de la ligue', 'lnb-core' ),
		);
	}
	return $choix;
}

/**
 * Bloc « Espace ligue » : en-tête, bonjour, et les choix.
 */
function lnb_core_bloc_espace(): string {
	$compte = wp_get_current_user();
	if ( ! $compte->exists() ) {
		return '';
	}
	$tuiles = '';
	foreach ( lnb_core_espace_choix() as $choix ) {
		$tuiles .= sprintf(
			'<li><a class="lnb-tuile" href="%1$s">%2$s<strong>%3$s</strong><span>%4$s</span><span class="lnb-tuile-ouvrir">%5$s%6$s</span></a></li>',
			esc_url( $choix['url'] ),
			lnb_core_icone( $choix['icone'], 40 ),
			esc_html( $choix['titre'] ),
			esc_html( $choix['texte'] ),
			esc_html__( 'Ouvrir', 'lnb-core' ),
			lnb_core_icone( 'fleche', 20 )
		);
	}
	$prenom = '' === $compte->first_name ? $compte->display_name : $compte->first_name;
	return '<div class="wp-block-lnb-espace"><section class="lnb-bandeau"><div class="lnb-colonne"><h1>' . esc_html__( 'Espace ligue', 'lnb-core' ) . '</h1><p class="lnb-chapeau">'
		/* translators: %s: prénom. */
		. esc_html( sprintf( __( 'Bonjour %s. Où voulez-vous aller ?', 'lnb-core' ), $prenom ) ) . '</p></div></section>'
		. '<div class="lnb-colonne"><ul class="lnb-tuiles">' . $tuiles . '</ul></div></div>';
}

/**
 * Après une connexion sans page demandée, on arrive à l'espace ligue plutôt qu'au tableau de bord.
 *
 * @param string           $adresse Adresse prévue.
 * @param string           $demande Adresse demandée.
 * @param WP_User|WP_Error $compte  Compte, ou erreur.
 */
function lnb_core_apres_connexion( $adresse, $demande, $compte ) {
	return $compte instanceof WP_User && lnb_core_espace_actif() && in_array( $demande, array( '', admin_url() ), true ) ? home_url( '/espace-ligue/' ) : $adresse;
}
add_filter( 'login_redirect', 'lnb_core_apres_connexion', 10, 3 );

/* Écran de connexion ------------------------------------------------------------------------------------------ */

/**
 * L'écran de connexion de WordPress aux couleurs de la ligue.
 */
function lnb_core_connexion_style(): void {
	wp_enqueue_style( 'lnb-connexion', LNB_CORE_URL . 'assets/connexion.css', array( 'login' ), LNB_CORE_VERSION );
	$logo = get_theme_file_uri( 'assets/images/logo-lnb.png' );
	$css  = ':root{--lnb-logo:url("' . esc_url( $logo ) . '")}';
	foreach ( array( 'Archivo:italic:archivo-latin-wdth-italic', 'Archivo:normal:archivo-latin-wdth-normal', 'Source Sans 3:normal:source-sans-3-latin-wght-normal' ) as $police ) {
		[ $nom, $style, $fichier ] = explode( ':', $police );
		$css .= sprintf( '@font-face{font-family:"%1$s";font-style:%2$s;font-weight:200 900;font-stretch:62%% 125%%;font-display:swap;src:url("%3$s") format("woff2")}', $nom, $style, esc_url( get_theme_file_uri( 'assets/fonts/' . $fichier . '.woff2' ) ) );
	}
	wp_add_inline_style( 'lnb-connexion', $css );
}
add_action( 'login_enqueue_scripts', 'lnb_core_connexion_style' );
add_filter( 'login_display_language_dropdown', '__return_false' );
add_filter( 'login_headerurl', static fn(): string => home_url( '/' ) );
add_filter( 'login_headertext', static fn(): string => __( 'Ligue de Normandie de Billard', 'lnb-core' ) );

/**
 * Sous le formulaire : à quoi sert ce compte.
 */
function lnb_core_connexion_phrase(): void {
	if ( lnb_core_espace_actif() ) {
		echo '<p class="lnb-connexion-phrase">' . esc_html__( 'Un seul compte pour la commission sportive et pour modifier le site.', 'lnb-core' ) . '</p>';
	}
}
add_action( 'login_form', 'lnb_core_connexion_phrase' );
