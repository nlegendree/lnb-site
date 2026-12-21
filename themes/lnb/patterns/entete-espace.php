<?php
/**
 * Title: En-tête de l'espace ligue
 * Slug: lnb/entete-espace
 * Categories: lnb
 * Description: Logo, « Espace ligue » et le menu du compte. Zone fixe (planche S09).
 * Inserter: no
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;
?>
<!-- wp:group {"lock":{"move":true,"remove":true},"className":"lnb-entete lnb-entete-espace","backgroundColor":"bandeau","textColor":"accent-3","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-entete lnb-entete-espace has-accent-3-color has-bandeau-background-color has-text-color has-background"><!-- wp:html -->
<div class="lnb-colonne">
	<a class="lnb-marque" href="<?php echo esc_url( home_url( '/espace-ligue/' ) ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-lnb.png' ) ); ?>" alt="">
		<span><strong class="lnb-ordinateur"><?php esc_html_e( 'Ligue de Normandie de Billard', 'lnb' ); ?></strong><span><?php esc_html_e( 'Espace ligue', 'lnb' ); ?></span></span></a>
	<details class="lnb-compte">
		<summary><?php esc_html_e( 'Compte', 'lnb' ); ?></summary>
		<ul>
			<li><a href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>"><?php esc_html_e( 'Mon compte', 'lnb' ); ?></a></li>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Voir le site', 'lnb' ); ?></a></li>
			<li><a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Se déconnecter', 'lnb' ); ?></a></li>
		</ul>
	</details>
</div>
<!-- /wp:html --></div>
<!-- /wp:group -->
