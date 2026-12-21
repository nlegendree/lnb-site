<?php
/**
 * Title: Comité directeur : contenu
 * Slug: lnb/comite-contenu
 * Categories: lnb
 * Description: Fonctions et noms, sans coordonnées personnelles. Provisoire (maquette S05).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Le bureau', 'lnb' ) ),
	lnb_fonctions(
		array(
			__( 'Président, trésorier par intérim', 'lnb' ) => 'Philippe Lebourgeois',
			__( 'Président adjoint, jeunes et formation des adultes', 'lnb' ) => 'Cédric Legendre',
			__( 'Secrétaire', 'lnb' ) => 'Jean-Claude Mary',
			__( 'Secrétaire adjoint, commission de discipline', 'lnb' ) => 'Théo Van Gasse',
			__( 'Trésorier adjoint, communication', 'lnb' ) => 'Damien Mousset',
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Les commissions', 'lnb' ) ),
	lnb_fonctions(
		array(
			__( 'Coordination sportive, libre', 'lnb' ) => 'Thierry Deleglise',
			__( 'Bande', 'lnb' ) => 'George Bezard',
			__( 'Cadre', 'lnb' ) => 'Jacques Bogo',
			__( '3 bandes et 5 quilles', 'lnb' ) => 'Bruno Roberge',
			__( 'Équipes', 'lnb' ) => 'Yann Fontaine',
			__( 'Championnat Pierre Lescaut', 'lnb' ) => 'Alain Durdek et Francis Pitois',
			__( 'Snooker', 'lnb' ) => 'Marc Boitard',
			__( 'Arbitrage', 'lnb' ) => 'Gilbert Bauder',
			__( 'Développement du billard', 'lnb' ) => 'Philippe Legrand',
			__( 'Site internet et informatique', 'lnb' ) => 'Cyril Garreau',
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Dans les départements', 'lnb' ) ),
	lnb_fonctions(
		array(
			__( 'Calvados, Manche et Orne', 'lnb' ) => 'Didier Lallemand',
			__( 'Eure', 'lnb' ) => 'Phi Bang Hong',
			__( 'Seine-Maritime', 'lnb' ) => 'François Champ',
			__( 'Seine-Maritime, formation des jeunes', 'lnb' ) => 'Sébastien Verel',
		)
	),
	lnb_boutons(
		array(
			lnb_url( 'contact' ) => __( 'Écrire à la ligue', 'lnb' ),
		)
	)
);
