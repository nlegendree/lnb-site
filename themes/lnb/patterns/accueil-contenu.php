<?php
/**
 * Title: Accueil : contenu
 * Slug: lnb/accueil-contenu
 * Categories: lnb
 * Description: Bandeau, actualités Facebook, dates, documents, débuter et instances (planche S02).
 * Post Types: page
 * Block Types: core/post-content
 * Inserter: yes
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- blocs échappés par inc/composition.php.
?>
<!-- wp:group {"templateLock":"contentOnly","tagName":"section","className":"lnb-bandeau lnb-bandeau-accueil lnb-sur-photo","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<section class="wp-block-group lnb-bandeau lnb-bandeau-accueil lnb-sur-photo has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:group {"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading {"level":1,"className":"lnb-titre-long"} -->
<h1 class="wp-block-heading lnb-titre-long"><?php esc_html_e( 'Le billard en Normandie', 'lnb' ); ?></h1>
<!-- /wp:heading -->
<?php
echo lnb_texte( __( '22 clubs, des compétitions toute la saison.', 'lnb' ) );
echo lnb_boutons(
	array(
		lnb_url( 'clubs' )      => __( 'Trouver un club', 'lnb' ),
		lnb_url( 'calendrier' ) => __( 'Voir le calendrier', 'lnb' ),
	),
	array( 'lieu', 'calendrier' )
);
?>
</div>
<!-- /wp:group -->
<?php echo lnb_image( lnb_photo( 'joueuse-bernay' ), '', 'lnb-bandeau-photo' ); ?>
</div>
<!-- /wp:group --></section>
<!-- /wp:group -->
<?php
echo lnb_bloc( 'lnb/actualites', array( 'titre' => __( 'Actualités', 'lnb' ) ) );
echo lnb_bloc( 'lnb/mes-dates' );
echo lnb_bloc( 'lnb/prochaines-dates', array( 'titre' => __( 'Prochaines dates', 'lnb' ) ) );
echo lnb_bloc( 'lnb/documents-saison' );
echo lnb_bande(
	'photo',
	lnb_image( lnb_photo( 'eleve-saint-marcel' ), '', 'lnb-bandeau-photo' ),
	lnb_titre( __( 'Débuter en trois étapes', 'lnb' ) ),
	lnb_etapes(
		array(
			__( 'Choisir un club', 'lnb' )   => __( 'Il y en a sûrement un près de chez vous.', 'lnb' ),
			__( 'Venir essayer', 'lnb' )     => __( 'Le club vous accueille et vous prête une queue.', 'lnb' ),
			__( 'Prendre sa licence', 'lnb' ) => __( 'Le club s’en occupe avec vous.', 'lnb' ),
		)
	),
	lnb_boutons( array( lnb_url( 'clubs' ) => __( 'Trouver un club', 'lnb' ) ), array( 'lieu' ) )
);
echo lnb_bande( 'blanc', lnb_pour_debuter() );
echo lnb_bande( 'page', lnb_instances() );
