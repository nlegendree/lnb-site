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
	lnb_titre( __( 'Boutons avec une icône', 'lnb' ) ),
	lnb_boutons(
		array(
			'#lieu'       => __( 'Trouver un club', 'lnb' ),
			'#calendrier' => __( 'Voir le calendrier', 'lnb' ),
			'#enveloppe'  => __( 'Écrire', 'lnb' ),
		),
		array( 'lieu', 'calendrier', 'enveloppe' )
	)
);
echo lnb_section(
	lnb_titre( __( 'Étapes, en carrousel sur téléphone', 'lnb' ) ),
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
echo lnb_section( lnb_titre( __( 'Liens avec une phrase, en deux colonnes', 'lnb' ) ), lnb_pour_debuter() );
echo lnb_section(
	lnb_titre( __( 'Membres du comité', 'lnb' ) ),
	lnb_membres(
		array(
			array( __( 'Fonction', 'lnb' ), __( 'Prénom Nom', 'lnb' ), __( 'autre fonction', 'lnb' ) ),
			array( __( 'Autre fonction', 'lnb' ), __( 'Prénom Nom', 'lnb' ) ),
		)
	)
);
echo lnb_section( lnb_instances() );
echo lnb_section(
	lnb_titre( __( 'Cadre avec une action', 'lnb' ) ),
	lnb_appel( __( 'Écrire à la ligue', 'lnb' ), __( 'Votre message arrive à la bonne personne.', 'lnb' ), lnb_url_contact( 'Vie de la ligue' ), __( 'Formulaire de contact', 'lnb' ), 'enveloppe' )
);
echo lnb_section( lnb_bloc( 'lnb/mes-dates' ) );
echo lnb_section(
	lnb_bloc(
		'lnb/actualites',
		array(
			'titre'   => __( 'Actualités : publication Facebook', 'lnb' ),
			'exemple' => true,
		)
	)
);
echo lnb_section( lnb_bloc( 'lnb/actualites', array( 'titre' => __( 'Actualités : publications et articles', 'lnb' ) ) ) );
echo lnb_section(
	lnb_bloc(
		'lnb/prochaines-dates',
		array(
			'titre'   => __( 'Dates', 'lnb' ),
			'exemple' => true,
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Stages, formateur et inscrits', 'lnb' ) ),
	lnb_bloc( 'lnb/stages', array( 'exemple' => true ) )
);
echo lnb_section(
	lnb_titre( __( 'Choix entre deux vues', 'lnb' ) ),
	'<!-- wp:html --><div class="lnb-choix"><a href="#carambole" aria-current="page">' . esc_html__( 'Carambole', 'lnb' ) . '</a><a href="#snooker">' . esc_html__( 'Snooker', 'lnb' ) . '</a></div><!-- /wp:html -->'
);
if ( function_exists( 'lnb_core_choix_multiple' ) ) {
	echo lnb_section(
		lnb_titre( __( 'Calendrier : onglets', 'lnb' ) ),
		'<!-- wp:html -->' . lnb_core_calendrier_onglets( 'saison' ) . '<!-- /wp:html -->'
	);
	echo lnb_section(
		lnb_titre( __( 'Calendrier : s’abonner', 'lnb' ) ),
		'<!-- wp:html --><div class="lnb-choix-bande">' . lnb_core_calendrier_abonnement( 'saison', array() ) . '</div><!-- /wp:html -->'
	);
	echo lnb_section(
		lnb_titre( __( 'Calendrier : se déplacer dans la page', 'lnb' ) ),
		'<!-- wp:html --><div class="wp-block-buttons">' . lnb_core_bouton( '#prochain-week-end', __( 'Prochain week-end', 'lnb' ), true, 'bas' ) . '<a class="lnb-haut" href="#top">' . lnb_core_icone( 'haut' ) . '<span>' . esc_html__( 'Haut de page', 'lnb' ) . '</span></a></div><!-- /wp:html -->'
	);
	echo lnb_section(
		lnb_titre( __( 'Quelques choix côte à côte', 'lnb' ) ),
		'<!-- wp:html --><form>' . lnb_core_segments(
			'exemple-format',
			__( 'Individuel ou par équipes', 'lnb' ),
			array(
				''  => __( 'Tout', 'lnb' ),
				'i' => __( 'Individuel', 'lnb' ),
				'e' => __( 'Par équipes', 'lnb' ),
			),
			''
		) . '</form><!-- /wp:html -->'
	);
	echo lnb_section(
		lnb_titre( __( 'Liste à cocher', 'lnb' ) ),
		lnb_texte( __( 'Fermée, elle résume le choix. Rien ne change avant « Afficher ».', 'lnb' ) ),
		'<!-- wp:html --><form class="lnb-filtres">' . lnb_core_choix_multiple(
			'exemple',
			__( 'Mode de jeu', 'lnb' ),
			__( 'Tous les modes', 'lnb' ),
			__( 'modes', 'lnb' ),
			array(
				'libre'    => 'Libre',
				'cadre'    => 'Cadre',
				'3-bandes' => '3 Bandes',
			),
			array( 'libre', 'cadre' )
		) . '</form><!-- /wp:html -->'
	);
	echo lnb_section(
		lnb_titre( __( 'Calendrier : prochaine date', 'lnb' ) ),
		'<!-- wp:html --><section class="lnb-prochaine"><h2>' . esc_html__( 'Prochaine date de NOM Prénom', 'lnb' ) . '</h2><p class="lnb-prochaine-jour">' . esc_html__( 'Sam. 9 janv.', 'lnb' ) . '</p><div><a href="#prochaine">' . esc_html__( 'Libre R2, Tour 2', 'lnb' ) . '</a><span>' . esc_html__( 'à Ville du club, 2 poules de 4', 'lnb' ) . '</span></div></section><!-- /wp:html -->'
	);
}
echo lnb_section(
	lnb_titre( __( 'Documents', 'lnb' ) ),
	lnb_bloc( 'lnb/documents', array( 'exemple' => true ) )
);
echo lnb_bande(
	'photo',
	lnb_image( lnb_photo( 'eleve-saint-marcel' ), '', 'lnb-bandeau-photo' ),
	lnb_titre( __( 'Texte sur une photo', 'lnb' ) ),
	lnb_texte( __( 'Un voile marine garde le texte lisible.', 'lnb' ) )
);
echo lnb_section(
	lnb_titre( __( 'Fenêtre de cookies', 'lnb' ) ),
	lnb_texte( __( 'Elle s’ouvre à la première visite. Refuser et accepter ont le même poids.', 'lnb' ) ),
	'<!-- wp:html --><div class="wp-block-button"><a class="lnb-gerer-cookies wp-block-button__link wp-element-button" href="#cookies" role="button">' . esc_html__( 'Ouvrir la fenêtre', 'lnb' ) . '</a></div><ul class="lnb-cookies-etat" hidden></ul><!-- /wp:html -->'
);
echo lnb_section(
	lnb_titre( __( 'Contenu d’un autre site, avant accord', 'lnb' ) ),
	lnb_service( 'google-plans', 'https://maps.google.com/maps?q=Billard%20Club%20Maromme&output=embed', __( 'Plan : Maromme', 'lnb' ) )
);
