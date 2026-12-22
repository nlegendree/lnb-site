<?php
/**
 * Relève les tournois de snooker à venir sur CueScore, pour plugins/lnb-core/donnees/tournois-snooker.json : ce que montre
 * la page Calendrier avant la première lecture du site. À lancer à la main : php tools/export/tournois.php
 *
 * @package LNB_Core
 */

define( 'ABSPATH', __DIR__ );
foreach ( array( 'add_action', 'add_filter' ) as $lnb_vide ) {
	eval( "function $lnb_vide() {}" ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- hors de WordPress.
}
require dirname( __DIR__, 2 ) . '/plugins/lnb-core/includes/snooker.php';

$lnb_lire = static function ( string $url ): string {
	sleep( 8 ); // Demandé par le robots.txt de CueScore.
	return (string) shell_exec( 'curl -fsSL -m 30 -A Mozilla/5.0 ' . escapeshellarg( $url ) );
};
$lnb_an    = (int) gmdate( 'Y' ) - ( (int) gmdate( 'n' ) < 8 ? 1 : 0 );
$lnb_liste = lnb_core_snooker_lire_liste( $lnb_lire( LNB_CORE_CUESCORE . '?season=' . $lnb_an ) );
foreach ( $lnb_liste as $lnb_numero => $lnb_tournoi ) {
	if ( $lnb_tournoi['fin'] >= gmdate( 'Y-m-d' ) ) {
		$lnb_liste[ $lnb_numero ]['club'] = lnb_core_snooker_lire_club( $lnb_lire( $lnb_tournoi['url'] ) );
	}
	echo $lnb_tournoi['debut'], ' ', implode( ' | ', array_map( 'strval', lnb_core_snooker_nom( $lnb_tournoi['nom'] ) ) ), ' | ', $lnb_liste[ $lnb_numero ]['club'] ?? '', "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- console.
}
if ( $lnb_liste ) {
	file_put_contents( dirname( __DIR__, 2 ) . '/plugins/lnb-core/donnees/tournois-snooker.json', json_encode( $lnb_liste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
}
