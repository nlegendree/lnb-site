<?php
/**
 * Aides pour écrire les compositions de pages (patterns/) : chaque fonction rend des blocs WordPress natifs, que
 * la ligue modifie ensuite dans l'éditeur. Les textes sont échappés ici.
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Titre.
 *
 * @param string $texte  Texte.
 * @param int    $niveau Niveau, de 2 à 4.
 * @param string $ancre  Ancre du titre, ou rien.
 */
function lnb_titre( string $texte, int $niveau = 2, string $ancre = '' ): string {
	return sprintf( "<!-- wp:heading%s -->\n<h%d class=\"wp-block-heading\"%s>%s</h%d>\n<!-- /wp:heading -->\n", 2 === $niveau ? '' : ' {"level":' . $niveau . '}', $niveau, '' === $ancre ? '' : ' id="' . esc_attr( $ancre ) . '"', esc_html( $texte ), $niveau );
}

/**
 * Paragraphe. Liens, gras, italique et retours à la ligne sont gardés.
 *
 * @param string $html Texte.
 */
function lnb_texte( string $html ): string {
	return "<!-- wp:paragraph -->\n<p>" . wp_kses_post( $html ) . "</p>\n<!-- /wp:paragraph -->\n";
}

/**
 * Liste simple.
 *
 * @param string[] $lignes Lignes.
 */
function lnb_liste( array $lignes ): string {
	$html = '';
	foreach ( $lignes as $ligne ) {
		$html .= "<!-- wp:list-item -->\n<li>" . wp_kses_post( $ligne ) . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . trim( $html ) . "</ul>\n<!-- /wp:list -->\n";
}

/**
 * Liste de liens : une ligne par lien, cliquable en entier.
 *
 * @param array<string, string|string[]> $liens Adresse => libellé, ou libellé et phrase.
 */
function lnb_liens( array $liens ): string {
	$html = '';
	foreach ( $liens as $url => $libelle ) {
		$texte = is_array( $libelle ) ? '<strong>' . esc_html( $libelle[0] ) . '</strong> ' . esc_html( $libelle[1] ) : esc_html( $libelle );
		$html .= "<!-- wp:list-item -->\n<li><a href=\"" . esc_url( $url ) . '">' . $texte . "</a></li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list {\"className\":\"is-style-lnb-liens\"} -->\n<ul class=\"wp-block-list is-style-lnb-liens\">" . trim( $html ) . "</ul>\n<!-- /wp:list -->\n";
}

/**
 * Boutons : le premier est plein, les suivants sont bordés.
 *
 * @param array<string, string> $boutons Adresse => libellé.
 * @param string[]              $icones  Icône de chaque bouton, dans l'ordre (« lieu », « calendrier »… : styles.css).
 */
function lnb_boutons( array $boutons, array $icones = array() ): string {
	$html = '';
	$rang = 0;
	foreach ( $boutons as $url => $libelle ) {
		$classes = trim( ( $rang ? 'is-style-outline' : '' ) . ( empty( $icones[ $rang ] ) ? '' : ' lnb-ico lnb-ico-' . $icones[ $rang ] ) );
		$html   .= sprintf(
			"<!-- wp:button%s -->\n<div class=\"wp-block-button%s\"><a class=\"wp-block-button__link wp-element-button\" href=\"%s\">%s</a></div>\n<!-- /wp:button -->\n",
			'' === $classes ? '' : ' {"className":"' . $classes . '"}',
			'' === $classes ? '' : ' ' . $classes,
			esc_url( $url ),
			esc_html( $libelle )
		);
		++$rang;
	}
	return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\">" . trim( $html ) . "</div>\n<!-- /wp:buttons -->\n";
}

/**
 * Bouton vers une adresse de l'écran « Infos de la ligue » : il suit l'adresse si elle change.
 *
 * @param string $cle     Clé de l'info.
 * @param string $libelle Libellé.
 */
function lnb_bouton_info( string $cle, string $libelle ): string {
	return "<!-- wp:buttons -->\n<div class=\"wp-block-buttons\"><!-- wp:button {\"metadata\":{\"bindings\":{\"url\":{\"source\":\"lnb/infos\",\"args\":{\"cle\":\"$cle\"}}}}} -->\n<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\""
		. esc_url( lnb_info( $cle ) ) . '">' . esc_html( $libelle ) . "</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n";
}

/**
 * Section d'une page : ses textes se modifient, sa structure reste en place. Une section de cartes du comité laisse
 * ajouter ou retirer des cartes : le verrou « contenu seulement » l'empêcherait.
 *
 * @param string ...$blocs Blocs de la section.
 */
function lnb_section( string ...$blocs ): string {
	$contenu = implode( '', $blocs );
	$verrou  = str_contains( $contenu, '"className":"lnb-membres"' ) ? 'all' : 'contentOnly';
	return "<!-- wp:group {\"templateLock\":\"$verrou\",\"tagName\":\"section\",\"className\":\"lnb-section\",\"layout\":{\"type\":\"default\"}} -->\n<section class=\"wp-block-group lnb-section\">" . trim( $contenu ) . "</section>\n<!-- /wp:group -->\n";
}

/**
 * Bloc de l'extension LNB Core. Sans l'extension, il ne s'affiche pas.
 *
 * @param string               $nom       Nom du bloc.
 * @param array<string, mixed> $attributs Attributs.
 */
function lnb_bloc( string $nom, array $attributs = array() ): string {
	return '<!-- wp:' . $nom . ' ' . ( $attributs ? wp_json_encode( $attributs, JSON_UNESCAPED_UNICODE ) . ' ' : '' ) . "/-->\n";
}

/**
 * Mention d'une info encore inconnue.
 *
 * @param string $quoi Ce qui manque.
 */
function lnb_a_confirmer( string $quoi ): string {
	/* translators: %s: information manquante. */
	return '<mark class="lnb-a-confirmer">' . esc_html( sprintf( __( '[À CONFIRMER] %s', 'lnb' ), $quoi ) ) . '</mark>';
}

/**
 * Bande de l'accueil : fond sur toute la largeur, contenu dans la colonne. Ses textes se modifient.
 *
 * @param string $fond     « page », « blanc », « teinte » ou « photo » (le premier bloc est alors l'image, classe
 *                         lnb-bandeau-photo).
 * @param string ...$blocs Blocs.
 */
function lnb_bande( string $fond, string ...$blocs ): string {
	$classe = 'lnb-bande lnb-bande-' . $fond . ( 'photo' === $fond ? ' lnb-sur-photo' : '' );
	return "<!-- wp:group {\"templateLock\":\"contentOnly\",\"tagName\":\"section\",\"className\":\"$classe\",\"layout\":{\"type\":\"default\"}} -->\n<section class=\"wp-block-group $classe\"><!-- wp:group {\"className\":\"lnb-colonne\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-colonne\">"
		. trim( implode( '', $blocs ) ) . "</div>\n<!-- /wp:group --></section>\n<!-- /wp:group -->\n";
}

/**
 * Deux blocs de liens côte à côte sur ordinateur, l'un sous l'autre sur téléphone.
 *
 * @param array<string, array<string, string|string[]>> $listes Titre => liens, comme pour lnb_liens().
 */
function lnb_duo( array $listes ): string {
	$html = '';
	foreach ( $listes as $titre => $liens ) {
		$html .= "<!-- wp:group {\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group\">" . lnb_titre( $titre ) . lnb_liens( $liens ) . "</div>\n<!-- /wp:group -->\n";
	}
	return "<!-- wp:group {\"className\":\"lnb-duo\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-duo\">" . trim( $html ) . "</div>\n<!-- /wp:group -->\n";
}

/**
 * « Quel billard aimez-vous ? » et « Jeunes, femmes, handibillard ». Chaque discipline mène aux clubs où l'on y joue. Les
 * portails « femmes » et « handibillard » sont ceux du menu de la fédération.
 */
function lnb_pour_debuter(): string {
	$clubs = static fn( string $discipline ): string => add_query_arg( 'discipline', $discipline, lnb_url( 'clubs' ) );
	return lnb_duo(
		array(
			__( 'Quel billard aimez-vous ?', 'lnb' )        => array(
				$clubs( 'carambole' ) => array( __( 'Carambole', 'lnb' ), __( 'Trois billes, sans poche : la vôtre doit toucher les deux autres.', 'lnb' ) ),
				$clubs( 'snooker' )   => array( __( 'Snooker', 'lnb' ), __( 'Une grande table : empocher une rouge, puis une couleur.', 'lnb' ) ),
				$clubs( 'blackball' ) => array( __( 'Blackball', 'lnb' ), __( 'Empocher ses sept billes, rouges ou jaunes, puis la noire.', 'lnb' ) ),
				$clubs( 'americain' ) => array( __( 'Américain', 'lnb' ), __( 'Des billes numérotées, à empocher selon le jeu choisi.', 'lnb' ) ),
			),
			__( 'Jeunes, femmes, handibillard', 'lnb' ) => array(
				'https://www.ffbillard.com/pages/billard-scolaire-19.html' => array( __( 'Jeunes', 'lnb' ), __( 'Découvrir le billard avec son école.', 'lnb' ) ),
				'https://sites.google.com/view/portail-billard-feminin/accueil' => array( __( 'Femmes', 'lnb' ), __( 'Le portail du billard féminin.', 'lnb' ) ),
				'https://sites.google.com/view/handi-billard/accueil' => array( __( 'Handibillard', 'lnb' ), __( 'Le billard se joue aussi en fauteuil.', 'lnb' ) ),
			),
		)
	);
}

/**
 * Image : du thème, ou de la médiathèque du site.
 *
 * @param string $url    Adresse.
 * @param string $alt    Texte de remplacement (vide si l'image est décorative).
 * @param string $classe Classe.
 */
function lnb_image( string $url, string $alt = '', string $classe = '' ): string {
	return '<!-- wp:image {"lightbox":{"enabled":false},"sizeSlug":"full","linkDestination":"none"' . ( '' === $classe ? '' : ',"className":"' . $classe . '"' ) . "} -->\n<figure class=\"wp-block-image size-full" . ( '' === $classe ? '' : ' ' . $classe ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . "\"/></figure>\n<!-- /wp:image -->\n";
}

/**
 * Cartes du comité : photo carrée (une silhouette sinon), fonction, nom, autres fonctions. Dans l'éditeur, une carte
 * se copie, s'ajoute ou se retire.
 *
 * @param array<int, array{0: string, 1: string, 2?: string, 3?: string}> $membres Fonction, nom, « Aussi », photo (adresse après /uploads/).
 */
function lnb_membres( array $membres ): string {
	$html = '';
	foreach ( $membres as $membre ) {
		$aussi = $membre[2] ?? '';
		$photo = $membre[3] ?? '';
		$html .= "<!-- wp:group {\"metadata\":{\"name\":\"Personne\"},\"templateLock\":\"contentOnly\",\"className\":\"lnb-membre\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-membre\">"
			. ( '' === $photo ? '' : lnb_image( 'https://billardnormandie.fr/wp-content/uploads/' . $photo, '', 'lnb-membre-photo' ) )
			. lnb_titre( $membre[0], 3 )
			. "<!-- wp:paragraph {\"className\":\"lnb-membre-nom\"} -->\n<p class=\"lnb-membre-nom\">" . esc_html( $membre[1] ) . "</p>\n<!-- /wp:paragraph -->\n"
			/* translators: %s: autres fonctions. */
			. ( '' === $aussi ? '' : "<!-- wp:paragraph {\"className\":\"lnb-membre-aussi\"} -->\n<p class=\"lnb-membre-aussi\">" . esc_html( sprintf( __( 'Aussi : %s', 'lnb' ), $aussi ) ) . "</p>\n<!-- /wp:paragraph -->\n" )
			. "</div>\n<!-- /wp:group -->\n";
	}
	return "<!-- wp:group {\"templateLock\":false,\"className\":\"lnb-membres\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-membres\">" . trim( $html ) . "</div>\n<!-- /wp:group -->\n";
}

/**
 * Cadre avec une phrase et un bouton.
 *
 * @param string $titre   Titre.
 * @param string $phrase  Phrase.
 * @param string $url     Adresse du bouton.
 * @param string $libelle Libellé du bouton.
 * @param string $icone   Icône du bouton.
 */
function lnb_appel( string $titre, string $phrase, string $url, string $libelle, string $icone = '' ): string {
	return "<!-- wp:group {\"className\":\"lnb-cadre\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-cadre\"><!-- wp:group {\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group\">"
		. trim( lnb_titre( $titre, 3 ) . lnb_texte( esc_html( $phrase ) ) ) . "</div>\n<!-- /wp:group -->\n" . trim( lnb_boutons( array( $url => $libelle ), array( $icone ) ) ) . "</div>\n<!-- /wp:group -->\n";
}

/**
 * La ligue et ses instances : la fédération et les comités départementaux qui ont un site, avec leur logo (ou leur
 * sigle, tant que le logo n'est pas fourni) et le lien.
 */
function lnb_instances(): string {
	$instances = array(
		array( 'logo-ffb.png', '', __( 'Fédération Française de Billard', 'lnb' ), __( 'La ligue lui est affiliée. Elle délivre les licences et organise les championnats de France.', 'lnb' ), 'https://www.ffbillard.com/', __( 'Site de la FFB', 'lnb' ) ),
		array( 'logo-cdb76.svg', '', __( 'Comité de Seine-Maritime', 'lnb' ), __( 'Le comité départemental de billard de la Seine-Maritime.', 'lnb' ), 'https://cdb76.fr/', __( 'Site du CDB 76', 'lnb' ) ),
		array( '', 'CDBE 27', __( 'Comité de l’Eure', 'lnb' ), __( 'Le comité départemental de billard de l’Eure.', 'lnb' ), 'http://www.billard-cdbe27.fr/', __( 'Site du CDBE 27', 'lnb' ) ),
	);
	$html      = '';
	foreach ( $instances as [ $logo, $sigle, $nom, $phrase, $url, $lien ] ) {
		$html .= "<!-- wp:group {\"className\":\"lnb-instance\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-instance\">"
			. ( '' === $logo
				? "<!-- wp:paragraph {\"className\":\"lnb-logo lnb-etroit\"} -->\n<p class=\"lnb-logo lnb-etroit\">" . esc_html( $sigle ) . "</p>\n<!-- /wp:paragraph -->"
				: lnb_image( get_theme_file_uri( 'assets/images/' . $logo ), '', 'lnb-logo' ) )
			. lnb_titre( $nom, 3 ) . lnb_texte( esc_html( $phrase ) )
			. "<!-- wp:paragraph {\"className\":\"lnb-lien-fort\"} -->\n<p class=\"lnb-lien-fort\"><a href=\"" . esc_url( $url ) . '">' . esc_html( $lien ) . "</a></p>\n<!-- /wp:paragraph -->"
			. "</div>\n<!-- /wp:group -->\n";
	}
	return lnb_titre( __( 'La ligue et ses instances', 'lnb' ) )
		. "<!-- wp:group {\"className\":\"lnb-instances\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-instances\">" . trim( $html ) . "</div>\n<!-- /wp:group -->\n"
		. "<!-- wp:paragraph {\"className\":\"lnb-lien-fort\"} -->\n<p class=\"lnb-lien-fort\"><a href=\"" . esc_url( lnb_url( 'calendrier' ) ) . '">' . esc_html__( 'Leurs compétitions sont aussi dans le calendrier', 'lnb' ) . "</a></p>\n<!-- /wp:paragraph -->\n";
}

/**
 * Contenu d'un autre site, affiché seulement après accord (assets/js/cookies.js) ; à côté, un lien pour l'ouvrir chez lui.
 *
 * @param string $service Clé de lnb_services().
 * @param string $url     Adresse du contenu.
 * @param string $titre   Titre du cadre, pour les lecteurs d'écran.
 */
function lnb_service( string $service, string $url, string $titre ): string {
	return "<!-- wp:html -->\n" . lnb_cadre_service( $service, $url, $titre ) . "\n<!-- /wp:html -->\n";
}

/**
 * Le même, sans bloc autour.
 *
 * @param string $service Clé de lnb_services().
 * @param string $url     Adresse du contenu.
 * @param string $titre   Titre du cadre.
 */
function lnb_cadre_service( string $service, string $url, string $titre ): string {
	$textes = lnb_services()[ $service ];
	return sprintf(
		'<div class="lnb-service" data-lnb-service="%1$s" data-lnb-src="%2$s" data-lnb-titre="%3$s"><div class="lnb-service-cadre" hidden><p>%4$s</p><button type="button" class="wp-element-button">%5$s</button></div><p class="lnb-lien-fort"><a href="%2$s">%6$s</a></p></div>',
		esc_attr( $service ),
		esc_url( $url ),
		esc_attr( $titre ),
		esc_html( $textes['phrase'] ),
		esc_html( $textes['afficher'] ),
		esc_html( $textes['ouvrir'] )
	);
}

/**
 * Étapes numérotées, côte à côte sur ordinateur.
 *
 * @param array<string, string> $etapes Titre => phrase.
 */
function lnb_etapes( array $etapes ): string {
	$html = '';
	foreach ( $etapes as $titre => $phrase ) {
		$html .= "<!-- wp:group {\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group\">" . lnb_titre( $titre, 3 ) . lnb_texte( esc_html( $phrase ) ) . "</div>\n<!-- /wp:group -->\n";
	}
	return "<!-- wp:group {\"className\":\"lnb-etapes lnb-carrousel\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group lnb-etapes lnb-carrousel\">" . trim( $html ) . "</div>\n<!-- /wp:group -->\n";
}
