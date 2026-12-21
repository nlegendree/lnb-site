<?php
/**
 * Title: Accueil : contenu
 * Slug: lnb/accueil-contenu
 * Categories: lnb
 * Description: Bandeau, prochaines dates, entrées principales et dernières actualités. Provisoire (maquette S01).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.
?>
<!-- wp:group {"templateLock":"contentOnly","tagName":"section","className":"lnb-bandeau lnb-bandeau-accueil","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<section class="wp-block-group lnb-bandeau lnb-bandeau-accueil has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Le billard en Normandie', 'lnb' ); ?></h1>
<!-- /wp:heading -->
<?php
echo lnb_texte( __( '22 clubs pour jouer au carambole, au snooker et aux billards à poches.', 'lnb' ) );
echo lnb_boutons(
	array(
		lnb_url( 'clubs' )      => __( 'Trouver un club', 'lnb' ),
		lnb_url( 'calendrier' ) => __( 'Voir le calendrier', 'lnb' ),
	)
);
?>
</div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<!-- wp:group {"className":"lnb-colonne lnb-contenu","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne lnb-contenu">
<?php
echo lnb_bloc(
	'lnb/prochaines-dates',
	array(
		'titre'  => __( 'Prochaines dates', 'lnb' ),
		'nombre' => 5,
	)
);
echo lnb_section(
	lnb_titre( __( 'Disciplines', 'lnb' ) ),
	lnb_cartes(
		array(
			array( __( 'Carambole', 'lnb' ), __( 'Libre, cadre, bande, 3 bandes, 5 quilles, 4 billes.', 'lnb' ), lnb_url( 'carambole' ) ),
			array( __( 'Snooker', 'lnb' ), __( 'Tournois, scores et classements sur CueScore.', 'lnb' ), lnb_url( 'snooker' ) ),
			array( __( 'Billards à poches', 'lnb' ), __( 'Blackball et billard américain.', 'lnb' ), lnb_url( 'poches' ) ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Actualités', 'lnb' ) ),
	lnb_bloc( 'pattern', array( 'slug' => 'lnb/dernieres-actualites' ) ),
	lnb_boutons( array( lnb_url( 'actualites' ) => __( 'Toutes les actualités', 'lnb' ) ) )
);
echo lnb_section(
	lnb_titre( __( 'Pour les clubs', 'lnb' ) ),
	lnb_cartes(
		array(
			array( __( 'Documents', 'lnb' ), __( 'Assemblées, statuts et défraiements.', 'lnb' ), lnb_url( 'documents' ) ),
			array( __( 'Aide aux clubs', 'lnb' ), __( 'Projets, animations et trésorerie.', 'lnb' ), lnb_url( 'aide' ) ),
			array( __( 'Formation', 'lnb' ), __( 'Stages, arbitrage et encadrement.', 'lnb' ), lnb_url( 'formation' ) ),
		)
	)
);
echo lnb_section(
	lnb_titre( __( 'Débuter en trois étapes', 'lnb' ) ),
	lnb_etapes(
		array(
			__( 'Choisir un club', 'lnb' )   => __( 'Il y en a sûrement un près de chez vous.', 'lnb' ),
			__( 'Venir essayer', 'lnb' )     => __( 'Le club vous accueille et vous prête une queue.', 'lnb' ),
			__( 'Prendre sa licence', 'lnb' ) => __( 'Le club s’en occupe avec vous.', 'lnb' ),
		)
	),
	lnb_boutons( array( lnb_url( 'clubs' ) => __( 'Trouver un club', 'lnb' ) ) )
);
?>
</div>
<!-- /wp:group -->
