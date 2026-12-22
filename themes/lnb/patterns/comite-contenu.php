<?php
/**
 * Title: Comité directeur : contenu
 * Slug: lnb/comite-contenu
 * Categories: lnb
 * Description: Une carte par bénévole : photo, fonction, nom, sans coordonnées (planche S06).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.

echo lnb_section(
	lnb_titre( __( 'Bureau', 'lnb' ) ),
	lnb_membres(
		array(
			array( __( 'Président', 'lnb' ), 'Philippe Lebourgeois', __( 'trésorier par intérim, billards à poches', 'lnb' ), '2019/08/PLEBORGEOIS.jpg' ),
			array( __( 'Président adjoint', 'lnb' ), 'Cédric Legendre', __( 'jeunes et haut niveau, formation des adultes', 'lnb' ), '2022/12/cedric_legendre.png' ),
			array( __( 'Secrétaire', 'lnb' ), 'Jean-Claude Mary', '', '2020/09/JCM_150x150.jpg' ),
			array( __( 'Secrétaire adjoint', 'lnb' ), 'Théo Van Gasse', __( 'discipline', 'lnb' ), '2024/03/Théo-Van-Gasse-150x150.jpeg' ),
			array( __( 'Trésorier adjoint', 'lnb' ), 'Damien Mousset', __( 'communication', 'lnb' ), '2025/11/Damien-Mousset.jpg' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Commissions', 'lnb' ) ),
	lnb_membres(
		array(
			array( __( 'Carambole, coordinateur', 'lnb' ), 'Thierry Deleglise', __( 'responsable du libre', 'lnb' ), '2026/03/MS7A0221.jpg' ),
			array( __( 'Carambole, bande', 'lnb' ), 'George Bezard', '', '2024/03/Georges_mai_2022.jpg' ),
			array( __( 'Carambole, cadre', 'lnb' ), 'Jacques Bogo', '', '2023/07/Jacques-Bogo-150x150.jpg' ),
			array( __( 'Carambole, 3 bandes et 5 quilles', 'lnb' ), 'Bruno Roberge', '', '2022/08/Bruno-Roberge.jpg' ),
			array( __( 'Équipes', 'lnb' ), 'Yann Fontaine', '', '2022/08/Yann-Fontaine.jpg' ),
			array( __( 'Championnat Pierre Lescaut', 'lnb' ), 'Alain Durdek', '', '2026/03/MS7A0200.jpg' ),
			array( __( 'Championnat Pierre Lescaut', 'lnb' ), 'Francis Pitois', '', '2026/03/MS7A0192.jpg' ),
			array( __( 'Snooker', 'lnb' ), 'Marc Boitard', '', '2023/05/22770844_1542043479205430_747121231461750283_o-150x150.jpg' ),
			array( __( 'Arbitrage', 'lnb' ), 'Gilbert Bauder', '', '2019/08/GBAUDER.jpg' ),
			array( __( 'Développement du billard', 'lnb' ), 'Philippe Legrand', '', '2020/06/philippe-223x300.jpg' ),
			array( __( 'Billard au féminin', 'lnb' ), 'Marie-Pierre Pajon', '', '2024/09/MariePierrePajon-150x150.jpg' ),
			array( __( 'Site et informatique', 'lnb' ), 'Cyril Garreau', '', '2019/08/CGARRREAU.jpg' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Comités départementaux', 'lnb' ) ),
	lnb_membres(
		array(
			array( __( 'Calvados, Manche et Orne', 'lnb' ), 'Didier Lallemand', '', '2022/08/Didier-Lallemand.jpg' ),
			array( __( 'Eure', 'lnb' ), 'Phi Bang Hong', '', '2022/08/Hong-Phi-BANG.jpg' ),
			array( __( 'Eure, développement', 'lnb' ), 'Karine Devillard', '', '2024/09/Karine-Devillard-150x150.jpg' ),
			array( __( 'Seine-Maritime', 'lnb' ), 'François Champ', '', '2025/11/François-Champ-150x150.jpg' ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Formation', 'lnb' ) ),
	lnb_membres(
		array(
			array( __( 'Jeunes et haut niveau', 'lnb' ), 'Cédric Legendre', __( 'président adjoint', 'lnb' ), '2022/12/cedric_legendre.png' ),
			array( __( 'Jeunes, Eure', 'lnb' ), 'Hervé Famchon', '', '2024/09/Hervé-Famchon.jpg' ),
			array( __( 'Jeunes, Seine-Maritime', 'lnb' ), 'Sébastien Verel', '', '2024/09/Sébastien-Verel-150x150.jpg' ),
		)
	)
);
echo lnb_section(
	lnb_appel( __( 'Écrire à la ligue', 'lnb' ), __( 'Votre message arrive à la bonne personne.', 'lnb' ), lnb_url_contact( 'Vie de la ligue' ), __( 'Formulaire de contact', 'lnb' ), 'enveloppe' )
);
