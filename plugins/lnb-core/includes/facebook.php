<?php
/**
 * Actualités : les dernières publications de la page Facebook de la ligue.
 *
 * Le site lit la page toutes les heures, avec un jeton de la page posé dans wp-config.php :
 * define( 'LNB_FACEBOOK_JETON', '…' ), créé par un administrateur de la page. Les photos sont recopiées sur le
 * site : le navigateur d'un internaute ne demande jamais rien à Facebook. Sans jeton, il reste le bouton « Suivre
 * la ligue sur Facebook ».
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
		LNB_CORE_FACEBOOK_API . '?fields=id,message,created_time,permalink_url,full_picture&limit=12',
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
	update_option( 'lnb_facebook', $publications, false );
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
 * Publications inventées, pour l'aperçu et la page Design system.
 *
 * @return array<int, array<string, string>>
 */
function lnb_core_facebook_exemples(): array {
	$adresse = lnb_core_info( 'facebook' );
	return array_map(
		static fn( int $jours ): array => array(
			'date'  => wp_date( 'Y-m-d', time() - $jours * DAY_IN_SECONDS ),
			'texte' => __( 'Ici, le début du texte de la publication, tel que la ligue l’écrit sur sa page Facebook. Il est coupé après trois lignes, et la suite se lit sur Facebook.', 'lnb-core' ),
			'url'   => '' === $adresse ? '#exemple' : $adresse,
			'photo' => '',
		),
		array( 2, 9, 16 )
	);
}

/**
 * Bloc « Actualités Facebook » : trois cartes sur l'accueil, douze au plus sur la page Actualités.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_facebook( array $attributs ): string {
	$exemple      = $attributs['exemple'] || ( lnb_core_exemples() && ! lnb_core_facebook_regle() );
	$publications = $exemple ? lnb_core_facebook_exemples() : ( lnb_core_facebook_regle() ? (array) get_option( 'lnb_facebook', array() ) : array() );
	$page         = lnb_core_info( 'facebook' );
	$cartes       = '';
	foreach ( array_slice( $publications, 0, max( 1, (int) $attributs['nombre'] ) ) as $p ) {
		$photo   = '' === $p['photo'] ? ( $exemple ? '<span class="lnb-photo-vide">' . esc_html__( 'Photo de la publication', 'lnb-core' ) . '</span>' : '' ) : '<img src="' . esc_url( $p['photo'] ) . '" alt="" loading="lazy" decoding="async">';
		$cartes .= sprintf(
			'<li><a class="lnb-publication" href="%1$s" target="_blank" rel="noopener">%2$s<span class="lnb-publication-corps"><time datetime="%3$s">%4$s</time><span class="lnb-publication-texte">%5$s</span><span class="lnb-publication-suite">%6$s%7$s</span></span></a></li>',
			esc_url( $p['url'] ),
			$photo,
			esc_attr( $p['date'] ),
			esc_html( wp_date( 'j F Y', (int) strtotime( $p['date'] . ' 12:00 UTC' ) ) ),
			esc_html( wp_trim_words( $p['texte'], 45 ) ),
			esc_html__( 'Lire la suite sur Facebook', 'lnb-core' ),
			lnb_core_icone( 'sortie', 18 )
		);
	}
	$suivre = '' === $page ? '' : lnb_core_bouton( $page, __( 'Suivre la ligue sur Facebook', 'lnb-core' ), false, '', 'lnb-bouton-facebook' );
	$toutes = is_home() ? '' : lnb_core_url_page( (int) get_option( 'page_for_posts' ) );
	if ( '' === $cartes && '' === $suivre && '' === $toutes ) {
		return '';
	}
	return lnb_core_bande(
		'wp-block-lnb-facebook',
		'page',
		(string) $attributs['titre'],
		$suivre,
		( $exemple && '' !== $cartes ? lnb_core_mention_exemple() : '' )
			. ( '' === $cartes ? '' : '<ul class="lnb-publications lnb-carrousel">' . $cartes . '</ul>' )
			. ( '' === $toutes ? '' : '<div class="wp-block-buttons lnb-apres">' . lnb_core_bouton( $toutes, __( 'Toutes les actualités', 'lnb-core' ), '' !== $cartes ) . '</div>' )
	);
}
