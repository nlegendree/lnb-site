<?php
/**
 * Blocs de la ligue, rendus par le serveur (planches S02 à S07). Le rendu de chacun est avec ses données : clubs.php,
 * calendrier.php, documents.php, actualites.php, stages.php. Balisage nu et classes lnb- : la mise en forme est dans le thème.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Blocs : nom => titre, description, attributs, rendu.
 *
 * @return array<string, array<string, mixed>>
 */
function lnb_core_blocs(): array {
	$texte   = static fn( string $defaut = '' ): array => array(
		'type'    => 'string',
		'default' => $defaut,
	);
	$nombre  = static fn( int $defaut ): array => array(
		'type'    => 'integer',
		'default' => $defaut,
	);
	$exemple = array(
		'type'    => 'boolean',
		'default' => false,
	);
	return array(
		'lnb/actualites'       => array(
			'title'           => __( 'Actualités', 'lnb-core' ),
			'description'     => __( 'Les articles du site et les publications Facebook de la ligue, par date.', 'lnb-core' ),
			'icon'            => 'megaphone',
			'attributes'      => array(
				'titre'   => $texte(),
				'nombre'  => $nombre( 3 ),
				'exemple' => $exemple,
			),
			'render_callback' => 'lnb_core_bloc_actualites',
		),
		'lnb/mes-dates'        => array(
			'title'           => __( 'Trouver mes dates', 'lnb-core' ),
			'description'     => __( 'Un nom de joueur, et le calendrier s’ouvre sur ses dates.', 'lnb-core' ),
			'icon'            => 'search',
			'attributes'      => array( 'titre' => $texte( __( 'Trouver mes dates', 'lnb-core' ) ) ),
			'render_callback' => 'lnb_core_bloc_mes_dates',
		),
		'lnb/documents'        => array(
			'title'           => __( 'Documents', 'lnb-core' ),
			'description'     => __( 'Les dossiers et les fichiers du Google Drive de la ligue.', 'lnb-core' ),
			'icon'            => 'media-document',
			'attributes'      => array( 'exemple' => $exemple ),
			'render_callback' => 'lnb_core_bloc_documents',
		),
		'lnb/documents-saison' => array(
			'title'           => __( 'Documents de la saison', 'lnb-core' ),
			'description'     => __( 'Les fichiers du dossier Calendriers.', 'lnb-core' ),
			'icon'            => 'media-spreadsheet',
			'attributes'      => array( 'titre' => $texte( __( 'Documents de la saison', 'lnb-core' ) ) ),
			'render_callback' => 'lnb_core_bloc_documents_saison',
		),
		'lnb/clubs'            => array(
			'title'           => __( 'Liste des clubs', 'lnb-core' ),
			'description'     => __( 'Tous les clubs, avec leurs filtres et leurs billards.', 'lnb-core' ),
			'icon'            => 'location',
			'attributes'      => array( 'discipline' => $texte() ),
			'render_callback' => 'lnb_core_bloc_clubs',
		),
		'lnb/club'             => array(
			'title'           => __( 'Fiche du club', 'lnb-core' ),
			'description'     => __( 'Adresse, billards et liens du club affiché.', 'lnb-core' ),
			'icon'            => 'id',
			'attributes'      => array(),
			'uses_context'    => array( 'postId', 'postType' ),
			'render_callback' => 'lnb_core_bloc_club',
		),
		'lnb/stages'           => array(
			'title'           => __( 'Stages', 'lnb-core' ),
			'description'     => __( 'Les stages à venir, avec leurs places. Ils se gèrent dans « Stages ».', 'lnb-core' ),
			'icon'            => 'welcome-learn-more',
			'attributes'      => array( 'exemple' => $exemple ),
			'render_callback' => 'lnb_core_bloc_stages',
		),
		'lnb/stage'            => array(
			'title'           => __( 'Page d’un stage', 'lnb-core' ),
			'description'     => __( 'Places, programme, formateurs, inscription et inscrits du stage affiché.', 'lnb-core' ),
			'icon'            => 'welcome-learn-more',
			'attributes'      => array(),
			'uses_context'    => array( 'postId', 'postType' ),
			'render_callback' => 'lnb_core_bloc_stage',
		),
		'lnb/espace'           => array(
			'title'           => __( 'Espace ligue', 'lnb-core' ),
			'description'     => __( 'Après la connexion : la commission sportive ou le site.', 'lnb-core' ),
			'icon'            => 'lock',
			'attributes'      => array(),
			'render_callback' => 'lnb_core_bloc_espace',
		),
		'lnb/calendrier'       => array(
			'title'           => __( 'Calendrier de la ligue', 'lnb-core' ),
			'description'     => __( 'Tout le calendrier, avec ses filtres, dans la page. Il vient de l’outil du calendrier.', 'lnb-core' ),
			'icon'            => 'calendar',
			'attributes'      => array(),
			'render_callback' => 'lnb_core_bloc_calendrier',
		),
		'lnb/prochaines-dates' => array(
			'title'           => __( 'Prochaines dates', 'lnb-core' ),
			'description'     => __( 'Les prochaines dates du calendrier de la ligue.', 'lnb-core' ),
			'icon'            => 'calendar-alt',
			'attributes'      => array(
				'titre'   => $texte(),
				'nombre'  => $nombre( 6 ),
				'mode'    => $texte(),
				'exemple' => $exemple,
			),
			'render_callback' => 'lnb_core_bloc_dates',
		),
	);
}

/**
 * Enregistre les blocs, et leur aperçu dans l'éditeur (assets/blocs.js).
 */
function lnb_core_enregistrer_blocs(): void {
	wp_register_script( 'lnb-core-blocs', LNB_CORE_URL . 'assets/blocs.js', array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-server-side-render' ), LNB_CORE_VERSION, true );
	$liste = array();
	foreach ( lnb_core_blocs() as $nom => $bloc ) {
		register_block_type(
			$nom,
			$bloc + array(
				'api_version'           => 3,
				'category'              => 'widgets',
				'supports'              => array( 'html' => false ),
				'editor_script_handles' => array( 'lnb-core-blocs' ),
			)
		);
		$liste[ $nom ] = array_intersect_key( $bloc, array_flip( array( 'title', 'description', 'icon', 'attributes' ) ) );
	}
	wp_add_inline_script( 'lnb-core-blocs', 'window.lnbBlocs = ' . wp_json_encode( $liste ) . ';', 'before' );
}
add_action( 'init', 'lnb_core_enregistrer_blocs' );
