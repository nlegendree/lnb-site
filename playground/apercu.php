<?php
/**
 * Aperçu seulement (chargé par playground/blueprint.json comme extension indispensable), jamais en production :
 * les images à la une restent sur le site actuel. Playground n'en garde que la fiche, et ce fichier donne leur
 * vraie adresse, sur https://billardnormandie.fr. Il demande aussi à LNB Core de montrer des exemples, marqués comme
 * inventés, là où la ligue doit encore donner un accès (publications Facebook, Google Drive, calendrier).
 *
 * @package LNB
 */

defined( 'ABSPATH' ) || exit;

const LNB_EXEMPLES = true;

const LNB_APERCU_ORIGINE = 'https://billardnormandie.fr/wp-content/uploads';

/**
 * Remplace le dossier des médias de l'aperçu par celui du site actuel.
 *
 * @param string $adresse Adresse d'un média.
 */
function lnb_apercu_adresse( string $adresse ): string {
	return str_replace( wp_get_upload_dir()['baseurl'], LNB_APERCU_ORIGINE, $adresse );
}

// Écran de connexion de l'aperçu : le compte de Playground, propre au navigateur de chacun.
add_filter( 'login_message', static fn( $message ) => $message . '<p class="message">Aperçu : identifiant <strong>admin</strong>, mot de passe <strong>password</strong>. Administration simplifiée : <strong>redaction</strong>, mot de passe <strong>redaction</strong>.</p>' );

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

/**
 * Crée des stages, des formateurs et des inscrits inventés, à des dates toujours à venir. Les noms de famille sont des
 * mots du billard, pour que personne ne s'y reconnaisse.
 */
function lnb_apercu_stages(): void {
	if ( ! function_exists( 'lnb_core_inscrire' ) || get_posts( array( 'post_type' => 'lnb_stage' ) ) ) {
		return;
	}
	$creer = static fn( string $type, string $nom, array $metas ): int => wp_insert_post(
		wp_slash(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'post_title'  => $nom,
				'meta_input'  => $metas,
			)
		)
	);
	$camille = $creer(
		'lnb_formateur',
		'Camille Rétro',
		array(
			'lnb_accroche' => 'Entraîneur diplômé, spécialiste du 3 bandes',
			'lnb_palmares' => "Finaliste du championnat des exemples\nDiplôme d’entraîneur inventé\nVingt ans de jeu en club",
			'lnb_texte'    => 'Camille aime les points simples bien joués. Ses stages alternent démonstration et pratique, avec une table pour deux.',
			'lnb_accord'   => '1',
		)
	);
	$sacha   = $creer(
		'lnb_formateur',
		'Sacha Coulé',
		array(
			'lnb_accroche' => 'Formateur des jeunes, joueur de libre',
			'lnb_palmares' => "Animateur de club imaginaire\nMédaille de l’exemple à la libre",
			'lnb_texte'    => 'Sacha commence toujours par la position et le regard.',
			'lnb_accord'   => '1',
		)
	);
	$clubs   = get_posts( array( 'post_type' => 'lnb_club', 'numberposts' => 6, 'orderby' => 'title', 'order' => 'ASC', 'fields' => 'ids' ) );
	$samedi  = static fn( int $semaines, int $jours = 0 ): string => ( new DateTimeImmutable( 'next saturday', wp_timezone() ) )->modify( "+$semaines weeks +$jours days" )->format( 'Y-m-d' );
	$noms    = array( 'Noé Masse', 'Louise Bricole', 'Jeanne Quille', 'Paul Finesse', 'Rose Tapis', 'Hugo Cadre', 'Inès Bande', 'Léon Craie', 'Zoé Mouche' );
	$stages  = array(
		array( 'Stage 3 bandes', 4, 1, 10, 6, array( $camille ), 'Joueurs classés', 'Samedi : les départs et les points naturels. Dimanche : le jeu de défense, puis des parties commentées.' ),
		array( 'Stage libre et cadre', 7, 0, 6, 8, array( $camille, $sacha ), 'Tous niveaux', 'Le rappel, le coulé, puis la série le long de la bande.' ),
		array( 'Découverte du carambole', 10, 0, 12, 0, array( $sacha ), 'Débutants et jeunes', 'Tenir sa queue, viser, toucher les deux billes. Le matériel est prêté.' ),
	);
	foreach ( $stages as $rang => [ $nom, $semaines, $duree, $places, $inscrits, $formateurs, $public, $texte ] ) {
		$id = $creer(
			'lnb_stage',
			$nom,
			array(
				'lnb_debut'      => $samedi( $semaines ),
				'lnb_fin'        => $duree ? $samedi( $semaines, $duree ) : '',
				'lnb_horaires'   => 'de 9 h 30 à 17 h',
				'lnb_club'       => (string) ( $clubs[ $rang ] ?? '' ),
				'lnb_places'     => (string) $places,
				'lnb_public'     => $public,
				'lnb_texte'      => $texte,
				'lnb_formateurs' => $formateurs,
				'lnb_etat'       => 'ouvert',
			)
		);
		foreach ( array_slice( $noms, 0, $inscrits ) as $n => $inscrit ) {
			lnb_core_inscrire( $id, $inscrit, 'exemple' . $n . '@example.invalid', (string) ( $clubs[ $n % max( 1, count( $clubs ) ) ] ?? 'aucun' ) );
		}
		lnb_core_suivre_stage( $id );
	}
}
