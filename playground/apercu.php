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

/**
 * Calendrier inventé de l'aperçu, autour d'aujourd'hui : clubs de la ligue, mais dates, tours et joueurs imaginés. Même
 * format que les données envoyées par l'outil de la commission.
 *
 * @return array<string, mixed>
 */
function lnb_apercu_calendrier(): array {
	$an      = (int) wp_date( 'Y' ) - ( (int) wp_date( 'n' ) < 8 ? 1 : 0 );
	$clubs   = array();
	$comites = array(
		'Seine-Maritime'       => array( 'Dieppe', 'Le Havre', 'Rouen', 'Sotteville' ),
		'Eure'                 => array( 'Bernay', 'Evreux', 'La Saussaye' ),
		'Calvados-Manche-Orne' => array( 'Argences', 'Caen', 'Cherbourg' ),
	);
	foreach ( $comites as $comite => $villes ) {
		foreach ( $villes as $ville ) {
			$clubs[] = array(
				'id'        => 'club-' . sanitize_title( $ville ),
				'name'      => $ville,
				'committee' => $comite,
			);
		}
	}
	$joueurs = array();
	foreach ( array( 'BANDE', 'BILLE', 'BOULARD', 'CADRE', 'CARAMBOLE', 'COULÉ', 'CRAIE', 'FLÈCHE', 'MASSÉ', 'MOUCHE', 'PIQUÉ', 'PROCÉDÉ', 'QUEUE', 'QUILLE', 'RÉTRO', 'SÉRIE', 'TAPIS', 'TRIANGLE' ) as $rang => $nom ) {
		$prenom    = array( 'Alix', 'Camille', 'Claude', 'Dominique', 'Maxence', 'Sacha' )[ $rang % 6 ];
		$joueurs[] = array(
			'id'       => 'joueur-' . sanitize_title( $nom . ' ' . $prenom ),
			'name'     => $nom . ' ' . $prenom,
			'club'     => $clubs[ $rang * 3 % count( $clubs ) ]['name'],
			'fixtures' => array(),
			'official' => array(),
		);
	}
	// Mode, catégories, première semaine de la saison (à partir du premier dimanche d'octobre).
	$competitions = array(
		array( 'Libre', array( 'N3', 'R1', 'R2', 'R3' ), 0 ),
		array( 'Cadre', array( 'N3', 'R1' ), 1 ),
		array( 'Bande', array( 'N3', 'R1', 'R2' ), 2 ),
		array( '3 Bandes', array( 'N2', 'N3', 'R1', 'R2' ), 3 ),
		array( '4 Billes', array( 'R1', 'R2' ), 4 ),
		array( '5 Quilles', array( 'R1' ), 1 ),
	);
	$dimanche = (int) strtotime( 'first sunday of october ' . $an . ' 12:00 UTC' );
	$jour     = static fn( int $semaine, int $decalage = 0 ): string => gmdate( 'Y-m-d', $dimanche + ( $semaine * 7 + $decalage ) * DAY_IN_SECONDS );
	$dates    = array();
	$engages  = array();
	$tirage   = 0;
	$ajouter  = static function ( array $date ) use ( &$dates ): int {
		$dates[] = $date + array(
			'kind'        => 'I',
			'title'       => implode( ', ', array_filter( array( $date['category'], $date['phase'], in_array( $date['committee'] ?? 'Ligue', array( '', 'Ligue' ), true ) ? '' : $date['committee'] ) ) ),
			'level'       => 'Ligue',
			'competition' => '',
			'committee'   => 'Ligue',
			'pools'       => array(),
			'tables'      => 0,
			'table_size'  => '',
			'open'        => true,
			'teams'       => array(),
			'team_count'  => 0,
		);
		return count( $dates ) - 1;
	};
	foreach ( $competitions as [ $mode, $categories, $debut ] ) {
		foreach ( $categories as $c => $categorie ) {
			$nom             = strtoupper( $mode ) . ' ' . $categorie;
			$engages[ $nom ] = array_values( array_filter( array_keys( $joueurs ), static fn( int $j ): bool => 0 === ( $j + $c + $debut ) % 3 ) );
			foreach ( array( 'Tour 1', 'Tour 2', 'Tour 3', 'Finale de ligue' ) as $t => $phase ) {
				$finale  = 3 === $t;
				$semaine = $debut + $c + $t * 6;
				$combien = $finale || $c > 1 ? 1 : 2;
				for ( $n = 0; $n < $combien; $n++ ) {
					$rang = $ajouter(
						array(
							'start'       => $jour( $semaine, $finale ? -1 : 0 ),
							'end'         => $jour( $semaine ),
							'mode'        => $mode,
							'category'    => $categorie,
							'phase'       => $phase,
							'competition' => $nom,
							'host'        => $clubs[ $tirage++ * 7 % count( $clubs ) ]['name'],
							'pools'       => $finale ? array( 6 ) : array( 3 ),
							'tables'      => 2,
							'table_size'  => str_starts_with( $categorie, 'N' ) ? '3,10 m' : '2,80 m',
							'open'        => ! $finale,
						)
					);
					foreach ( $finale ? array() : $engages[ $nom ] as $j ) {
						$joueurs[ $j ]['fixtures'][] = $rang;
					}
				}
			}
		}
	}
	foreach ( array( 'N1', 'N1', 'N1' ) as $n => $categorie ) {
		$ajouter(
			array(
				'start'     => $jour( 5 + 7 * $n, -1 ),
				'end'       => $jour( 5 + 7 * $n ),
				'mode'      => array( 'Libre', 'Cadre', 'Bande' )[ $n ],
				'category'  => $categorie,
				'phase'     => 'Journée ' . ( $n + 1 ),
				'host'      => $clubs[ $n * 3 ]['name'],
				'pools'     => array( 4 ),
				'level'     => 'Zone Nord-Ouest',
				'committee' => '',
			)
		);
	}
	for ( $n = 0; $n < 6; $n++ ) {
		$ajouter(
			array(
				'start'      => $jour( 1 + 4 * $n, -1 ),
				'end'        => $jour( 1 + 4 * $n, -1 ),
				'kind'       => 'E',
				'mode'       => '3 Bandes',
				'category'   => 'F3',
				'phase'      => 'Journée ' . ( $n + 1 ),
				'title'      => 'Équipes F3, Journée ' . ( $n + 1 ),
				'host'       => $clubs[ $n ]['name'],
				'teams'      => array_column( array_slice( $clubs, $n, 3 ), 'name' ),
				'team_count' => 3,
			)
		);
	}
	$debuts = array_column( $dates, 'start' );
	$ordre  = array_keys( $dates );
	array_multisort( $debuts, $ordre, $dates );
	$place = array_flip( $ordre );
	foreach ( $joueurs as &$joueur ) {
		$joueur['fixtures'] = array_map( static fn( int $r ): int => $place[ $r ], $joueur['fixtures'] );
		sort( $joueur['fixtures'] );
	}
	unset( $joueur );
	$officielles = array();
	foreach ( array( array( 6, 'FFB', '3 Bandes', 'Tournoi national d’exemple', 'Paris' ), array( 15, 'CEB', 'Libre', 'Coupe d’Europe d’exemple', 'Bruxelles' ), array( 24, 'UMB', '3 Bandes', 'Coupe du monde d’exemple', 'Porto' ) ) as [ $semaine, $niveau, $mode, $nom, $lieu ] ) {
		$officielles[] = array(
			'name'  => $nom,
			'place' => $lieu,
			'start' => $jour( $semaine, -4 ),
			'end'   => $jour( $semaine ),
			'level' => $niveau,
			'mode'  => $mode,
		);
	}
	// Un tour déplacé cette semaine : le premier à venir.
	$avenir = array_keys( array_filter( $dates, static fn( array $d ): bool => $d['start'] > wp_date( 'Y-m-d' ) ) );
	$bouge  = $dates[ $avenir[0] ?? 0 ];
	return array(
		'season'       => $an . '-' . ( $an + 1 ),
		'zone'         => 'Zone Nord-Ouest',
		'published_at' => wp_date( 'c', time() - DAY_IN_SECONDS ),
		'fixtures'     => $dates,
		'official'     => $officielles,
		'clubs'        => $clubs,
		'players'      => $joueurs,
		'entrants'     => $engages,
		'changes'      => array(
			array(
				'title'    => $bouge['mode'] . ' ' . $bouge['title'],
				'was'      => 'une semaine plus tôt',
				'now'      => lnb_core_jour( $bouge['start'], $bouge['end'] ),
				'place'    => $bouge['host'],
				'on'       => wp_date( 'c', time() - DAY_IN_SECONDS ),
				'fixtures' => array( $avenir[0] ?? 0 ),
				'clubs'    => array( 'club-' . sanitize_title( $bouge['host'] ) ),
			),
		),
	);
}
add_filter( 'lnb_core_calendrier_exemple', 'lnb_apercu_calendrier' );
