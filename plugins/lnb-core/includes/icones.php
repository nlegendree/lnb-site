<?php
/**
 * Icônes du site, les mêmes traits que dans le calendrier : dessinées dans la page, sans fichier à charger.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Une icône, décorative (le texte à côté dit la même chose).
 *
 * @param string $nom    Nom de l'icône.
 * @param int    $taille Côté, en pixels.
 */
function lnb_core_icone( string $nom, int $taille = 20 ): string {
	$traits = array(
		'agenda'      => 'M8 2v3M16 2v3M3 9h18M21 11.5V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8.3M16 18h6M19 15v6',
		'calendrier'  => 'M8 2v3M16 2v3M3 9h18M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM8 13h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01',
		'chevron'     => 'm9 6 6 6-6 6',
		'bas'         => 'm6 9 6 6 6-6',
		'haut'        => 'M12 19V5m0 0-6 6m6-6 6 6',
		'document'    => 'M7 3h7l4 4v14H7zM14 3v4h4M10 12h5M10 16h5',
		'dossier'     => 'M3 6h6l2 2h10v11H3z',
		'enveloppe'   => 'M4 6h16v12H4zM4 7l8 6 8-6',
		'filtre'      => 'M10 5H3M12 19H3M14 3v4M16 17v4M21 12h-9M21 19h-5M21 5h-7M8 10v4M8 12H3',
		'fleche'      => 'M5 12h14m0 0-6-6m6 6-6 6',
		'gauche'      => 'm15 18-6-6 6-6',
		'lieu'        => 'M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
		'saison'      => 'M4 9a8.5 8.5 0 1 1-.5 5M3 4v5h5',
		'loupe'       => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4',
		'modifier'    => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4',
		'retour'      => 'M19 12H5m0 0 6-6m-6 6 6 6',
		'sortie'      => 'M8 16 18 6m0 0h-7m7 0v7',
		'telecharger' => 'M12 4v12m0 0-4-4m4 4 4-4M4 20h16',
	);
	return sprintf(
		'<svg class="lnb-icone lnb-icone-%1$s" aria-hidden="true" focusable="false" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="%3$s"/></svg>',
		esc_attr( $nom ),
		$taille,
		esc_attr( $traits[ $nom ] ?? '' )
	);
}

/**
 * Bouton des blocs de LNB Core.
 *
 * @param string $url     Adresse.
 * @param string $libelle Libellé.
 * @param bool   $plein   Bouton principal (plein) ou secondaire (bordé).
 * @param string $avant   Icône devant le libellé, ou rien.
 * @param string $classe  Classe en plus sur le bouton.
 */
function lnb_core_bouton( string $url, string $libelle, bool $plein = true, string $avant = '', string $classe = '' ): string {
	$hote   = wp_parse_url( $url, PHP_URL_HOST );
	// Le calendrier fait partie du site, même à une autre adresse.
	$nous   = array( wp_parse_url( home_url(), PHP_URL_HOST ), wp_parse_url( lnb_core_info( 'adresse_calendrier' ), PHP_URL_HOST ) );
	$sortie = $hote && ! in_array( $hote, $nous, true ) ? ' lnb-sortie' : '';
	return sprintf(
		'<div class="wp-block-button%1$s"><a class="wp-block-button__link wp-element-button%2$s" href="%3$s">%4$s%5$s</a></div>',
		$plein ? '' : ' is-style-outline',
		esc_attr( $sortie . ( '' === $classe ? '' : ' ' . $classe ) ),
		esc_url( $url ),
		'' === $avant ? '' : lnb_core_icone( $avant ),
		esc_html( $libelle )
	);
}

/**
 * L'aperçu montre des exemples là où la ligue doit encore donner un accès (Drive, Facebook, calendrier) :
 * constante LNB_EXEMPLES, posée par playground/apercu.php, jamais en production.
 */
function lnb_core_exemples(): bool {
	return defined( 'LNB_EXEMPLES' ) && LNB_EXEMPLES;
}

/**
 * Mention qui accompagne toujours un exemple.
 */
function lnb_core_mention_exemple(): string {
	return '<p class="lnb-exemple"><mark class="lnb-a-confirmer">' . esc_html__( 'Exemple inventé, pour l’aperçu', 'lnb-core' ) . '</mark></p>';
}

/**
 * Bande d'une page : fond sur toute la largeur, titre et bouton sur la même ligne, puis le contenu.
 *
 * @param string $classe  Classe du bloc.
 * @param string $fond    « page », « blanc » ou « teinte ».
 * @param string $titre   Titre, ou rien.
 * @param string $bouton  Bouton à droite du titre (balisage échappé), ou rien.
 * @param string $contenu Contenu (balisage échappé).
 */
function lnb_core_bande( string $classe, string $fond, string $titre, string $bouton, string $contenu ): string {
	return '<section class="' . esc_attr( $classe . ' lnb-bande lnb-bande-' . $fond ) . '"><div class="lnb-colonne">'
		. ( '' === $titre && '' === $bouton ? '' : '<div class="lnb-tete">' . ( '' === $titre ? '' : '<h2>' . esc_html( $titre ) . '</h2>' ) . $bouton . '</div>' )
		. $contenu . '</div></section>';
}
