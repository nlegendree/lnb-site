#!/usr/bin/env node
/**
 * Fabrique playground/instantane.zip : le site d'aperçu tout installé (thème, extensions, français, contenu et base de
 * données). Les liens à partager (apercu-visiteur.json, apercu-redaction.json) n'ont plus que ce fichier à charger.
 *
 * Le site est construit par le blueprint complet (playground/blueprint.json), avec les fichiers du dossier de travail.
 * À relancer après toute modification du thème, de l'extension ou de playground/, avant le commit : sinon les liens
 * partagés montrent l'ancien site. set-branch.mjs le rappelle quand l'instantané est dépassé.
 *
 * Utilisation : node tools/playground/instantane.mjs
 * Derrière un proxy HTTP(S) : NODE_USE_ENV_PROXY=1 node tools/playground/instantane.mjs
 */

import { copyFile, mkdtemp, readFile, rm, stat, writeFile } from 'node:fs/promises';
import { spawnSync } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { EMPREINTE, INSTANTANE, RACINE, blueprintLocal, empreinte } from './commun.mjs';

const blueprint = await blueprintLocal();
blueprint.steps.push({
	step: 'runPHP',
	code: `<?php
require '/wordpress/wp-load.php';
// Les stages inventés partent d'aujourd'hui : ils sont refaits à l'ouverture de l'aperçu.
foreach ( get_posts( array( 'post_type' => array( 'lnb_stage', 'lnb_formateur', 'lnb_inscription' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
	wp_delete_post( $id, true );
}
$contenu = '/wordpress/wp-content';
$pdo     = new PDO( 'sqlite:' . include $contenu . '/database/db-path.php' );
$pdo->exec( "DELETE FROM wp_options WHERE option_name LIKE '\\_transient%' ESCAPE '\\' OR option_name LIKE '\\_site\\_transient%' ESCAPE '\\'" );
@unlink( '/tmp/base.sqlite' );
$pdo->exec( "VACUUM INTO '/tmp/base.sqlite'" );
$zip = new ZipArchive();
$zip->open( '/lnb-instantane/instantane.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE );
$zip->addFile( '/tmp/base.sqlite', 'lnb-instantane/base.sqlite' );
$zip->addFromString( 'lnb-instantane/origine.txt', home_url() );
foreach ( array( 'themes/lnb', 'plugins/lnb-core', 'plugins/contact-form-7', 'mu-plugins/lnb-apercu.php', 'languages', 'uploads' ) as $dossier ) {
	$chemin = $contenu . '/' . $dossier;
	if ( is_file( $chemin ) ) {
		$zip->addFile( $chemin, $dossier );
		continue;
	}
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $chemin, FilesystemIterator::SKIP_DOTS ) ) as $f ) {
		// WordPress lit les traductions en .l10n.php : les .po et .mo font double emploi.
		if ( 'languages' === $dossier && ( 'po' === $f->getExtension() || ( 'mo' === $f->getExtension() && is_file( substr( $f->getPathname(), 0, -2 ) . 'l10n.php' ) ) ) ) {
			continue;
		}
		$zip->addFile( $f->getPathname(), substr( $f->getPathname(), strlen( $contenu ) + 1 ) );
	}
}
$zip->close();`,
});

const travail = await mkdtemp(join(tmpdir(), 'lnb-instantane-'));
const fichier = join(travail, 'blueprint.json');
await writeFile(fichier, JSON.stringify(blueprint));
console.log('Construction du site complet…');
const resultat = spawnSync(
	'npx',
	[
		'--yes',
		'@wp-playground/cli@latest',
		'run-blueprint',
		`--php=${blueprint.preferredVersions.php}`,
		`--blueprint=${fichier}`,
		`--mount=${RACINE}:/lnb-src`,
		`--mount=${join(RACINE, 'themes', 'lnb')}:/wordpress/wp-content/themes/lnb`,
		`--mount=${join(RACINE, 'plugins', 'lnb-core')}:/wordpress/wp-content/plugins/lnb-core`,
		`--mount=${travail}:/lnb-instantane`,
	],
	{ stdio: 'inherit' }
);
const zip = join(travail, 'instantane.zip');
const taille = await stat(zip).then((s) => s.size).catch(() => 0);
if (resultat.status !== 0 || !taille) {
	console.error('Échec : aucun instantané produit (voir les messages de Playground ci-dessus).');
	process.exit(1);
}
await copyFile(zip, INSTANTANE);
await writeFile(EMPREINTE, (await empreinte()) + '\n');
await rm(travail, { recursive: true, force: true });
console.log(`Instantané écrit : playground/instantane.zip (${(taille / 1e6).toFixed(1)} Mo).`);
