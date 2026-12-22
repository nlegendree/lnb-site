<?php
/**
 * Publications de la page Facebook de la ligue, montrées parmi les actualités (actualites.php).
 *
 * Le site lit la page toutes les heures, avec un jeton de la page posé dans wp-config.php :
 * define( 'LNB_FACEBOOK_JETON', '…' ), créé par un administrateur de la page. Les photos sont recopiées sur le
 * site : le navigateur d'un internaute ne demande jamais rien à Facebook. Sans jeton, le
 * cadre officiel de Facebook montre les publications, après accord (comme sur le site du BCS).
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

const LNB_CORE_FACEBOOK_API = 'https://graph.facebook.com/v24.0/me/posts';

/**
 * Le site peut lire la page Facebook : le jeton est posé.
 */
function lnb_core_facebook_regle(): bool {
	return defined( 'LNB_FACEBOOK_JETON' ) && is_string( LNB_FACEBOOK_JETON ) && '' !== LNB_FACEBOOK_JETON;
}

/**
 * Relit les publications et les garde. Si Facebook ne répond pas, les précédentes restent.
 */
function lnb_core_facebook_relever(): void {
	if ( ! lnb_core_facebook_regle() ) {
		return;
	}
	$reponse = wp_remote_get(
		LNB_CORE_FACEBOOK_API . '?fields=id,message,created_time,permalink_url,full_picture&limit=25',
		array(
			'timeout' => 8,
			'headers' => array( 'Authorization' => 'Bearer ' . LNB_FACEBOOK_JETON ),
		)
	);
	$donnees = 200 === wp_remote_retrieve_response_code( $reponse ) ? json_decode( wp_remote_retrieve_body( $reponse ), true ) : null;
	if ( ! is_array( $donnees['data'] ?? null ) ) {
		return;
	}
	$publications = array();
	foreach ( $donnees['data'] as $p ) {
		$texte = trim( (string) ( $p['message'] ?? '' ) );
		$url   = (string) ( $p['permalink_url'] ?? '' );
		// Un simple changement de photo de profil n'a pas de texte : ce n'est pas une actualité.
		if ( '' === $texte || ! preg_match( '#^https://(www\.)?facebook\.com/#', $url ) ) {
			continue;
		}
		$publications[] = array(
			'date'  => substr( (string) ( $p['created_time'] ?? '' ), 0, 10 ),
			'texte' => $texte,
			'url'   => $url,
			'photo' => lnb_core_facebook_photo( (string) ( $p['id'] ?? '' ), (string) ( $p['full_picture'] ?? '' ) ),
		);
	}
	// Facebook n'envoie que les plus récentes : les plus anciennes déjà lues restent, pour garder l'ordre des dates.
	$debut  = $donnees['data'] ? substr( (string) ( end( $donnees['data'] )['created_time'] ?? '' ), 0, 10 ) : '';
	$gardes = array_filter(
		(array) get_option( 'lnb_facebook', array() ),
		static fn( array $p ): bool => $p['date'] < $debut && ! in_array( $p['url'], array_column( $publications, 'url' ), true )
	);
	update_option( 'lnb_facebook', array_slice( array_merge( $publications, $gardes ), 0, 300 ), false );
	lnb_core_noter_lecture( 'facebook' );
}
add_action( 'lnb_core_facebook', 'lnb_core_facebook_relever' );

/**
 * Recopie la photo d'une publication dans uploads/lnb-facebook/ ; rend son adresse sur le site, ou rien.
 *
 * @param string $id  ID de la publication.
 * @param string $url Adresse de la photo chez Facebook.
 */
function lnb_core_facebook_photo( string $id, string $url ): string {
	$dossier = wp_upload_dir();
	$nom     = 'lnb-facebook/' . sanitize_file_name( $id ) . '.jpg';
	if ( '' === $id || ! empty( $dossier['error'] ) ) {
		return '';
	}
	$chemin = $dossier['basedir'] . '/' . $nom;
	if ( ! file_exists( $chemin ) ) {
		$hote    = (string) wp_parse_url( $url, PHP_URL_HOST );
		$reponse = str_ends_with( $hote, '.fbcdn.net' ) ? wp_safe_remote_get( $url, array( 'timeout' => 8 ) ) : null;
		$image   = $reponse && 200 === wp_remote_retrieve_response_code( $reponse ) ? wp_remote_retrieve_body( $reponse ) : '';
		$taille  = '' === $image ? false : getimagesizefromstring( $image );
		if ( ! $taille || ! in_array( $taille[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP ), true ) || ! wp_mkdir_p( dirname( $chemin ) ) ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- dossier des médias, image vérifiée.
		if ( ! file_put_contents( $chemin, $image ) ) {
			return '';
		}
	}
	return $dossier['baseurl'] . '/' . $nom;
}

/**
 * Une lecture par heure, tant que le jeton est posé.
 */
function lnb_core_facebook_planifier(): void {
	$prevue = wp_next_scheduled( 'lnb_core_facebook' );
	if ( lnb_core_facebook_regle() && ! $prevue ) {
		wp_schedule_event( time(), 'hourly', 'lnb_core_facebook' );
	} elseif ( ! lnb_core_facebook_regle() && $prevue ) {
		wp_unschedule_hook( 'lnb_core_facebook' );
	}
}
add_action( 'init', 'lnb_core_facebook_planifier' );

/**
 * Publications gardées, de la plus récente à la plus ancienne ; vide sans jeton.
 *
 * @return array<int, array<string, string>>
 */
function lnb_core_facebook_publications(): array {
	return lnb_core_facebook_regle() ? array_values( (array) get_option( 'lnb_facebook', array() ) ) : array();
}

/**
 * Cadre officiel de Facebook (Page Plugin) : les publications de la page, à faire défiler. Il marche avec toute page
 * publique, sans jeton, et ne se charge qu'après accord (assets/js/service.js du thème, qui règle sa taille).
 */
function lnb_core_facebook_cadre(): string {
	$adresse = lnb_core_info( 'facebook' );
	if ( '' === $adresse ) {
		return '';
	}
	$src = add_query_arg(
		array(
			'href'                  => rawurlencode( $adresse ),
			'tabs'                  => 'timeline',
			'width'                 => '500',
			'height'                => '560',
			'small_header'          => 'true',
			'adapt_container_width' => 'true',
			'hide_cover'            => 'false',
			'show_facepile'         => 'false',
			'locale'                => 'fr_FR',
		),
		'https://www.facebook.com/plugins/page.php'
	);
	return '<div class="lnb-service lnb-service-facebook" data-lnb-service="facebook" data-lnb-src="' . esc_url( $src ) . '" data-lnb-titre="' . esc_attr__( 'Publications Facebook de la ligue', 'lnb-core' ) . '">'
		. '<div class="lnb-service-cadre" hidden><span class="lnb-publication-facebook" aria-hidden="true"></span><p>' . esc_html__( 'Les publications de la ligue viennent de Facebook, qui dépose des cookies.', 'lnb-core' ) . '</p>'
		. '<button type="button" class="wp-element-button">' . esc_html__( 'Afficher les publications', 'lnb-core' ) . '</button></div></div>';
}

/**
 * Publications inventées, pour la page Design system.
 *
 * @param string[] $dates Dates (AAAA-MM-JJ).
 * @return array<int, array<string, string|bool>>
 */
function lnb_core_facebook_exemples( array $dates ): array {
	$adresse = lnb_core_info( 'facebook' );
	return array_map(
		static fn( string $date ): array => array(
			'date'    => $date,
			'texte'   => __( 'Ici, le début du texte de la publication, tel que la ligue l’écrit sur sa page Facebook. Il est coupé après trois lignes, et la suite se lit sur Facebook.', 'lnb-core' ),
			'url'     => '' === $adresse ? '#exemple' : $adresse,
			'photo'   => '',
			'exemple' => true,
		),
		$dates
	);
}
