<?php
/**
 * Aperçu seulement (chargé par playground/blueprint.json comme extension indispensable), jamais en production :
 * les images à la une restent sur le site actuel. Playground n'en garde que la fiche, et ce fichier donne leur
 * vraie adresse, sur https://billardnormandie.fr.
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

const LNB_APERCU_ORIGINE = 'https://billardnormandie.fr/wp-content/uploads';

/**
 * Remplace le dossier des médias de l'aperçu par celui du site actuel.
 *
 * @param string $adresse Adresse d'un média.
 */
function lnb_apercu_adresse( string $adresse ): string {
	return str_replace( wp_get_upload_dir()['baseurl'], LNB_APERCU_ORIGINE, $adresse );
}

add_filter(
	'wp_get_attachment_url',
	static fn( $adresse, $id ) => get_post_meta( $id, '_lnb_distante', true ) ? lnb_apercu_adresse( $adresse ) : $adresse,
	10,
	2
);
add_filter(
	'wp_calculate_image_srcset',
	static function ( $sources, $taille, $src, $meta, $id ) {
		if ( is_array( $sources ) && get_post_meta( $id, '_lnb_distante', true ) ) {
			foreach ( $sources as &$source ) {
				$source['url'] = lnb_apercu_adresse( $source['url'] );
			}
		}
		return $sources;
	},
	10,
	5
);

/**
 * Crée les fiches des images de playground/images.json, avec leurs IDs, et les pose à la une des articles.
 *
 * @param string $fichier Chemin de images.json.
 */
function lnb_apercu_images( string $fichier ): void {
	foreach ( (array) json_decode( (string) file_get_contents( $fichier ), true ) as $image ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local.
		$id = $image['id'];
		if ( ! get_post( $id ) ) {
			wp_insert_post(
				array(
					'import_id'      => $id,
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'post_mime_type' => $image['type'],
					'post_title'     => 'image-' . $id,
				)
			);
			update_post_meta( $id, '_wp_attached_file', $image['fichier'] );
			update_post_meta( $id, '_lnb_distante', '1' );
			wp_update_attachment_metadata(
				$id,
				array(
					'width'  => $image['largeur'],
					'height' => $image['hauteur'],
					'file'   => $image['fichier'],
					'sizes'  => $image['tailles'],
				)
			);
		}
		update_post_meta( $image['article'], '_thumbnail_id', $id );
	}
}
