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
 */
function lnb_titre( string $texte, int $niveau = 2 ): string {
	return sprintf( "<!-- wp:heading%s -->\n<h%d class=\"wp-block-heading\">%s</h%d>\n<!-- /wp:heading -->\n", 2 === $niveau ? '' : ' {"level":' . $niveau . '}', $niveau, esc_html( $texte ), $niveau );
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
 * @param array<string, string> $liens Adresse => libellé.
 */
function lnb_liens( array $liens ): string {
	$html = '';
	foreach ( $liens as $url => $libelle ) {
		$html .= "<!-- wp:list-item -->\n<li><a href=\"" . esc_url( $url ) . '">' . esc_html( $libelle ) . "</a></li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list {\"className\":\"is-style-lnb-liens\"} -->\n<ul class=\"wp-block-list is-style-lnb-liens\">" . trim( $html ) . "</ul>\n<!-- /wp:list -->\n";
}

/**
 * Boutons : le premier est plein, les suivants sont bordés.
 *
 * @param array<string, string> $boutons Adresse => libellé.
 */
function lnb_boutons( array $boutons ): string {
	$html    = '';
	$premier = true;
	foreach ( $boutons as $url => $libelle ) {
		$html   .= sprintf(
			"<!-- wp:button%s -->\n<div class=\"wp-block-button%s\"><a class=\"wp-block-button__link wp-element-button\" href=\"%s\">%s</a></div>\n<!-- /wp:button -->\n",
			$premier ? '' : ' {"className":"is-style-outline"}',
			$premier ? '' : ' is-style-outline',
			esc_url( $url ),
			esc_html( $libelle )
		);
		$premier = false;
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
 * Rangée de cartes : titre et une phrase, toute la carte est cliquable.
 *
 * @param array<int, array{0: string, 1: string, 2: string}> $cartes Titre, phrase, adresse.
 */
function lnb_cartes( array $cartes ): string {
	$html = '';
	foreach ( $cartes as [ $titre, $phrase, $url ] ) {
		$html .= "<!-- wp:group {\"className\":\"is-style-lnb-carte\",\"layout\":{\"type\":\"default\"}} -->\n<div class=\"wp-block-group is-style-lnb-carte\">"
			. "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\"><a href=\"" . esc_url( $url ) . '">' . esc_html( $titre ) . "</a></h3>\n<!-- /wp:heading -->\n"
			. lnb_texte( esc_html( $phrase ) )
			. "</div>\n<!-- /wp:group -->\n";
	}
	return "<!-- wp:group {\"className\":\"lnb-cartes\",\"layout\":{\"type\":\"grid\",\"minimumColumnWidth\":\"17rem\"}} -->\n<div class=\"wp-block-group lnb-cartes\">" . trim( $html ) . "</div>\n<!-- /wp:group -->\n";
}

/**
 * Section d'une page : ses textes se modifient, sa structure reste en place.
 *
 * @param string ...$blocs Blocs de la section.
 */
function lnb_section( string ...$blocs ): string {
	return "<!-- wp:group {\"templateLock\":\"contentOnly\",\"tagName\":\"section\",\"className\":\"lnb-section\",\"layout\":{\"type\":\"default\"}} -->\n<section class=\"wp-block-group lnb-section\">" . trim( implode( '', $blocs ) ) . "</section>\n<!-- /wp:group -->\n";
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
 * Tableau « fonction, nom », dans un bloc Tableau natif : une ligne se change ou s'ajoute dans l'éditeur.
 *
 * @param array<string, string> $lignes Fonction => nom.
 */
function lnb_fonctions( array $lignes ): string {
	$html = '';
	foreach ( $lignes as $fonction => $nom ) {
		$html .= '<tr><td>' . esc_html( $fonction ) . '</td><td>' . esc_html( $nom ) . '</td></tr>';
	}
	return "<!-- wp:table {\"className\":\"lnb-fonctions\"} -->\n<figure class=\"wp-block-table lnb-fonctions\"><table class=\"has-fixed-layout\"><thead><tr><th>" . esc_html__( 'Fonction', 'lnb' ) . '</th><th>' . esc_html__( 'Nom', 'lnb' ) . "</th></tr></thead><tbody>$html</tbody></table></figure>\n<!-- /wp:table -->\n";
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
	return "<!-- wp:group {\"className\":\"lnb-etapes\",\"layout\":{\"type\":\"grid\",\"minimumColumnWidth\":\"17rem\"}} -->\n<div class=\"wp-block-group lnb-etapes\">" . trim( $html ) . "</div>\n<!-- /wp:group -->\n";
}
