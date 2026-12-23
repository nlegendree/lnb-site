#!/usr/bin/env node
/**
 * Fait pointer playground/blueprint.json (et les liens d'aperçu du README) vers une branche du dépôt, puis en tire
 * playground/apercu-visiteur.json : le même site, sans connexion, tel qu'un internaute le verra (lien à partager),
 * et playground/apercu-redaction.json : l'administration simplifiée, avec un compte de test.
 *
 * Ces deux aperçus sont rapides : ils n'ont que playground/instantane.zip à charger (tools/playground/instantane.mjs).
 *
 * Le blueprint charge le thème, l'extension et le contenu depuis GitHub : chaque branche doit référencer sa propre
 * branche pour que son aperçu montre son propre code. À relancer après toute modification du blueprint.
 *
 * Utilisation : node tools/playground/set-branch.mjs <branche>
 *   (sans argument : la branche git courante)
 */

import { readFile, writeFile } from 'node:fs/promises';
import { execFileSync } from 'node:child_process';
import { join } from 'node:path';
import { BRUT, DEPOT, EMPREINTE, RACINE, empreinte } from './commun.mjs';

const PLAYGROUND = join(RACINE, 'playground');

const branche = process.argv[2] ?? execFileSync('git', ['rev-parse', '--abbrev-ref', 'HEAD'], { cwd: RACINE, encoding: 'utf8' }).trim();
if (!/^[\w./-]+$/.test(branche)) {
	console.error(`Nom de branche invalide : ${branche}`);
	process.exit(1);
}
const ecrire = (nom, contenu) => writeFile(join(PLAYGROUND, nom), JSON.stringify(contenu, null, '\t') + '\n');

const blueprint = JSON.parse(await readFile(join(PLAYGROUND, 'blueprint.json'), 'utf8'));
let changements = 0;
for (const etape of blueprint.steps) {
	for (const source of [etape.themeData, etape.pluginData, etape.file, etape.data]) {
		if (source?.resource === 'git:directory' && source.url === `https://github.com/${DEPOT}`) {
			source.ref = branche;
			changements++;
		} else if (source?.resource === 'url' && source.url.startsWith(BRUT)) {
			source.url = `${BRUT}${branche}/playground/${source.url.split('/playground/')[1]}`;
			changements++;
		}
	}
}
await ecrire('blueprint.json', blueprint);

// Les liens à partager : l'instantané remplace toutes les installations et l'import.
const rapide = [
	{
		step: 'unzip',
		progress: { caption: 'Chargement du site' },
		zipFile: { resource: 'url', url: `${BRUT}${branche}/playground/instantane.zip` },
		extractToPath: '/wordpress/wp-content',
	},
	{
		step: 'runPHP',
		progress: { caption: 'Ouverture du site' },
		code: [
			"<?php $source = '/wordpress/wp-content/lnb-instantane';",
			"copy( $source . '/base.sqlite', include '/wordpress/wp-content/database/db-path.php' );",
			"require '/wordpress/wp-load.php'; global $wpdb, $wp_db_version; $origine = file_get_contents( $source . '/origine.txt' );",
			// L'instantané a été fabriqué à une autre adresse.
			"$wpdb->query( $wpdb->prepare( 'UPDATE %i SET post_content = REPLACE( REPLACE( post_content, %s, %s ), %s, %s )', $wpdb->posts, $origine, home_url(), substr( $origine, 7 ), preg_replace( '#^https?://#', '', home_url() ) ) );",
			// WordPress a pu être mis à jour depuis.
			"if ( (int) get_option( 'db_version' ) !== (int) $wp_db_version ) { require_once ABSPATH . 'wp-admin/includes/upgrade.php'; wp_upgrade(); }",
			'lnb_apercu_stages();',
		].join(' '),
	},
];
await ecrire('apercu-visiteur.json', {
	...blueprint,
	meta: {
		...blueprint.meta,
		title: `${blueprint.meta.title} (visiteur)`,
		description: `${blueprint.meta.description} Sans connexion. Généré par tools/playground/set-branch.mjs, ne pas modifier à la main.`,
	},
	login: false,
	steps: [
		...rapide,
		// Playground peut se connecter en administrateur : ici, personne n'est jamais connecté.
		{
			step: 'writeFile',
			path: '/wordpress/wp-content/mu-plugins/lnb-visiteur.php',
			data: "<?php add_filter( 'determine_current_user', '__return_zero', PHP_INT_MAX );",
		},
	],
});

await ecrire('apercu-redaction.json', {
	...blueprint,
	meta: {
		...blueprint.meta,
		title: `${blueprint.meta.title} (rédaction)`,
		description: `${blueprint.meta.description} Administration simplifiée. Généré par tools/playground/set-branch.mjs, ne pas modifier à la main.`,
	},
	landingPage: '/wp-admin/',
	login: false,
	steps: [...rapide, { step: 'login', username: 'redaction', password: 'redaction' }],
});

const lien = (fichier, options = '') => `https://playground.wordpress.net/?blueprint-url=${BRUT}${branche}/playground/${fichier}${options}`;
const webmestre = lien('blueprint.json');
// mode=seamless : le site seul, sans l'interface de Playground ; storage=temp : rien n'est sauvegardé.
const visiteur = lien('apercu-visiteur.json', '&mode=seamless&storage=temp');
const redaction = lien('apercu-redaction.json');
const readme = join(RACINE, 'README.md');
const texte = await readFile(readme, 'utf8');
await writeFile(
	readme,
	texte
		.replace(/(<!-- apercu-visiteur -->\n).*?(<!-- \/apercu-visiteur -->)/s, `$1${visiteur}\n$2`)
		.replace(/(<!-- apercu-redaction -->\n).*?(<!-- \/apercu-redaction -->)/s, `$1${redaction}\n$2`)
		.replace(/(<!-- apercu -->\n).*?(<!-- \/apercu -->)/s, `$1${webmestre}\n$2`)
);

console.log(`${changements} références mises à jour vers la branche « ${branche} ».`);
console.log(visiteur);
console.log(redaction);
console.log(webmestre);
if ((await empreinte()) !== (await readFile(EMPREINTE, 'utf8').catch(() => '')).trim()) {
	console.warn('\nL\'instantané est dépassé : les liens à partager montrent l\'ancien site. Lancer node tools/playground/instantane.mjs');
}
