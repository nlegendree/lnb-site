#!/usr/bin/env node
/**
 * Fait pointer playground/blueprint.json (et les liens d'aperçu du README) vers une branche du dépôt, puis en tire
 * playground/apercu-visiteur.json : le même site, sans connexion, tel qu'un internaute le verra (lien à partager),
 * et playground/apercu-redaction.json : l'administration simplifiée, avec un compte de test.
 *
 * Le blueprint charge le thème, l'extension et le contenu depuis GitHub : chaque branche doit référencer sa propre
 * branche pour que son aperçu montre son propre code. À relancer après toute modification du blueprint.
 *
 * Utilisation : node tools/playground/set-branch.mjs <branche>
 *   (sans argument : la branche git courante)
 */

import { readFile, writeFile } from 'node:fs/promises';
import { execFileSync } from 'node:child_process';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const DEPOT = 'nlegendree/lnb-site';
const BRUT = `https://raw.githubusercontent.com/${DEPOT}/`;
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
await ecrire('apercu-visiteur.json', {
	...blueprint,
	meta: {
		...blueprint.meta,
		title: `${blueprint.meta.title} (visiteur)`,
		description: `${blueprint.meta.description} Sans connexion. Généré par tools/playground/set-branch.mjs, ne pas modifier à la main.`,
	},
	login: false,
	steps: [
		...blueprint.steps,
		// L'import du contenu connecte Playground en administrateur : ici, personne n'est jamais connecté.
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
	steps: [...blueprint.steps, { step: 'login', username: 'redaction', password: 'redaction' }],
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
