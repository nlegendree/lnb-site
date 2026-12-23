<?php
/**
 * Agendas du calendrier (fichiers iCalendar) : on s'y abonne une fois, et le téléphone suit les changements.
 *
 * /calendrier/agenda/saison.ics (toutes les dates), joueur-dupont-jean.ics, club-rouen.ics, et date-….ics pour une seule
 * date. Ils sont écrits à la demande, à partir des mêmes données que la page.
 *
 * @package LNB_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nom et dates d'un agenda, ou rien s'il n'existe pas.
 *
 * @param string $cle « saison », « joueur-… », « club-… » ou « date-… ».
 * @return array{0: string, 1: array<int, array<string, mixed>>}|null
 */
function lnb_core_agenda( string $cle ): ?array {
	$dates = lnb_core_calendrier()['fixtures'] ?? array();
	if ( ! $dates ) {
		return null;
	}
	$index = lnb_core_index_dates();
	if ( 'saison' === $cle ) {
		// Un tour réparti sur plusieurs clubs ne fait qu'une date.
		$tours = array();
		foreach ( $index['tours'] as $rang => $tour ) {
			$tours[ $tour ][] = $rang;
		}
		return array( __( 'LNB | calendrier carambole', 'lnb-core' ), array_map( 'lnb_core_tour', array_values( $tours ) ) );
	}
	[ $quoi, $nom ] = explode( '-', $cle, 2 ) + array( '', '' );
	if ( 'date' === $quoi && isset( $index['dates'][ $nom ] ) ) {
		$tour = lnb_core_date( $nom );
		return array( lnb_core_titre_tour( $tour ), array( $tour ) );
	}
	$sujet = in_array( $quoi, array( 'joueur', 'club' ), true ) ? lnb_core_sujet( $quoi, $nom ) : array();
	if ( ! $sujet ) {
		return null;
	}
	return 'joueur' === $quoi
		? array( 'LNB | ' . $sujet['name'], lnb_core_dates_du_joueur( $sujet ) )
		/* translators: %s: club. */
		: array( sprintf( __( 'LNB | réceptions %s', 'lnb-core' ), $sujet['name'] ), lnb_core_dates_du_club( $sujet ) );
}

/**
 * Texte d'un agenda.
 *
 * @param string                           $cle   Clé de l'agenda.
 * @param string                           $nom   Nom affiché par le téléphone.
 * @param array<int, array<string, mixed>> $dates Dates.
 */
function lnb_core_agenda_texte( string $cle, string $nom, array $dates ): string {
	$texte  = static fn( string $t ): string => str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\\;', '\\,', '\\n' ), $t );
	$recu   = lnb_core_saisons()[ lnb_core_saison() ];
	$tampon = gmdate( 'Ymd\THis\Z', $recu ? $recu : (int) strtotime( 'today UTC' ) );
	$lignes = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Ligue de Normandie de Billard//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . $texte( $nom ), 'REFRESH-INTERVAL;VALUE=DURATION:PT12H', 'X-PUBLISHED-TTL:PT12H' );
	usort( $dates, static fn( array $a, array $b ): int => array( $a['start'], $a['adresse'] ) <=> array( $b['start'], $b['adresse'] ) );
	$club = str_starts_with( $cle, 'club-' );
	$site = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$vus  = array();
	foreach ( $dates as $t ) {
		$rang  = $t['rangs'][0] ?? null;
		$notes = array( $t['poules'] );
		if ( ! empty( $t['convoque'] ) ) {
			$notes[] = __( 'Convoqué.', 'lnb-core' );
		} elseif ( $t['selon'] ) {
			$notes[] = __( 'Selon qualification.', 'lnb-core' );
		}
		$equipes = null === $rang ? array() : lnb_core_calendrier()['fixtures'][ $rang ]['teams'];
		if ( $equipes ) {
			/* translators: %s: équipes. */
			$notes[] = sprintf( __( 'Équipes : %s.', 'lnb-core' ), implode( ', ', $equipes ) );
		}
		$titre = lnb_core_titre_tour( $t );
		if ( ! empty( $t['annule'] ) ) {
			// La date reste dans l'agenda : si elle disparaissait, personne ne saurait que le tour est annulé.
			/* translators: %s: compétition. */
			$titre = sprintf( __( 'Annulé : %s', 'lnb-core' ), $titre );
		} elseif ( $club ) {
			/* translators: %s: compétition. */
			$titre = sprintf( __( 'Réception : %s', 'lnb-core' ), $titre );
		}
		$lieu = $t['clubs'];
		$fin  = (string) array_pop( $lieu );
		$uid  = null === $rang ? $t['adresse'] : lnb_core_index_dates()['tours'][ $rang ];
		// Un club qui reçoit deux fois le même tour a deux dates.
		$vus[ $uid ] = ( $vus[ $uid ] ?? 0 ) + 1;
		$uid        .= $vus[ $uid ] > 1 ? '-' . $vus[ $uid ] : '';
		array_push(
			$lignes,
			'BEGIN:VEVENT',
			// Le tour, et non le club ni le jour : un tour reporté ou déplacé change de place dans l'agenda, sans doublon.
			'UID:' . $uid . '.' . $cle . '@' . $site,
			'DTSTAMP:' . $tampon,
			'DTSTART;VALUE=DATE:' . str_replace( '-', '', $t['start'] ),
			// La fin d'une date « toute la journée » est le lendemain de son dernier jour.
			'DTEND;VALUE=DATE:' . gmdate( 'Ymd', (int) strtotime( $t['end'] . ' 12:00 UTC +1 day' ) ),
			'SUMMARY:' . $texte( $titre ),
			'LOCATION:' . $texte( $lieu ? implode( ', ', $lieu ) . ' ' . __( 'ou', 'lnb-core' ) . ' ' . $fin : $fin ),
			'DESCRIPTION:' . $texte( implode( "\n", array_filter( $notes ) ) ),
			'URL:' . lnb_core_adresse_calendrier( 'date', $t['adresse'] ),
			'TRANSP:TRANSPARENT',
			'END:VEVENT'
		);
	}
	$lignes[] = 'END:VCALENDAR';
	// Une ligne vide (« LOCATION: » sans lieu) n'est pas écrite ; une ligne de plus de 75 octets continue sur la suivante.
	$lignes = array_filter( $lignes, static fn( string $l ): bool => ! in_array( $l, array( 'LOCATION:', 'DESCRIPTION:' ), true ) );
	return implode( "\r\n", array_map( 'lnb_core_agenda_plier', $lignes ) ) . "\r\n";
}

/**
 * Coupe une ligne longue, sans couper un caractère accentué (RFC 5545).
 *
 * @param string $ligne Ligne.
 */
function lnb_core_agenda_plier( string $ligne ): string {
	$morceaux = array();
	while ( strlen( $ligne ) > 75 ) {
		$morceau    = mb_strcut( $ligne, 0, 75, 'UTF-8' );
		$morceaux[] = $morceau;
		$ligne      = ' ' . substr( $ligne, strlen( $morceau ) );
	}
	$morceaux[] = $ligne;
	return implode( "\r\n", $morceaux );
}

/**
 * Envoie un agenda et s'arrête, ou ne fait rien s'il n'existe pas.
 *
 * @param string $cle Clé de l'agenda.
 */
function lnb_core_agenda_envoyer( string $cle ): void {
	$agenda = lnb_core_agenda( $cle );
	if ( null === $agenda ) {
		return;
	}
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="' . sanitize_file_name( $cle ) . '.ics"' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );
	echo lnb_core_agenda_texte( $cle, ...$agenda ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- texte iCalendar, échappé selon sa norme.
	exit;
}
