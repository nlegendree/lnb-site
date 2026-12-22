<?php
/**
 * Documents de la ligue : les dossiers de son Google Drive, affichés dans le site.
 *
 * Le Drive reste le seul endroit où l'on dépose un fichier. Le site le relit toutes les heures par l'API de
 * Google, avec une clé en lecture seule posée dans wp-config.php : define( 'LNB_DRIVE_CLE', '…' ). Sans clé, la
 * page montre les dossiers, et chacun s'ouvre dans Google Drive.
 *
 * Règles (planche S07) : un dossier vide ne s'affiche pas, une vidéo s'ouvre dans Drive, et un fichier de contacts
 * n'est jamais montré (lnb_core_document_prive()).
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

const LNB_CORE_DOSSIER = 'application/vnd.google-apps.folder';

/**
 * Les groupes de la page : clé => libellé, dossiers (ID du Drive => nom), dossier dont le contenu est lu.
 *
 * Avec la clé, les dossiers de « Compétitions » sont ceux du Drive au moment de la lecture ; sans elle, ceux du
 * relevé du 21 décembre 2026. « Documents divers » n'y est pas : il contient une liste de contacts.
 *
 * @return array<string, array{libelle: string, racine: string, dossiers: array<string, string>}>
 */
function lnb_core_groupes_documents(): array {
	return array(
		'competitions' => array(
			'libelle'  => __( 'Compétitions', 'lnb-core' ),
			'racine'   => '1hH6etnslNs4I9OsiwDVPwuIKNQPWFhwz',
			'dossiers' => array(
				'1nyomihsI9EOA9TNcHG3J7xbbJgryrGZo' => 'Calendriers',
				'1KDvKAubY0ZIYtU3E8UT1RYxdpnpHAay4' => 'Classement',
				'1nsnG2u0QmWGJtu7IoZATDsP26MyN7-f9' => 'Classification des joueurs Normand',
				'1GLKYexh4IyDTIxKKs_rqDHkACALpWIqt' => 'Convocations',
				'1rKs56ZYzUOJTZh-hdS4tuj5EJ-v0raVt' => 'Documents Pédagogique',
				'1NyAE8AWUWTwp425x7lxkUI-aVef8XHS9' => 'Feuille de match',
				'1FK2H-Oo8GM2e2MWI8bnVBRGYfaJcWxXN' => 'Fichier des engagés',
				'1HT5-hAv7S8xoQjznHG0rXwK2HoqN8ZXC' => 'Règlements FFB et LNB',
				'12H4EI1jDNctq6RKAET-DXv5ZgpCE4szg' => 'Résultats des équipes',
				'1HgP4JZ8m1ZtmFaF__aw2SEiZYlNgwdkN' => __( 'Championnat Pierre Lescaut', 'lnb-core' ),
			),
		),
		'ligue'        => array(
			'libelle'  => __( 'La ligue', 'lnb-core' ),
			'racine'   => '',
			'dossiers' => array(
				'1ulaPetQjCrfAzosgGkFA5PlD6he_Bboc' => __( 'Statuts et règlement intérieur', 'lnb-core' ),
				'1EmQeFAevMGB0OEL7t4aF3fptu3_n-JAe' => __( 'Procès-verbaux des assemblées générales', 'lnb-core' ),
				'1V37dXSAriUeivPXwA2ZtwRkGH-c798dT' => __( 'Comptes rendus du comité directeur', 'lnb-core' ),
				'1NxodhmtYIJ2_loaCJ4EtiW9aQwDEEXUV' => __( 'Plan de développement', 'lnb-core' ),
				'1-1zRNncajWwIFHCVH_HMRW1WXHSRs5q2' => __( 'Défraiements : barème et fiche', 'lnb-core' ),
				'1T3nJLbF41oh55kzoiRnaesSdIS75yXEq' => __( 'Lutte contre les violences dans le sport', 'lnb-core' ),
			),
		),
		'aide'         => array(
			'libelle'  => __( 'Aide aux clubs', 'lnb-core' ),
			'racine'   => '',
			'dossiers' => array(
				'11sDyk2Nhe0CBUl6SMzX_Ow4HA90EXZCv' => __( 'Écrire un projet de développement', 'lnb-core' ),
				'1h6nAHdiG7MBtA0zNkhhOjK73n0EDyUvY' => __( 'Dons et mécénat', 'lnb-core' ),
				'19aESCB4HO3F8c5QhSsxbYDzl2Wk1ZRUY' => __( 'Trésorerie', 'lnb-core' ),
				'1odzaF1rBwOJaQ27ofOj6EHD6wv0-In3C' => __( 'Animations', 'lnb-core' ),
				'1vai7NIDBMZ4zul531DCo2hRZGtkuDltY' => __( 'Challenge des clubs', 'lnb-core' ),
				'1GsWhLMoXmhlsJN9OUnt1TTwPvcLujAa4' => __( 'Passage du diplôme fédéral d’aptitude', 'lnb-core' ),
			),
		),
		'archives'     => array(
			'libelle'  => __( 'Archives du site', 'lnb-core' ),
			'racine'   => '',
			'dossiers' => array_map( static fn( array $e ): string => $e['nom'], array_filter( lnb_core_archives(), static fn( array $e ): bool => $e['dossier'] ) ),
		),
	);
}

/**
 * Fichiers de l'ancien site, hors du Drive (donnees/archives.json, écrit par tools/export/archives.mjs), sous la même
 * forme que le contenu du Drive. Ils restent à leur adresse d'origine.
 *
 * @return array<string, array<string, mixed>>
 */
function lnb_core_archives(): array {
	static $elements = null;
	if ( null !== $elements ) {
		return $elements;
	}
	$elements = array();
	$dossiers = json_decode( (string) file_get_contents( LNB_CORE_DIR . 'donnees/archives.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier de l'extension.
	foreach ( is_array( $dossiers ) ? $dossiers : array() as $dossier ) {
		$id              = 'archives-' . sanitize_title( $dossier['dossier'] );
		$elements[ $id ] = array(
			'nom'     => $dossier['dossier'],
			'parent'  => 'archives',
			'dossier' => true,
			'mime'    => LNB_CORE_DOSSIER,
			'taille'  => 0,
			'date'    => '',
		);
		foreach ( $dossier['fichiers'] as $rang => $fichier ) {
			$elements[ $id . '-' . $rang ] = array(
				'nom'     => $fichier['nom'] . '.' . pathinfo( $fichier['fichier'], PATHINFO_EXTENSION ),
				'parent'  => $id,
				'dossier' => false,
				'mime'    => '',
				'taille'  => $fichier['taille'],
				'date'    => $fichier['date'],
				'url'     => 'https://billardnormandie.fr' . $fichier['fichier'],
			);
		}
	}
	return $elements;
}

/**
 * Un fichier qui contient des coordonnées de personnes n'est jamais montré, où qu'il soit déposé.
 *
 * @param string $nom Nom du fichier ou du dossier.
 */
function lnb_core_document_prive( string $nom ): bool {
	return (bool) preg_match( '/contact|coordonnees|annuaire|trombinoscope/', sanitize_title( $nom ) );
}

/* Lecture du Drive ------------------------------------------------------------------------------------------ */

/**
 * Le site peut lire le Drive : la clé est posée.
 */
function lnb_core_drive_regle(): bool {
	return defined( 'LNB_DRIVE_CLE' ) && is_string( LNB_DRIVE_CLE ) && '' !== LNB_DRIVE_CLE;
}

/**
 * Contenu de plusieurs dossiers en une demande, page après page ; null si le Drive ne répond pas.
 *
 * @param string[] $parents ID des dossiers, 40 au plus.
 * @return array<int, array<string, mixed>>|null
 */
function lnb_core_drive_demander( array $parents ): ?array {
	$fichiers = array();
	$page     = '';
	do {
		$reponse = wp_remote_get(
			add_query_arg(
				array_map(
					'rawurlencode',
					array_filter(
						array(
							'q'                         => '(' . implode( ' or ', array_map( static fn( string $id ): string => "'$id' in parents", $parents ) ) . ') and trashed = false',
							'fields'                    => 'nextPageToken,files(id,name,mimeType,size,modifiedTime,parents,webViewLink)',
							'pageSize'                  => '1000',
							'supportsAllDrives'         => 'true',
							'includeItemsFromAllDrives' => 'true',
							'pageToken'                 => $page,
							'key'                       => LNB_DRIVE_CLE,
						)
					)
				),
				'https://www.googleapis.com/drive/v3/files'
			),
			array(
				'timeout' => 8,
				'headers' => array( 'Referer' => home_url( '/' ) ),
			)
		);
		$donnees = 200 === wp_remote_retrieve_response_code( $reponse ) ? json_decode( wp_remote_retrieve_body( $reponse ), true ) : null;
		if ( ! is_array( $donnees ) || ! is_array( $donnees['files'] ?? null ) ) {
			return null;
		}
		$fichiers = array_merge( $fichiers, $donnees['files'] );
		$page     = (string) ( $donnees['nextPageToken'] ?? '' );
	} while ( '' !== $page );
	return $fichiers;
}

/**
 * Relit tout le Drive, niveau par niveau, et le garde. Si une demande échoue, le relevé précédent reste.
 */
function lnb_core_drive_relever(): void {
	if ( ! lnb_core_drive_regle() ) {
		return;
	}
	$racines = array();
	foreach ( array_diff_key( lnb_core_groupes_documents(), array( 'archives' => true ) ) as $groupe ) {
		$racines = array_merge( $racines, '' === $groupe['racine'] ? array() : array( $groupe['racine'] ), array_map( 'strval', array_keys( $groupe['dossiers'] ) ) );
	}
	$elements = array();
	$vus      = array_fill_keys( $racines, true );
	$niveau   = $racines;
	for ( $profondeur = 0; $niveau && $profondeur < 8; $profondeur++ ) {
		$suivant = array();
		foreach ( array_chunk( $niveau, 40 ) as $lot ) {
			$fichiers = lnb_core_drive_demander( $lot );
			if ( null === $fichiers ) {
				return;
			}
			foreach ( $fichiers as $f ) {
				$id     = (string) ( $f['id'] ?? '' );
				$nom    = trim( (string) ( $f['name'] ?? '' ) );
				$parent = array_values( array_intersect( (array) ( $f['parents'] ?? array() ), $lot ) )[0] ?? '';
				if ( ! preg_match( '/^[\w-]+$/', $id ) || '' === $parent || lnb_core_document_prive( $nom ) ) {
					continue;
				}
				$dossier         = LNB_CORE_DOSSIER === ( $f['mimeType'] ?? '' );
				$elements[ $id ] = array(
					'nom'     => $nom,
					'parent'  => $parent,
					'dossier' => $dossier,
					'mime'    => (string) ( $f['mimeType'] ?? '' ),
					'taille'  => (int) ( $f['size'] ?? 0 ),
					'date'    => substr( (string) ( $f['modifiedTime'] ?? '' ), 0, 10 ),
				);
				if ( $dossier && ! isset( $vus[ $id ] ) ) {
					$vus[ $id ] = true;
					$suivant[]  = $id;
				}
			}
		}
		$niveau = $suivant;
	}
	update_option( 'lnb_drive', $elements, false );
	lnb_core_noter_lecture( 'drive' );
}
add_action( 'lnb_core_drive', 'lnb_core_drive_relever' );

/**
 * Une lecture par heure, tant que la clé est posée.
 */
function lnb_core_drive_planifier(): void {
	$prevue = wp_next_scheduled( 'lnb_core_drive' );
	if ( lnb_core_drive_regle() && ! $prevue ) {
		wp_schedule_event( time(), 'hourly', 'lnb_core_drive' );
	} elseif ( ! lnb_core_drive_regle() && $prevue ) {
		wp_unschedule_hook( 'lnb_core_drive' );
	}
}
add_action( 'init', 'lnb_core_drive_planifier' );

/**
 * Contenu du Drive (ID => élément), rangé par nom ; vide sans clé ou avant la première lecture.
 *
 * @param bool $exemple Contenu d'exemple.
 * @return array<string, array<string, mixed>>
 */
function lnb_core_drive( bool $exemple = false ): array {
	static $gardes = array();
	if ( isset( $gardes[ (int) $exemple ] ) ) {
		return $gardes[ (int) $exemple ];
	}
	$elements = $exemple ? lnb_core_drive_exemple() : ( lnb_core_drive_regle() ? get_option( 'lnb_drive', array() ) : array() );
	$elements = is_array( $elements ) ? $elements : array();
	uasort( $elements, static fn( array $a, array $b ): int => array( $b['dossier'], 0 ) <=> array( $a['dossier'], 0 ) ?: strnatcasecmp( remove_accents( $a['nom'] ), remove_accents( $b['nom'] ) ) );
	$gardes[ (int) $exemple ] = $elements;
	return $elements;
}

/**
 * Exemple : de vrais noms de dossiers, des fichiers inventés.
 *
 * @return array<string, array<string, mixed>>
 */
function lnb_core_drive_exemple(): array {
	$fichier  = static fn( string $parent, string $nom, string $mime, int $ko, string $date ): array => array(
		'nom'     => $nom,
		'parent'  => $parent,
		'dossier' => false,
		'mime'    => $mime,
		'taille'  => $ko * 1024,
		'date'    => $date,
		'exemple' => true,
	);
	$dossier  = static fn( string $parent, string $nom ): array => array( 'dossier' => true ) + $fichier( $parent, $nom, LNB_CORE_DOSSIER, 0, '' );
	$elements = array(
		'ex-bande'   => $dossier( '1GLKYexh4IyDTIxKKs_rqDHkACALpWIqt', '1 Bande' ),
		'ex-3bandes' => $dossier( '1GLKYexh4IyDTIxKKs_rqDHkACALpWIqt', '3 Bandes' ),
		'ex-n1'      => $dossier( 'ex-3bandes', 'N1' ),
		'ex-n2'      => $dossier( 'ex-3bandes', 'N2' ),
	);
	foreach ( array( 'ex-bande', 'ex-n1', 'ex-n2' ) as $parent ) {
		$elements[ $parent . '-1' ] = $fichier( $parent, 'Exemple de convocation.pdf', 'application/pdf', 84, '2026-12-14' );
	}
	$elements['ex-n2-2'] = $fichier( 'ex-n2', 'Exemple de fichier au nom très long, qui passe à la ligne sans être coupé ni sortir de l’écran.pdf', 'application/pdf', 112, '2026-12-15' );
	$xls                 = 'application/vnd.ms-excel';
	foreach ( array_diff_key( lnb_core_groupes_documents(), array( 'archives' => true ) ) as $groupe ) {
		foreach ( array_keys( $groupe['dossiers'] ) as $id ) {
			if ( '1GLKYexh4IyDTIxKKs_rqDHkACALpWIqt' === $id ) {
				continue;
			}
			$elements[ $id . '-a' ] = $fichier( $id, 'Exemple de tableau.xlsx', $xls, 131, '2026-10-09' );
			$elements[ $id . '-b' ] = $fichier( $id, 'Exemple de document.pdf', 'application/pdf', 340, '2026-10-01' );
			$elements[ $id . '-c' ] = $fichier( $id, 'Exemple de texte.docx', 'application/msword', 26, '2026-09-18' );
		}
	}
	return $elements;
}

/* Lecture de l'arbre ---------------------------------------------------------------------------------------- */

/**
 * Dossiers de chaque groupe, sans les vides : clé du groupe => ID => nom.
 *
 * @param array<string, array<string, mixed>> $drive Contenu du Drive ; vide : les dossiers connus.
 * @return array<string, array<string, string>>
 */
function lnb_core_dossiers_affiches( array $drive ): array {
	$affiches = array();
	foreach ( lnb_core_groupes_documents() as $cle => $groupe ) {
		$dossiers = $groupe['dossiers'];
		if ( $drive && '' !== $groupe['racine'] ) {
			foreach ( $drive as $id => $element ) {
				if ( $element['dossier'] && $element['parent'] === $groupe['racine'] ) {
					$dossiers[ $id ] = $element['nom'];
				}
			}
			uasort( $dossiers, static fn( string $a, string $b ): int => strnatcasecmp( remove_accents( $a ), remove_accents( $b ) ) );
		}
		$affiches[ $cle ] = $drive && 'archives' !== $cle ? array_filter( $dossiers, static fn( $id ): bool => lnb_core_dossier_plein( $drive, (string) $id ), ARRAY_FILTER_USE_KEY ) : $dossiers;
	}
	return $affiches;
}

/**
 * Éléments d'un dossier, sans les sous-dossiers vides.
 *
 * @param array<string, array<string, mixed>> $drive Contenu du Drive.
 * @param string                              $id    Dossier.
 * @return array<string, array<string, mixed>>
 */
function lnb_core_dans_dossier( array $drive, string $id ): array {
	return array_filter(
		$drive,
		static fn( array $e, $cle ): bool => $e['parent'] === $id && ( ! $e['dossier'] || lnb_core_dossier_plein( $drive, (string) $cle ) ),
		ARRAY_FILTER_USE_BOTH
	);
}

/**
 * Le dossier contient au moins un fichier, à n'importe quel niveau.
 *
 * @param array<string, array<string, mixed>> $drive      Contenu du Drive.
 * @param string                              $id         Dossier.
 * @param int                                 $profondeur Niveau, pour s'arrêter sur un raccourci en boucle.
 */
function lnb_core_dossier_plein( array $drive, string $id, int $profondeur = 0 ): bool {
	foreach ( $drive as $cle => $element ) {
		if ( $element['parent'] === $id && ( ! $element['dossier'] || ( $profondeur < 8 && lnb_core_dossier_plein( $drive, (string) $cle, $profondeur + 1 ) ) ) ) {
			return true;
		}
	}
	return false;
}

/* Affichage --------------------------------------------------------------------------------------------------- */

/**
 * Adresse d'un dossier dans Google Drive.
 *
 * @param string $id ID du dossier.
 */
function lnb_core_adresse_drive( string $id ): string {
	return 'https://drive.google.com/drive/folders/' . rawurlencode( $id );
}

/**
 * Type d'un fichier, en un mot.
 *
 * @param array<string, mixed> $fichier Fichier.
 */
function lnb_core_type_document( array $fichier ): string {
	$types     = array(
		'PDF'        => 'pdf',
		'Excel'      => 'xls|xlsx|xlsm|xlsb|xltm|ods|csv',
		'Word'       => 'doc|docx|docm|odt|rtf',
		'PowerPoint' => 'ppt|pptx|ppsx|odp',
		'Image'      => 'jpg|jpeg|png|gif|webp|heic',
		'Vidéo'      => 'mp4|mov|avi|mkv',
		'Archive'    => 'zip|rar|7z',
	);
	$extension = strtolower( pathinfo( $fichier['nom'], PATHINFO_EXTENSION ) );
	foreach ( $types as $type => $extensions ) {
		if ( in_array( $extension, explode( '|', $extensions ), true ) ) {
			return $type;
		}
	}
	$google = array(
		'application/vnd.google-apps.document'     => 'Google Docs',
		'application/vnd.google-apps.spreadsheet'  => 'Google Sheets',
		'application/vnd.google-apps.presentation' => 'Google Slides',
		'application/pdf'                          => 'PDF',
	);
	return $google[ $fichier['mime'] ] ?? __( 'Fichier', 'lnb-core' );
}

/**
 * Tableau de fichiers : la ligne entière télécharge ; une vidéo ou un document Google s'ouvre dans Drive.
 *
 * @param array<string, array<string, mixed>> $fichiers Fichiers.
 * @param bool                                $tete     Avec la ligne d'en-tête.
 */
function lnb_core_lignes_documents( array $fichiers, bool $tete = true ): string {
	$html = '';
	foreach ( $fichiers as $id => $f ) {
		$type  = lnb_core_type_document( $f );
		$dans  = 'Vidéo' === $type || str_starts_with( $f['mime'], 'application/vnd.google-apps' );
		$url   = ! empty( $f['exemple'] ) ? '#exemple' : ( $f['url'] ?? '' );
		$url   = '' !== $url ? $url
			: ( $dans ? 'https://drive.google.com/file/d/' . rawurlencode( $id ) . '/view' : 'https://drive.google.com/uc?export=download&id=' . rawurlencode( $id ) );
		$jour  = (int) strtotime( $f['date'] . ' 12:00 UTC' );
		$date  = $f['date'] ? gmdate( 'j ', $jour ) . lnb_core_mois_court( $jour ) . gmdate( ' Y', $jour ) : '';
		$html .= sprintf(
			'<li><a class="lnb-doc" href="%1$s"%8$s>%2$s<span class="lnb-doc-nom">%3$s</span><span class="lnb-doc-type">%4$s</span><span class="lnb-doc-taille">%5$s</span><span class="lnb-doc-date">%6$s</span>%7$s</a></li>',
			esc_url( $url ),
			lnb_core_icone( 'document', 24 ),
			esc_html( (string) preg_replace( '/\.\w{2,4}$/', '', $f['nom'] ) ),
			esc_html( $type ),
			esc_html( $f['taille'] ? str_replace( array( 'KB', 'MB', 'GB', ' B' ), array( 'Ko', 'Mo', 'Go', ' o' ), (string) size_format( $f['taille'] ) ) : '' ),
			esc_html( $date ),
			lnb_core_icone( $dans ? 'sortie' : 'telecharger', 22 ),
			$dans ? ' target="_blank" rel="noopener"' : ''
		);
	}
	if ( '' === $html ) {
		return '';
	}
	$entete = $tete ? '<div class="lnb-docs-tete" aria-hidden="true"><span>' . esc_html__( 'Document', 'lnb-core' ) . '</span><span>' . esc_html__( 'Type', 'lnb-core' ) . '</span><span>' . esc_html__( 'Taille', 'lnb-core' ) . '</span><span>' . esc_html__( 'Date', 'lnb-core' ) . '</span></div>' : '';
	return $entete . '<ul class="lnb-docs-lignes">' . $html . '</ul>';
}

/**
 * Contenu d'un dossier : ses sous-dossiers à déplier sur place, puis ses fichiers.
 *
 * @param array<string, array<string, mixed>> $drive  Contenu du Drive.
 * @param string                              $id     Dossier.
 * @param int                                 $niveau Niveau d'imbrication.
 */
function lnb_core_contenu_dossier( array $drive, string $id, int $niveau = 0 ): string {
	$dedans   = lnb_core_dans_dossier( $drive, $id );
	$dossiers = array_filter( $dedans, static fn( array $e ): bool => $e['dossier'] );
	$fichiers = array_diff_key( $dedans, $dossiers );
	$html     = '';
	foreach ( $niveau < 8 ? $dossiers : array() as $cle => $dossier ) {
		$html .= '<details class="lnb-sous-dossier"><summary class="lnb-dossier">' . lnb_core_icone( 'dossier', 22 ) . '<span>' . esc_html( $dossier['nom'] ) . '</span>' . lnb_core_icone( 'bas', 22 ) . '</summary>'
			. '<div class="lnb-sous-dossier-contenu">' . lnb_core_contenu_dossier( $drive, (string) $cle, $niveau + 1 ) . '</div></details>';
	}
	return $html . lnb_core_lignes_documents( $fichiers, 0 === $niveau && ! $dossiers );
}

/**
 * Bloc « Documents » : le bandeau avec la recherche, les dossiers à gauche, les fichiers à droite. Sur téléphone,
 * les dossiers d'abord, puis une page par dossier. Tout marche sans JavaScript.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_documents( array $attributs ): string {
	$exemple  = $attributs['exemple'] || ( lnb_core_exemples() && ! lnb_core_drive_regle() );
	$drive    = lnb_core_drive( $exemple );
	$groupes  = lnb_core_groupes_documents();
	$dossiers = lnb_core_dossiers_affiches( $drive );
	$ici      = $attributs['exemple'] ? '#' : (string) get_permalink();
	// Tout ce qui se lit dans la page : le Drive s'il est relié, et les archives de l'ancien site.
	$contenu = $drive + lnb_core_archives();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- simple lecture de l'adresse demandée.
	$cherche = isset( $_GET['document'] ) && is_string( $_GET['document'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['document'] ) ) ) : '';
	$demande = isset( $_GET['dossier'] ) && is_string( $_GET['dossier'] ) ? sanitize_text_field( wp_unslash( $_GET['dossier'] ) ) : '';
	// phpcs:enable
	$ouvert = '';
	$choisi = '';
	foreach ( '' === $cherche ? $dossiers : array() as $cle => $liste ) {
		if ( isset( $liste[ $demande ] ) && ( $drive || isset( $contenu[ $demande ] ) ) ) {
			$ouvert = $cle;
			$choisi = $demande;
		}
	}
	$page_dossier = '' !== $choisi;
	if ( $drive && ! $page_dossier && '' === $cherche ) {
		$ouvert = (string) array_key_first( array_filter( $dossiers ) );
		$choisi = (string) array_key_first( $dossiers[ $ouvert ] ?? array() );
	}
	$classe = 'wp-block-lnb-documents' . ( $drive || $page_dossier || '' !== $cherche ? '' : ' is-sans-fichiers' ) . ( $page_dossier || '' !== $cherche ? ' is-dossier' : '' );

	// Bandeau.
	$nom    = $page_dossier ? $dossiers[ $ouvert ][ $choisi ] : ( '' !== $cherche ? __( 'Recherche', 'lnb-core' ) : '' );
	$titre  = '' === $nom ? esc_html__( 'Documents', 'lnb-core' ) : '<span class="lnb-ordinateur">' . esc_html__( 'Documents', 'lnb-core' ) . '</span><span class="lnb-telephone">' . esc_html( $nom ) . '</span>';
	$chapeau = $attributs['exemple'] ? '' : (string) get_post_field( 'post_excerpt', get_the_ID() );
	$bandeau = '<section class="lnb-bandeau"><div class="lnb-colonne">'
		. ( '' === $nom ? '' : '<div class="lnb-retour lnb-telephone">' . lnb_core_bouton( $ici, __( 'Documents', 'lnb-core' ), false, 'retour' ) . '</div>' )
		. '<div class="lnb-bandeau-ligne"><div><h1' . ( mb_strlen( $nom ) > 12 ? ' class="lnb-titre-long"' : '' ) . '>' . $titre . '</h1>'
		. ( '' === $chapeau ? '' : '<p class="lnb-chapeau">' . ( $page_dossier ? '<span class="lnb-ordinateur">' . esc_html( $chapeau ) . '</span><span class="lnb-telephone">' . esc_html( $groupes[ $ouvert ]['libelle'] ) . '</span>' : esc_html( $chapeau ) ) . '</p>' ) . '</div>'
		. '<form class="lnb-recherche' . ( $page_dossier ? ' lnb-ordinateur' : '' ) . '" role="search" action="' . esc_url( $ici ) . '"><label for="lnb-document">' . esc_html__( 'Rechercher un document', 'lnb-core' ) . '</label><div><input type="search" id="lnb-document" name="document" value="' . esc_attr( $cherche ) . '" placeholder="' . esc_attr__( 'Nom du document', 'lnb-core' ) . '"><button type="submit" aria-label="' . esc_attr__( 'Rechercher', 'lnb-core' ) . '">' . lnb_core_icone( 'loupe', 22 ) . '</button></div></form>'
		. '</div></div></section>';

	// Dossiers. Sans la clé du Drive, à l'arrivée, il n'y a qu'eux : tous les groupes sont ouverts.
	$seuls = '' === $choisi && '' === $cherche;
	$nav   = '';
	foreach ( $dossiers as $cle => $liste ) {
		$lignes = '';
		foreach ( $liste as $id => $libelle ) {
			$courant = (string) $id === $choisi;
			$dedans  = $drive || 'archives' === $cle;
			$lignes .= sprintf(
				'<li><a class="lnb-dossier%1$s" href="%2$s"%3$s>%4$s<span>%5$s</span>%6$s</a></li>',
				$courant ? ( $page_dossier ? ' is-courant' : ' is-courant is-premier' ) : '',
				esc_url( $dedans ? ( $attributs['exemple'] ? '#exemple' : add_query_arg( 'dossier', rawurlencode( (string) $id ), $ici ) ) : lnb_core_adresse_drive( (string) $id ) ),
				$courant && $page_dossier ? ' aria-current="page"' : ( $dedans ? '' : ' target="_blank" rel="noopener"' ),
				lnb_core_icone( 'dossier', 24 ),
				esc_html( $libelle ),
				lnb_core_icone( $dedans ? 'chevron' : 'sortie', 20 )
			);
		}
		if ( '' !== $lignes ) {
			$nav .= '<details' . ( $seuls || $cle === $ouvert || '' !== $cherche && 'competitions' === $cle ? ' open' : '' ) . '><summary>' . esc_html( $groupes[ $cle ]['libelle'] ) . lnb_core_icone( 'bas', 22 ) . '</summary><ul>' . $lignes . '</ul></details>';
		}
	}
	$nav = '<nav class="lnb-dossiers" aria-label="' . esc_attr__( 'Dossiers', 'lnb-core' ) . '">' . $nav . '</nav>';

	// Fichiers.
	$fichiers = '';
	if ( '' !== $cherche ) {
		$mots     = array_filter( explode( '-', sanitize_title( $cherche ) ) );
		$trouves  = array_filter( $contenu, static fn( array $e ): bool => ! $e['dossier'] && $mots && ! array_filter( $mots, static fn( string $m ): bool => ! str_contains( sanitize_title( $e['nom'] ), $m ) ) );
		$nombre   = count( $trouves );
		$fichiers = '<div class="lnb-tete"><h2>' . esc_html( $cherche ) . '</h2></div><p>'
			/* translators: %d: nombre de documents. */
			. esc_html( $nombre ? sprintf( _n( '%d document', '%d documents', $nombre, 'lnb-core' ), $nombre ) : __( 'Aucun document à ce nom.', 'lnb-core' ) ) . '</p>'
			. ( $trouves ? '<div class="lnb-docs">' . lnb_core_lignes_documents( array_slice( $trouves, 0, 100, true ) ) . '</div>' : '' );
	} elseif ( '' !== $choisi ) {
		$fichiers = '<div class="lnb-ordinateur"><p class="lnb-surtitre">' . esc_html( $groupes[ $ouvert ]['libelle'] ) . '</p><div class="lnb-tete"><h2>' . esc_html( $dossiers[ $ouvert ][ $choisi ] ) . '</h2></div></div>'
			. '<div class="lnb-docs">' . lnb_core_contenu_dossier( $contenu, $choisi ) . '</div>'
			. '<div class="lnb-docs-pied"><p>' . esc_html__( 'Une ligne télécharge le document.', 'lnb-core' ) . '</p>'
				. ( 'archives' === $ouvert ? '' : '<a class="lnb-lien-fort lnb-sortie" href="' . esc_url( lnb_core_adresse_drive( $choisi ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Ouvrir ce dossier dans Google Drive', 'lnb-core' ) . '</a>' ) . '</div>';
	}
	return '<div class="' . esc_attr( $classe ) . '">' . ( $attributs['exemple'] ? '' : $bandeau ) . '<div class="lnb-colonne lnb-documents-corps">'
		. ( $exemple && 'archives' !== $ouvert ? lnb_core_mention_exemple() : '' )
		. '<div class="lnb-documents-grille">' . $nav . ( '' === $fichiers ? '' : '<div class="lnb-documents-fichiers">' . $fichiers . '</div>' ) . '</div></div></div>';
}

/**
 * Bloc « Documents de la saison » : les fichiers du dossier Calendriers ; sans clé, les dossiers les plus demandés.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_documents_saison( array $attributs ): string {
	$exemple  = lnb_core_exemples() && ! lnb_core_drive_regle();
	$drive    = lnb_core_drive( $exemple );
	$connus   = lnb_core_groupes_documents()['competitions']['dossiers'];
	$fichiers = array_filter( $drive ? lnb_core_dans_dossier( $drive, (string) array_key_first( $connus ) ) : array(), static fn( array $e ): bool => ! $e['dossier'] );
	if ( $fichiers ) {
		uasort( $fichiers, static fn( array $a, array $b ): int => strcmp( $b['date'], $a['date'] ) );
		$corps = '<div class="lnb-docs">' . lnb_core_lignes_documents( array_slice( $fichiers, 0, 4, true ) ) . '</div>';
	} else {
		$corps = '';
		foreach ( array( 'Calendriers', 'Convocations', 'Classement', 'Règlements FFB et LNB' ) as $nom ) {
			$id     = (string) array_search( $nom, $connus, true );
			$corps .= '<li><a class="lnb-dossier" href="' . esc_url( lnb_core_adresse_drive( $id ) ) . '" target="_blank" rel="noopener">' . lnb_core_icone( 'dossier', 24 ) . '<span>' . esc_html( $nom ) . '</span>' . lnb_core_icone( 'sortie', 20 ) . '</a></li>';
		}
		$corps = '<ul class="lnb-dossiers">' . $corps . '</ul>';
	}
	$page   = lnb_core_url_page( 69 );
	$bouton = $page ? lnb_core_bouton( $page, __( 'Tous les documents', 'lnb-core' ), false, 'dossier' ) : '';
	return lnb_core_bande( 'wp-block-lnb-documents-saison', 'page', (string) $attributs['titre'], $bouton, ( $exemple ? lnb_core_mention_exemple() : '' ) . $corps );
}

/**
 * Adresse d'une page publiée, par son ID ; vide sinon.
 *
 * @param int $id ID de la page.
 */
function lnb_core_url_page( int $id ): string {
	return 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
}
