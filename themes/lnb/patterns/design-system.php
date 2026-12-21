<?php
/**
 * Title: Design system
 * Slug: lnb/design-system
 * Categories: lnb
 * Description: Couleurs, textes et éléments du site. Page d’aperçu, à compléter avec chaque nouvel élément.
 * Post Types: page
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

$lnb_reglages = wp_get_global_settings();
$lnb_couleurs = '';
foreach ( $lnb_reglages['color']['palette']['theme'] ?? array() as $lnb_couleur ) {
	$lnb_couleurs .= sprintf( '<li><span style="background:%1$s"></span><strong>%2$s</strong> %3$s</li>', esc_attr( $lnb_couleur['color'] ), esc_html( $lnb_couleur['name'] ), esc_html( $lnb_couleur['color'] ) );
}
$lnb_modes = '';
foreach ( array( 'Libre', 'Cadre', 'Bande', 'Jeux de série', '3 Bandes', '5 Quilles', '4 Billes', 'Casin' ) as $lnb_mode ) {
	$lnb_modes .= '<span class="lnb-mode lnb-mode-' . esc_attr( sanitize_title( $lnb_mode ) ) . '">' . esc_html( $lnb_mode ) . '</span> ';
}

echo lnb_section(
	lnb_titre( __( 'Couleurs', 'lnb' ) ),
	'<!-- wp:html --><ul class="lnb-nuancier">' . $lnb_couleurs . '</ul><!-- /wp:html -->'
);
echo lnb_section(
	lnb_titre( __( 'Modes de jeu', 'lnb' ) ),
	'<!-- wp:html --><p class="lnb-modes">' . $lnb_modes . '</p><!-- /wp:html -->'
);
echo lnb_section(
	lnb_titre( __( 'Textes', 'lnb' ) ),
	lnb_titre( __( 'Titre de carte', 'lnb' ), 3 ),
	lnb_texte( __( 'Texte courant, avec un <a href="#lien">lien</a> et un <strong>passage important</strong>.', 'lnb' ) ),
	lnb_liste( array( __( 'Une ligne de liste', 'lnb' ), __( 'Une autre ligne', 'lnb' ) ) ),
	lnb_texte( lnb_a_confirmer( __( 'une info que la ligue doit donner', 'lnb' ) ) )
);
echo lnb_section(
	lnb_titre( __( 'Boutons', 'lnb' ) ),
	lnb_boutons(
		array(
			'#principal'  => __( 'Action principale', 'lnb' ),
			'#secondaire' => __( 'Action secondaire', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Cartes', 'lnb' ) ),
	lnb_cartes(
		array(
			array( __( 'Carte cliquable', 'lnb' ), __( 'Toute la carte mène à la page.', 'lnb' ), '#carte' ),
			array( __( 'Autre carte', 'lnb' ), __( 'Un titre et une phrase.', 'lnb' ), '#carte-2' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Étapes', 'lnb' ) ),
	lnb_etapes(
		array(
			__( 'Première étape', 'lnb' )  => __( 'Une phrase courte.', 'lnb' ),
			__( 'Deuxième étape', 'lnb' )  => __( 'Une phrase courte.', 'lnb' ),
			__( 'Troisième étape', 'lnb' ) => __( 'Une phrase courte.', 'lnb' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Liens en lignes', 'lnb' ) ),
	lnb_liens(
		array(
			lnb_url( 'documents' )      => __( 'Lien vers une page du site', 'lnb' ),
			'https://www.ffbillard.com/' => __( 'Lien qui sort du site', 'lnb' ),
		)
	)
);
echo lnb_bloc(
	'lnb/prochaines-dates',
	array(
		'titre'   => __( 'Dates (exemple inventé)', 'lnb' ),
		'exemple' => true,
	)
);
echo lnb_section(
	lnb_titre( __( 'Tableau', 'lnb' ) ),
	lnb_fonctions(
		array(
			__( 'Fonction', 'lnb' )       => __( 'Prénom Nom', 'lnb' ),
			__( 'Autre fonction', 'lnb' ) => __( 'Prénom Nom', 'lnb' ),
		)
	)
);
