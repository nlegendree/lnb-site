<?php
/**
 * Title: Pied de page
 * Slug: lnb/pied-de-page
 * Categories: lnb
 * Description: Nom, liens du site et mentions. Zone fixe (planche S01).
 * Inserter: no
 * Block Types: core/template-part/footer
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

$lnb_colonnes = array(
	__( 'Jouer', 'lnb' )    => array(
		lnb_url( 'clubs' )      => __( 'Trouver un club', 'lnb' ),
		lnb_url( 'calendrier' ) => __( 'Calendrier', 'lnb' ),
		lnb_url( 'formation' )  => __( 'Formation', 'lnb' ),
		lnb_url( 'snooker' )    => __( 'Snooker', 'lnb' ),
	),
	__( 'La ligue', 'lnb' ) => array(
		lnb_url( 'presentation' ) => __( 'Présentation', 'lnb' ),
		lnb_url( 'comite' )       => __( 'Comité directeur', 'lnb' ),
		lnb_url( 'documents' )    => __( 'Documents', 'lnb' ),
		lnb_url( 'contact' )      => __( 'Contact', 'lnb' ),
	),
	__( 'Suivre', 'lnb' )   => array(
		lnb_url( 'actualites' ) => __( 'Actualités', 'lnb' ),
	),
);
$lnb_mentions = array(
	lnb_url( 'mentions' )            => __( 'Mentions légales', 'lnb' ),
	lnb_url( 'mentions' ) . '#donnees' => __( 'Données personnelles', 'lnb' ),
	lnb_url( 'cookies' )             => __( 'Politique de cookies', 'lnb' ),
	lnb_url( 'plan' )                => __( 'Plan du site', 'lnb' ),
);
// Une adresse qui n'est pas renseignée (Facebook, espace ligue) ne s'affiche pas.
$lnb_facebook = lnb_info( 'facebook' );
$lnb_espace   = lnb_adresse_espace();
?>
<!-- wp:group {"lock":{"move":true,"remove":true},"className":"lnb-pied","backgroundColor":"accent-1","textColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-pied has-base-color has-accent-1-background-color has-text-color has-background"><!-- wp:html -->
<div class="lnb-colonne">
	<div class="lnb-pied-haut">
		<div class="lnb-pied-nom">
			<p class="lnb-etroit"><?php esc_html_e( 'Ligue de Normandie de Billard', 'lnb' ); ?></p>
			<p><?php esc_html_e( 'Le billard en Normandie : clubs, compétitions et calendrier.', 'lnb' ); ?></p>
		</div>
		<?php foreach ( $lnb_colonnes as $lnb_titre => $lnb_liens ) : ?>
		<nav aria-label="<?php echo esc_attr( $lnb_titre ); ?>"<?php echo __( 'Suivre', 'lnb' ) === $lnb_titre ? ' class="lnb-pied-suivre"' : ''; ?>>
			<p class="lnb-etroit"><?php echo esc_html( $lnb_titre ); ?></p>
			<ul>
				<?php foreach ( $lnb_liens as $lnb_adresse => $lnb_libelle ) : ?>
				<li><a href="<?php echo esc_url( $lnb_adresse ); ?>"><?php echo esc_html( $lnb_libelle ); ?></a></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( __( 'Suivre', 'lnb' ) === $lnb_titre ) : ?>
			<ul class="lnb-pied-logos">
				<?php if ( '' !== $lnb_facebook ) : ?>
				<li><a class="lnb-pied-logo" href="<?php echo esc_url( $lnb_facebook ); ?>"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-facebook.svg' ) ); ?>" width="44" height="44" alt="<?php esc_attr_e( 'Page Facebook de la ligue', 'lnb' ); ?>"></a></li>
				<?php endif; ?>
				<li><a class="lnb-pied-logo" href="https://www.ffbillard.com/"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/logo-ffb.png' ) ); ?>" height="44" alt="<?php esc_attr_e( 'Fédération Française de Billard', 'lnb' ); ?>"></a></li>
			</ul>
			<?php endif; ?>
		</nav>
		<?php endforeach; ?>
	</div>
	<div class="lnb-pied-bas">
		<p>© <?php esc_html_e( 'Ligue de Normandie de Billard', 'lnb' ); ?></p>
		<ul>
			<?php foreach ( $lnb_mentions as $lnb_adresse => $lnb_libelle ) : ?>
			<li><a href="<?php echo esc_url( $lnb_adresse ); ?>"><?php echo esc_html( $lnb_libelle ); ?></a></li>
			<?php endforeach; ?>
			<li><a class="lnb-gerer-cookies" href="<?php echo esc_url( lnb_url( 'cookies' ) ); ?>"><?php esc_html_e( 'Gérer les cookies', 'lnb' ); ?></a></li>
			<?php if ( '' !== $lnb_espace ) : ?>
			<li><a class="lnb-pied-espace lnb-ico lnb-ico-cadenas" href="<?php echo esc_url( $lnb_espace ); ?>"><?php esc_html_e( 'Espace ligue', 'lnb' ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>
</div>
<!-- /wp:html --></div>
<!-- /wp:group -->
