<?php
/**
 * Title: En-tête du site
 * Slug: lnb/entete
 * Categories: lnb
 * Description: Logo, nom, menu et bouton « Trouver un club ». Zone fixe, provisoire (maquette S01).
 * Inserter: no
 * Block Types: core/template-part/header
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"lock":{"move":true,"remove":true},"className":"lnb-entete","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-entete has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:group {"className":"lnb-colonne","style":{"spacing":{"blockGap":"24px"}},"layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group lnb-colonne"><!-- wp:group {"className":"lnb-marque","style":{"spacing":{"blockGap":"16px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
<div class="wp-block-group lnb-marque"><!-- wp:image {"width":"64px","height":"48px","scale":"contain","sizeSlug":"full","linkDestination":"none","lightbox":{"enabled":false}} -->
<figure class="wp-block-image size-full is-resized"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-lnb.png' ) ); ?>" alt="" style="object-fit:contain;width:64px;height:48px"/></figure>
<!-- /wp:image -->
<!-- wp:site-title {"level":0} /--></div>
<!-- /wp:group -->
<!-- wp:navigation {"overlayMenu":"always","overlayBackgroundColor":"bandeau","overlayTextColor":"accent-3","className":"lnb-menu","ariaLabel":"<?php echo esc_attr__( 'Navigation principale', 'lnb' ); ?>","layout":{"type":"flex","justifyContent":"right","flexWrap":"nowrap"}} -->
<?php
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- balisage de blocs, échappé au rendu.
echo lnb_lien_menu( 'accueil', __( 'Accueil', 'lnb' ) );
echo lnb_lien_menu(
	'calendrier',
	__( 'Calendrier', 'lnb' ),
	array(
		'calendrier' => __( 'Carambole', 'lnb' ),
		'snooker'    => __( 'Snooker', 'lnb' ),
	)
);
echo lnb_lien_menu(
	'carambole',
	__( 'Disciplines', 'lnb' ),
	array(
		'carambole' => __( 'Carambole', 'lnb' ),
		'snooker'   => __( 'Snooker', 'lnb' ),
		'poches'    => __( 'Billards à poches', 'lnb' ),
	)
);
echo lnb_lien_menu( 'clubs', __( 'Clubs', 'lnb' ) );
echo lnb_lien_menu( 'formation', __( 'Formation', 'lnb' ) );
echo lnb_lien_menu(
	'ligue',
	__( 'La ligue', 'lnb' ),
	array(
		'presentation' => __( 'Présentation', 'lnb' ),
		'comite'       => __( 'Comité directeur', 'lnb' ),
		'documents'    => __( 'Documents', 'lnb' ),
		'aide'         => __( 'Aide aux clubs', 'lnb' ),
		'contact'      => __( 'Contact', 'lnb' ),
	)
);
echo lnb_lien_menu( 'actualites', __( 'Actualités', 'lnb' ) );
// phpcs:enable
?>
<!-- /wp:navigation -->
<!-- wp:buttons {"className":"lnb-entete-bouton"} -->
<div class="wp-block-buttons lnb-entete-bouton"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( lnb_url( 'clubs' ) ); ?>"><?php esc_html_e( 'Trouver un club', 'lnb' ); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
