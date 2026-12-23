<?php
/**
 * Fonctions du thème LNB, thème enfant de Twenty Twenty-Five.
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/composition.php';

/* Feuilles de style et modules ------------------------------------------------------------------------------- */

/**
 * Feuille de style du site (un thème à blocs ne charge pas seul celle du thème enfant).
 */
function lnb_styles(): void {
	wp_enqueue_style( 'lnb-style', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'lnb_styles' );

/**
 * Modules du thème : nom => modules dont il a besoin.
 *
 * @return array<string, string[]>
 */
function lnb_modules(): array {
	return array(
		'liste'      => array(),
		'formulaire' => array( 'lnb-liste' ),
		'carrousel'  => array(),
		'feuille'    => array(),
		'joueurs'    => array(),
		'cookies'    => array(),
		'documents'  => array(),
		'cases'      => array(),
		'menu'       => array(),
		'clavier'    => array(),
	);
}

/**
 * Un module n'est chargé que si la page contient ce dont il s'occupe.
 *
 * @param string $html Rendu d'un bloc.
 */
function lnb_modules_utiles( $html ) {
	$reperes = array(
		'lnb-carrousel'       => 'carrousel',
		'data-lnb-liste'      => 'liste',
		'lnb-panneau'         => 'feuille',
		'data-lnb-joueurs'    => 'joueurs',
		'data-lnb-cases'      => 'cases',
		'data-lnb-menu'       => 'cases',
		'lnb-documents-corps' => 'documents',
		'wp-block-navigation__responsive-container-close' => 'menu',
	);
	foreach ( $reperes as $repere => $module ) {
		if ( is_string( $html ) && str_contains( $html, $repere ) ) {
			wp_enqueue_script_module( 'lnb-' . $module );
		}
	}
	return $html;
}
add_filter( 'render_block', 'lnb_modules_utiles' );

/* Cookies et contenus d'autres sites --------------------------------------------------------------------------- */

/**
 * Services qui peuvent déposer des cookies, dans l'ordre de la fenêtre : nom, ce que l'accord affiche, et les textes du
 * cadre tant qu'il n'est pas donné.
 *
 * @return array<string, array{nom: string, aide: string, phrase: string, afficher: string, ouvrir: string}>
 */
function lnb_services(): array {
	return array(
		'google-agenda' => array(
			'nom'      => __( 'Agenda du snooker', 'lnb' ),
			'aide'     => __( 'Google Agenda, page Snooker', 'lnb' ),
			'phrase'   => __( 'Cet agenda vient de Google, qui peut déposer des cookies.', 'lnb' ),
			'afficher' => __( 'Afficher l’agenda', 'lnb' ),
			'ouvrir'   => __( 'Ouvrir l’agenda chez Google', 'lnb' ),
		),
		'google-plans'  => array(
			'nom'      => __( 'Plans des clubs', 'lnb' ),
			'aide'     => __( 'Google Maps, page Snooker', 'lnb' ),
			'phrase'   => __( 'Ce plan vient de Google, qui peut déposer des cookies.', 'lnb' ),
			'afficher' => __( 'Afficher le plan', 'lnb' ),
			'ouvrir'   => __( 'Ouvrir le plan chez Google', 'lnb' ),
		),
		'videos'        => array(
			'nom'      => __( 'Vidéos et autres contenus', 'lnb' ),
			'aide'     => __( 'YouTube et autres sites, dans les articles', 'lnb' ),
			'phrase'   => __( 'Ce contenu vient d’un autre site, qui peut déposer des cookies.', 'lnb' ),
			'afficher' => __( 'Afficher ici', 'lnb' ),
			'ouvrir'   => __( 'Ouvrir sur l’autre site', 'lnb' ),
		),
	);
}

/**
 * La fenêtre de cookies est sur toutes les pages : la question se pose à la première visite, et « Gérer les cookies » est
 * dans le pied de page.
 */
function lnb_cookies(): void {
	wp_enqueue_script_module( 'lnb-cookies' );
	wp_enqueue_script_module( 'lnb-clavier' );
}
add_action( 'wp_enqueue_scripts', 'lnb_cookies' );

/**
 * Textes et services, lus par le module (assets/js/cookies.js).
 *
 * @param array<string, mixed> $donnees Données du module.
 * @return array<string, mixed>
 */
function lnb_donnees_cookies( array $donnees ): array {
	return array(
		'services'  => array_map( static fn( array $s ): array => array_intersect_key( $s, array_flip( array( 'nom', 'aide' ) ) ), lnb_services() ),
		'politique' => lnb_url( 'cookies' ),
		'textes'    => array(
			'titre'         => __( 'Cookies : votre choix', 'lnb' ),
			'texte'         => __( 'L’agenda, les plans et les vidéos viennent d’autres sites, comme Google, qui peuvent déposer des cookies. Sans votre accord, ils ne sont pas chargés.', 'lnb' ),
			'plus'          => __( 'En savoir plus', 'lnb' ),
			'refuser'       => __( 'Tout refuser', 'lnb' ),
			'accepter'      => __( 'Tout accepter', 'lnb' ),
			'personnaliser' => __( 'Personnaliser', 'lnb' ),
			'enregistrer'   => __( 'Enregistrer mes choix', 'lnb' ),
			'accepte'       => __( 'Accepté', 'lnb' ),
			'refuse'        => __( 'Refusé', 'lnb' ),
			'attente'       => __( 'Pas encore choisi', 'lnb' ),
		),
	) + $donnees;
}
add_filter( 'script_module_data_lnb-cookies', 'lnb_donnees_cookies' );

/**
 * Un cadre d'un autre site, posé dans une page ou un article (bloc YouTube, plan d'Elementor, code collé), attend lui
 * aussi l'accord : son adresse est retirée avant que la page ne parte.
 *
 * @param string $html Contenu.
 */
function lnb_proteger_cadres( $html ) {
	if ( ! is_string( $html ) || is_admin() || is_feed() || ! str_contains( $html, '<iframe' ) ) {
		return $html;
	}
	return (string) preg_replace_callback(
		'/<iframe\b[^>]*>.*?<\/iframe>/is',
		static function ( array $cadre ): string {
			$balise = new WP_HTML_Tag_Processor( $cadre[0] );
			$balise->next_tag( 'iframe' );
			$url  = (string) $balise->get_attribute( 'src' );
			$hote = (string) wp_parse_url( $url, PHP_URL_HOST );
			if ( '' === $hote || wp_parse_url( home_url(), PHP_URL_HOST ) === $hote ) {
				return $cadre[0];
			}
			$service = match ( true ) {
				str_starts_with( $hote, 'calendar.google.' ) => 'google-agenda',
				str_starts_with( $hote, 'maps.google.' ), str_contains( $url, 'google.com/maps' ) => 'google-plans',
				default => 'videos',
			};
			$titre = trim( (string) ( $balise->get_attribute( 'title' ) ?? $balise->get_attribute( 'aria-label' ) ) );
			return lnb_cadre_service( $service, $url, '' === $titre ? lnb_services()[ $service ]['nom'] : $titre );
		},
		$html
	);
}
add_filter( 'the_content', 'lnb_proteger_cadres', 99 );
// La page Snooker est faite avec Elementor, qui irait chercher ses polices chez Google sans rien demander.
add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );

/**
 * La même dans l'éditeur, la catégorie des compositions de la ligue et les modules du thème.
 */
function lnb_installer(): void {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	register_block_pattern_category( 'lnb', array( 'label' => __( 'Ligue de Normandie', 'lnb' ) ) );
	foreach ( lnb_modules() as $module => $requis ) {
		wp_register_script_module( 'lnb-' . $module, get_theme_file_uri( 'assets/js/' . $module . '.js' ), $requis, wp_get_theme()->get( 'Version' ) );
	}
}
add_action( 'init', 'lnb_installer' );

/**
 * L'extrait des pages est la ligne affichée sous leur titre. Une page s'ouvre en entier dans l'éditeur, comme sur le
 * site ; seul son contenu se modifie.
 */
function lnb_reglages_des_pages(): void {
	add_post_type_support( 'page', 'excerpt' );
	add_post_type_support( 'page', 'editor', array( 'default-mode' => 'template-locked' ) );
}
add_action( 'init', 'lnb_reglages_des_pages', 20 );

/**
 * Module du formulaire de contact : la liste déroulante du site remplace celle du navigateur.
 *
 * @param string $html Rendu du code court.
 * @param string $tag  Nom du code court.
 */
function lnb_module_formulaire( $html, $tag ) {
	if ( 'contact-form-7' === $tag ) {
		wp_enqueue_script_module( 'lnb-formulaire' );
	}
	return $html;
}
add_filter( 'do_shortcode_tag', 'lnb_module_formulaire', 10, 2 );

/**
 * Sans l'extension Contact Form 7, la page Contact s'affiche sans code court visible.
 *
 * @param string $html Rendu du bloc Code court.
 */
function lnb_formulaire_absent( string $html ): string {
	return str_contains( $html, '[contact-form-7' ) && ! shortcode_exists( 'contact-form-7' ) ? '' : $html;
}
add_filter( 'render_block_core/shortcode', 'lnb_formulaire_absent' );

/* Pages et liens --------------------------------------------------------------------------------------------- */

/**
 * Pages du site : clé => ID, adresse de secours. Les IDs sont ceux du site d'origine et ne changent jamais ;
 * les pages créées pour la refonte (90001 et suivantes) sont retrouvées par leur adresse en production.
 *
 * @return array<string, array{0: int, 1: string}>
 */
function lnb_pages(): array {
	return array(
		'accueil'      => array( 7, '/' ),
		'calendrier'   => array( 23, '/calendrier/' ),
		'snooker'      => array( 52, '/snooker/' ),
		'classements'  => array( 2298, '/snooker/tous-les-classements-sur-cuescore/' ),
		'clubs'        => array( 13, '/clubs/' ),
		'formation'    => array( 546, '/formation/' ),
		'ligue'        => array( 38, '/ligue/' ),
		'presentation' => array( 9, '/ligue/presentation-et-role/' ),
		'comite'       => array( 11, '/ligue/comite-directeur/' ),
		'documents'    => array( 69, '/ligue/documents/' ),
		'actualites'   => array( 71, '/actualites/' ),
		'contact'      => array( 90004, '/contact/' ),
		'plan'         => array( 90005, '/plan-du-site/' ),
		'mentions'     => array( 90002, '/mentions-legales/' ),
		'cookies'      => array( 90003, '/politique-de-cookies/' ),
	);
}

/**
 * Adresse d'une photo du thème (assets/images/photos, sources dans docs/photos.md).
 *
 * @param string $nom Nom du fichier, sans l'extension.
 */
function lnb_photo( string $nom ): string {
	return get_theme_file_uri( "assets/images/photos/$nom.webp" );
}

/**
 * Photo en arrière-plan du bandeau d'une page : son image mise en avant si elle est assez grande, sinon celle du thème.
 *
 * @param int $id Page.
 * @return string Balise de l'image, ou rien.
 */
function lnb_photo_bandeau( int $id ): string {
	$image = (int) get_post_thumbnail_id( $id );
	$large = $image ? wp_get_attachment_image_src( $image, 'full' ) : false;
	if ( $large && $large[1] >= 1600 ) {
		return wp_get_attachment_image( $image, '2048x2048', false, array( 'alt' => '', 'loading' => 'eager', 'sizes' => '100vw' ) );
	}
	$photos = array(
		9     => 'exposition-bernay',
		11    => 'ceb-visee',
		13    => 'salle-saint-marcel',
		23    => 'table-pacy',
		38    => 'table-bernay',
		69    => 'ceb-trois-billes',
		71    => 'medailles-evreux',
		546   => 'ffb-stage',
		90004 => 'arbitres-bernay',
	);
	return isset( $photos[ $id ] ) ? '<img src="' . esc_url( lnb_photo( $photos[ $id ] ) ) . '" alt="" fetchpriority="high">' : '';
}

/**
 * Pose cette photo derrière le bandeau d'une page (celui du thème, ou celui des pages Clubs et Documents).
 *
 * @param string $html Rendu du bloc.
 */
function lnb_bandeau_sur_photo( $html ) {
	if ( ! is_string( $html ) || ! ( is_page() || is_home() || is_category() || is_date() || is_singular( array( 'post', 'lnb_club', 'lnb_stage' ) ) ) || is_front_page() || ! str_contains( $html, 'lnb-bandeau' ) || str_contains( $html, 'lnb-sur-photo' ) ) {
		return $html;
	}
	if ( is_single() ) {
		$photos = array(
			'lnb_club'  => 'umb-billes',
			'lnb_stage' => 'ffb-stage',
		);
		$photo  = '<img src="' . esc_url( lnb_photo( $photos[ get_post_type() ] ?? 'umb-coup' ) ) . '" alt="" fetchpriority="high">';
	} else {
		$photo = lnb_photo_bandeau( is_page() ? (int) get_queried_object_id() : (int) get_option( 'page_for_posts' ) );
	}
	return '' === $photo ? $html : (string) preg_replace_callback(
		'/<section class="([^"]*\blnb-bandeau\b[^"]*)"([^>]*)>/',
		static fn( array $m ): string => '<section class="' . $m[1] . ' lnb-sur-photo"' . $m[2] . '><figure class="lnb-bandeau-photo">' . $photo . '</figure>',
		$html,
		1
	);
}
add_filter( 'render_block_core/group', 'lnb_bandeau_sur_photo' );
add_filter( 'render_block_lnb/calendrier', 'lnb_bandeau_sur_photo' );
add_filter( 'render_block_lnb/clubs', 'lnb_bandeau_sur_photo' );
add_filter( 'render_block_lnb/documents', 'lnb_bandeau_sur_photo' );

/**
 * ID d'une page publiée, ou 0.
 *
 * @param string $cle Clé de lnb_pages().
 */
function lnb_page_id( string $cle ): int {
	[ $id, $chemin ] = lnb_pages()[ $cle ] ?? array( 0, '' );
	if ( $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
		return $id;
	}
	$page = '/' === $chemin || '' === $chemin ? null : get_page_by_path( trim( $chemin, '/' ) );
	return $page && 'publish' === $page->post_status ? $page->ID : 0;
}

/**
 * Adresse d'une page du site.
 *
 * @param string $cle Clé de lnb_pages().
 */
function lnb_url( string $cle ): string {
	$id = lnb_page_id( $cle );
	return $id ? (string) get_permalink( $id ) : home_url( lnb_pages()[ $cle ][1] ?? '/' );
}

/**
 * Adresse du formulaire de contact, avec l'objet déjà choisi : même libellé que dans la liste du formulaire.
 *
 * @param string $objet Objet ; vide, l'internaute le choisit.
 */
function lnb_url_contact( string $objet = '' ): string {
	$url = lnb_url( 'contact' );
	if ( '' !== $objet ) {
		$url = add_query_arg( 'objet', rawurlencode( $objet ), $url );
	}
	return $url . '#formulaire';
}

/**
 * Info de la ligue tenue par l'extension LNB Core (vide sans elle).
 *
 * @param string $cle Clé de l'info.
 */
function lnb_info( string $cle ): string {
	return function_exists( 'lnb_core_info' ) ? lnb_core_info( $cle ) : '';
}

/**
 * Adresse du lien « Espace ligue » ; vide, il ne s'affiche pas.
 */
function lnb_adresse_espace(): string {
	return function_exists( 'lnb_core_adresse_espace' ) ? lnb_core_adresse_espace() : '';
}

/**
 * Entrée du menu ; avec des enfants, elle ouvre un sous-menu.
 *
 * @param string   $cle     Clé de la page, ou adresse complète.
 * @param string   $libelle Libellé.
 * @param string[] $enfants Entrées du sous-menu : clé => libellé.
 * @param string   $classe  Classe de l'entrée.
 */
function lnb_lien_menu( string $cle, string $libelle, array $enfants = array(), string $classe = '' ): string {
	$page      = isset( lnb_pages()[ $cle ] );
	$attributs = array_filter(
		array(
			'label'     => $libelle,
			'url'       => $page ? lnb_url( $cle ) : $cle,
			'className' => $classe,
			'type'      => $page ? 'page' : '',
			'id'        => $page ? lnb_page_id( $cle ) : 0,
			'kind'      => $page ? 'post-type' : 'custom',
		)
	);
	$json      = wp_json_encode( $attributs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
	if ( ! $enfants ) {
		return "<!-- wp:navigation-link $json /-->\n";
	}
	$dedans = '';
	foreach ( $enfants as $c => $l ) {
		$dedans .= lnb_lien_menu( $c, $l );
	}
	return "<!-- wp:navigation-submenu $json -->\n$dedans<!-- /wp:navigation-submenu -->\n";
}

/**
 * Marque la rubrique de la page affichée : un article sous « Actualités », une fiche de club sous « Clubs »,
 * un stage sous « Formation ».
 * Les pages et leurs sous-menus sont déjà marqués par WordPress.
 *
 * @param string $html  Rendu du bloc.
 * @param array  $block Bloc analysé.
 */
function lnb_rubrique_active( string $html, array $block ): string {
	$id        = (int) ( $block['attrs']['id'] ?? 0 );
	$rubriques = array(
		lnb_page_id( 'actualites' ) => is_singular( 'post' ) || is_category() || is_home(),
		lnb_page_id( 'clubs' )      => is_singular( 'lnb_club' ),
		lnb_page_id( 'formation' )  => is_singular( 'lnb_stage' ),
	);
	if ( ! $id || empty( $rubriques[ $id ] ) ) {
		return $html;
	}
	$balises = new WP_HTML_Tag_Processor( $html );
	if ( $balises->next_tag( 'li' ) ) {
		$balises->add_class( 'current-menu-item' );
	}
	return $balises->get_updated_html();
}
add_filter( 'render_block_core/navigation-link', 'lnb_rubrique_active', 10, 2 );

/**
 * Un lien qui sort du site (CueScore, Drive, FFB) porte la même petite flèche partout : classe lnb-sortie.
 *
 * @param string $html Rendu du bloc.
 */
function lnb_liens_sortants( string $html ): string {
	$ici     = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	// Le calendrier et l'espace ligue font partie du site, même à une autre adresse.
	$outil   = (string) wp_parse_url( lnb_info( 'adresse_calendrier' ), PHP_URL_HOST );
	$balises = new WP_HTML_Tag_Processor( $html );
	while ( $balises->next_tag( 'a' ) ) {
		$hote = wp_parse_url( (string) $balises->get_attribute( 'href' ), PHP_URL_HOST );
		if ( $hote && $hote !== $ici && $hote !== $outil ) {
			$balises->add_class( 'lnb-sortie' );
		}
	}
	return $balises->get_updated_html();
}
foreach ( array( 'core/list', 'core/paragraph', 'core/button', 'core/heading' ) as $lnb_bloc ) {
	add_filter( 'render_block_' . $lnb_bloc, 'lnb_liens_sortants' );
}
unset( $lnb_bloc );

/* Bandeau des pages ------------------------------------------------------------------------------------------ */

/**
 * Ligne sous le titre : l'extrait de la page, seulement s'il est écrit ; pour un club, sa ville et son département ; pour un
 * stage, sa date puis son club.
 *
 * @param array    $args Arguments de la liaison.
 * @param WP_Block $bloc Bloc lié.
 */
function lnb_chapeau( array $args, WP_Block $bloc ): ?string {
	$id = (int) ( $bloc->context['postId'] ?? 0 );
	if ( is_home() && ! is_front_page() ) {
		$id = (int) get_option( 'page_for_posts' );
	}
	if ( 'lnb_club' === get_post_type( $id ) && function_exists( 'lnb_core_club' ) ) {
		$club = lnb_core_club( $id );
		return esc_html( implode( ', ', array_filter( array( $club['ville'], $club['departements'][0] ?? '' ) ) ) );
	}
	if ( 'lnb_stage' === get_post_type( $id ) && function_exists( 'lnb_core_stage' ) ) {
		$stage = lnb_core_stage( $id );
		return implode( '<br>', array_map( 'esc_html', array_filter( array( ucfirst( lnb_core_jours_stage( $stage['debut'], $stage['fin'] ) ), $stage['lieu'] ) ) ) );
	}
	$page = get_post( $id );
	return $page && '' !== $page->post_excerpt ? esc_html( $page->post_excerpt ) : '';
}

/**
 * Liaison de blocs « lnb/chapeau ».
 */
function lnb_liaisons(): void {
	register_block_bindings_source(
		'lnb/chapeau',
		array(
			'label'              => __( 'Ligne sous le titre (extrait de la page)', 'lnb' ),
			'get_value_callback' => 'lnb_chapeau',
			'uses_context'       => array( 'postId', 'postType' ),
		)
	);
	register_block_bindings_source(
		'lnb/infos',
		array(
			'label'              => __( 'Infos de la ligue', 'lnb' ),
			'get_value_callback' => static fn( array $args ): string => esc_url( lnb_info( (string) ( $args['cle'] ?? '' ) ) ),
		)
	);
}
add_action( 'init', 'lnb_liaisons' );

/**
 * Une ligne vide ne laisse pas de paragraphe vide dans le bandeau.
 *
 * @param string $html  Rendu du bloc.
 * @param array  $block Bloc analysé.
 */
function lnb_chapeau_vide( string $html, array $block ): string {
	return isset( $block['attrs']['metadata']['bindings'] ) && '' === trim( wp_strip_all_tags( $html ) ) ? '' : $html;
}
add_filter( 'render_block_core/paragraph', 'lnb_chapeau_vide', 10, 2 );

/**
 * Un titre de page long s'écrit plus petit dans le bandeau.
 *
 * @param string $html Rendu du bloc Titre.
 */
function lnb_titre_long( string $html ): string {
	$balises = new WP_HTML_Tag_Processor( $html );
	if ( mb_strlen( trim( wp_strip_all_tags( $html ) ) ) > 12 && $balises->next_tag( 'h1' ) ) {
		$balises->add_class( 'lnb-titre-long' );
	}
	return $balises->get_updated_html();
}
add_filter( 'render_block_core/post-title', 'lnb_titre_long' );

/**
 * Un bouton lié à une info qui n'est pas renseignée ne s'affiche pas.
 *
 * @param string $html  Rendu du bloc.
 * @param array  $block Bloc analysé.
 */
function lnb_bouton_sans_adresse( string $html, array $block ): string {
	$source = $block['attrs']['metadata']['bindings']['url'] ?? array();
	return 'lnb/infos' === ( $source['source'] ?? '' ) && '' === lnb_info( (string) ( $source['args']['cle'] ?? '' ) ) ? '' : $html;
}
add_filter( 'render_block_core/button', 'lnb_bouton_sans_adresse', 10, 2 );

/**
 * La photo principale s'affiche en tête d'un article, sauf si le texte la montre déjà.
 *
 * @param string $html Rendu du bloc.
 */
function lnb_photo_article( string $html ): string {
	if ( '' === $html || ! is_singular( 'post' ) ) {
		return $html;
	}
	$fichier = pathinfo( (string) get_post_meta( (int) get_post_thumbnail_id(), '_wp_attached_file', true ), PATHINFO_FILENAME );
	$racine  = (string) preg_replace( '/-(?:scaled|\d)$/', '', $fichier );
	return '' !== $racine && preg_match( '#/' . preg_quote( $racine, '#' ) . '(?:-\d)?(?:-\d+x\d+)?\.\w{3,4}#', (string) get_post_field( 'post_content', get_the_ID() ) ) ? '' : $html;
}
add_filter( 'render_block_core/post-featured-image', 'lnb_photo_article' );

/**
 * Les liaisons du thème dans l'éditeur.
 */
function lnb_liaisons_editeur(): void {
	wp_enqueue_script( 'lnb-liaisons-editeur', get_theme_file_uri( 'assets/js/liaisons-editeur.js' ), array( 'wp-blocks', 'wp-core-data' ), wp_get_theme()->get( 'Version' ), true );
	wp_add_inline_script( 'lnb-liaisons-editeur', 'window.lnbInfos = ' . wp_json_encode( array( 'adresse_calendrier' => lnb_info( 'adresse_calendrier' ), 'adresse_commission' => lnb_info( 'adresse_commission' ) ) ) . ';', 'before' );
}
add_action( 'enqueue_block_editor_assets', 'lnb_liaisons_editeur' );

/**
 * Les pages d'aperçu restent hors des moteurs de recherche.
 *
 * @param array<string, bool|string> $robots Consignes.
 * @return array<string, bool|string>
 */
function lnb_design_system_prive( array $robots ): array {
	return is_page( 'design-system' ) ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'lnb_design_system_prive' );
