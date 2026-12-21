<?php
/**
 * Title: Pied de page
 * Slug: lnb/pied-de-page
 * Categories: lnb
 * Description: Nom, liens du site et mentions. Zone fixe, provisoire (maquette S01).
 * Inserter: no
 * Block Types: core/template-part/footer
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

$lnb_colonnes = array(
	__( 'Jouer', 'lnb' )    => array(
		lnb_url( 'clubs' )      => __( 'Trouver un club', 'lnb' ),
		lnb_url( 'calendrier' ) => __( 'Calendrier carambole', 'lnb' ),
		lnb_url( 'snooker' )    => __( 'Calendrier snooker', 'lnb' ),
		lnb_url( 'formation' )  => __( 'Formation', 'lnb' ),
	),
	__( 'La ligue', 'lnb' ) => array(
		lnb_url( 'presentation' ) => __( 'Présentation', 'lnb' ),
		lnb_url( 'comite' )       => __( 'Comité directeur', 'lnb' ),
		lnb_url( 'documents' )    => __( 'Documents', 'lnb' ),
		lnb_url( 'aide' )         => __( 'Aide aux clubs', 'lnb' ),
		lnb_url( 'contact' )      => __( 'Contact', 'lnb' ),
	),
	__( 'Suivre', 'lnb' )   => array(
		lnb_url( 'actualites' )      => __( 'Actualités', 'lnb' ),
		lnb_info( 'facebook' )       => __( 'Facebook', 'lnb' ),
		'https://www.ffbillard.com/' => __( 'Fédération Française de Billard', 'lnb' ),
	),
);
$lnb_mentions = array(
	lnb_url( 'mentions' )           => __( 'Mentions légales', 'lnb' ),
	lnb_url( 'cookies' )            => __( 'Cookies', 'lnb' ),
	lnb_url( 'plan' )               => __( 'Plan du site', 'lnb' ),
	lnb_info( 'adresse_commission' ) => __( 'Espace ligue', 'lnb' ),
);
// Une adresse qui n'est pas renseignée (Facebook, espace ligue) ne s'affiche pas.
unset( $lnb_mentions[''], $lnb_colonnes[ __( 'Suivre', 'lnb' ) ][''] );
?>
<!-- wp:group {"lock":{"move":true,"remove":true},"className":"lnb-pied","backgroundColor":"accent-1","textColor":"base","layout":{"type":"default"}} -->
<div class="wp-block-group lnb-pied has-base-color has-accent-1-background-color has-text-color has-background"><!-- wp:html -->
<div class="lnb-colonne">
	<div class="lnb-pied-haut">
		<div class="lnb-pied-nom">
			<p class="lnb-etroit"><?php esc_html_e( 'Ligue de Normandie de Billard', 'lnb' ); ?></p>
			<p><?php esc_html_e( 'Le billard en Normandie : carambole, snooker et billards à poches.', 'lnb' ); ?></p>
		</div>
		<div class="lnb-pied-colonnes">
			<?php foreach ( $lnb_colonnes as $lnb_titre => $lnb_liens ) : ?>
			<nav aria-label="<?php echo esc_attr( $lnb_titre ); ?>">
				<p class="lnb-etroit"><?php echo esc_html( $lnb_titre ); ?></p>
				<ul>
					<?php foreach ( $lnb_liens as $lnb_adresse => $lnb_libelle ) : ?>
					<li><a href="<?php echo esc_url( $lnb_adresse ); ?>"><?php echo esc_html( $lnb_libelle ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
			<?php endforeach; ?>
		</div>
	</div>
	<div class="lnb-pied-bas">
		<p>© <?php esc_html_e( 'Ligue de Normandie de Billard', 'lnb' ); ?></p>
		<ul>
			<?php foreach ( $lnb_mentions as $lnb_adresse => $lnb_libelle ) : ?>
			<li><a href="<?php echo esc_url( $lnb_adresse ); ?>"><?php echo esc_html( $lnb_libelle ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>
<!-- /wp:html --></div>
<!-- /wp:group -->
