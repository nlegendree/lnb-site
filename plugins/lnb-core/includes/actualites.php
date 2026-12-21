<?php
/**
 * Actualités : les publications Facebook et les articles du site, mélangés, du plus récent au plus ancien.
 *
 * Une publication mène à Facebook, un article à sa page. Sans jeton Facebook, il reste les articles et le bouton
 * « Suivre la ligue sur Facebook ».
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Toutes les actualités, la plus récente d'abord : un article (ID) ou une publication.
 *
 * @return array<int, array{date: string, article?: int, publication?: array<string, mixed>}>
 */
function lnb_core_actualites(): array {
	$articles = get_posts(
		array(
			'numberposts'            => -1,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$liste    = array_map(
		static fn( WP_Post $a ): array => array(
			'date'    => substr( $a->post_date, 0, 10 ),
			'article' => $a->ID,
		),
		$articles
	);
	$publications = lnb_core_facebook_publications();
	if ( lnb_core_exemples() && ! lnb_core_facebook_regle() ) {
		// L'aperçu montre des exemples récents, et d'autres parmi les articles.
		$dates = array_map( static fn( int $jours ): string => wp_date( 'Y-m-d', time() - $jours * DAY_IN_SECONDS ), array( 2, 9 ) );
		foreach ( array( 1, 4 ) as $rang ) {
			if ( isset( $liste[ $rang ] ) ) {
				$dates[] = gmdate( 'Y-m-d', strtotime( $liste[ $rang ]['date'] . ' UTC' ) + DAY_IN_SECONDS );
			}
		}
		$publications = lnb_core_facebook_exemples( $dates );
	}
	foreach ( $publications as $publication ) {
		$liste[] = array(
			'date'        => $publication['date'],
			'publication' => $publication,
		);
	}
	usort( $liste, static fn( array $a, array $b ): int => strcmp( $b['date'], $a['date'] ) );
	return $liste;
}

/**
 * Carte d'une actualité, cliquable en entier.
 *
 * @param array<string, mixed> $actualite Élément de lnb_core_actualites().
 */
function lnb_core_carte_actualite( array $actualite ): string {
	$p = $actualite['publication'] ?? null;
	if ( $p ) {
		$photo = '' !== $p['photo'] ? '<img src="' . esc_url( $p['photo'] ) . '" alt="" loading="lazy" decoding="async">'
			: ( ! empty( $p['exemple'] ) ? '<span class="lnb-photo-vide">' . esc_html__( 'Photo de la publication', 'lnb-core' ) . '</span>' : '' );
		$url   = $p['url'];
		$titre = '';
		$texte = wp_trim_words( $p['texte'], 45 );
		$suite = __( 'Lire la suite sur Facebook', 'lnb-core' );
		$logo  = '<span class="lnb-publication-facebook" aria-hidden="true"></span>';
	} else {
		$id    = (int) $actualite['article'];
		$photo = get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '' ) );
		$url   = (string) get_permalink( $id );
		$titre = get_the_title( $id );
		$texte = wp_trim_words( html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) preg_replace( '#</(p|h2|li|td|th|figure)>#', ' ', get_post_field( 'post_content', $id ) ) ) ), ENT_QUOTES, 'UTF-8' ), 30 );
		$suite = __( 'Lire l’article', 'lnb-core' );
		$logo  = '';
	}
	return sprintf(
		'<li><a class="lnb-publication" href="%1$s"%2$s>%3$s<span class="lnb-publication-corps"><span class="lnb-publication-tete"><time datetime="%4$s">%5$s</time>%6$s</span>%7$s<span class="lnb-publication-texte">%8$s</span><span class="lnb-publication-suite">%9$s%10$s</span></span></a></li>',
		esc_url( $url ),
		$p ? ' target="_blank" rel="noopener"' : '',
		$photo,
		esc_attr( $actualite['date'] ),
		esc_html( wp_date( 'j F Y', (int) strtotime( $actualite['date'] . ' 12:00 UTC' ) ) ),
		$logo,
		'' === $titre ? '' : '<strong class="lnb-publication-titre">' . esc_html( html_entity_decode( $titre, ENT_QUOTES, 'UTF-8' ) ) . '</strong>',
		esc_html( $texte ),
		esc_html( $suite ),
		lnb_core_icone( $p ? 'sortie' : 'chevron', 18 )
	);
}

/**
 * Bloc « Actualités » : les dernières sur l'accueil (en carrousel sur téléphone) ; sur la page Actualités, toutes, page
 * après page.
 *
 * @param array<string, mixed> $attributs Attributs du bloc.
 */
function lnb_core_bloc_actualites( array $attributs ): string {
	$toutes = is_home() && ! $attributs['exemple'];
	$liste  = $attributs['exemple']
		? array_map(
			static fn( array $p ): array => array(
				'date'        => $p['date'],
				'publication' => $p,
			),
			lnb_core_facebook_exemples( array( wp_date( 'Y-m-d' ), wp_date( 'Y-m-d', time() - WEEK_IN_SECONDS ) ) )
		)
		: lnb_core_actualites();
	$nombre = $toutes ? (int) get_option( 'posts_per_page' ) : max( 1, (int) $attributs['nombre'] );
	$page   = $toutes ? max( 1, (int) get_query_var( 'paged' ) ) : 1;
	$vues   = array_slice( $liste, ( $page - 1 ) * $nombre, $nombre );
	$cartes = implode( '', array_map( 'lnb_core_carte_actualite', $vues ) );

	$exemple = (bool) array_filter( $vues, static fn( array $a ): bool => ! empty( $a['publication']['exemple'] ) );
	$suivre  = '' === lnb_core_info( 'facebook' ) ? '' : lnb_core_bouton( lnb_core_info( 'facebook' ), __( 'Suivre la ligue sur Facebook', 'lnb-core' ), false, '', 'lnb-bouton-facebook' );
	$lien    = $toutes ? '' : lnb_core_url_page( (int) get_option( 'page_for_posts' ) );
	if ( '' === $cartes && '' === $suivre ) {
		return '';
	}
	return lnb_core_bande(
		'wp-block-lnb-actualites',
		'page',
		(string) $attributs['titre'],
		$suivre,
		( $exemple ? lnb_core_mention_exemple() : '' )
			. ( '' === $cartes ? '' : '<ul class="lnb-publications ' . ( $toutes ? 'lnb-toutes' : 'lnb-carrousel' ) . '">' . $cartes . '</ul>' )
			. ( $toutes ? lnb_core_pages_actualites( $page, (int) ceil( count( $liste ) / $nombre ) ) : '' )
			. ( '' === $lien ? '' : '<div class="wp-block-buttons lnb-apres">' . lnb_core_bouton( $lien, __( 'Toutes les actualités', 'lnb-core' ), '' !== $cartes ) . '</div>' )
	);
}

/**
 * « Précédent, numéros, Suivant ».
 *
 * @param int $page  Page affichée.
 * @param int $total Nombre de pages.
 */
function lnb_core_pages_actualites( int $page, int $total ): string {
	if ( $total < 2 ) {
		return '';
	}
	$numeros = paginate_links(
		array(
			'total'     => $total,
			'current'   => $page,
			'prev_next' => false,
			'mid_size'  => 1,
		)
	);
	return '<nav class="lnb-pagination lnb-apres" aria-label="' . esc_attr__( 'Pages d’actualités', 'lnb-core' ) . '">'
		. ( $page > 1 ? '<a rel="prev" href="' . esc_url( get_pagenum_link( $page - 1, false ) ) . '">' . esc_html__( 'Précédent', 'lnb-core' ) . '</a>' : '' )
		. '<div class="wp-block-query-pagination-numbers">' . $numeros . '</div>'
		. ( $page < $total ? '<a rel="next" href="' . esc_url( get_pagenum_link( $page + 1, false ) ) . '">' . esc_html__( 'Suivant', 'lnb-core' ) . '</a>' : '' )
		. '</nav>';
}

/**
 * WordPress ne compte que les articles : avec les publications, il peut y avoir une page de plus.
 *
 * @param bool     $traite  Déjà décidé.
 * @param WP_Query $requete Requête de la page.
 */
function lnb_core_actualites_derniere_page( $traite, WP_Query $requete ): bool {
	return $traite || ( $requete->is_home() && $requete->is_paged() && ( (int) $requete->get( 'paged' ) - 1 ) * (int) get_option( 'posts_per_page' ) < count( lnb_core_actualites() ) );
}
add_filter( 'pre_handle_404', 'lnb_core_actualites_derniere_page', 10, 2 );
