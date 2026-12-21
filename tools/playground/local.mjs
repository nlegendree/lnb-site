#!/usr/bin/env node
/**
 * Lance l'aperçu sur cet ordinateur, avec les fichiers du dossier de travail (pas encore envoyés sur GitHub) :
 * le même blueprint, dont le thème, l'extension et le contenu viennent du dépôt local.
 *
 * Utilisation : node tools/playground/local.mjs [port]   (9400 par défaut, arrêt avec Ctrl+C)
 * Derrière un proxy HTTP(S) : NODE_USE_ENV_PROXY=1 node tools/playground/local.mjs
 */

import { mkdtemp, readFile, writeFile } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const BRUT = 'https://raw.githubusercontent.com/nlegendree/lnb-site/';
const blueprint = JSON.parse(await readFile(join(RACINE, 'playground', 'blueprint.json'), 'utf8'));

const local = (source) => (source?.resource === 'url' && source.url.startsWith(BRUT) ? { resource: 'vfs', path: `/lnb-src/playground/${source.url.split('/playground/')[1]}` } : source);
blueprint.steps = blueprint.steps.map((etape) => {
	if (etape.themeData?.resource === 'git:directory') {
		return { step: 'activateTheme', themeFolderName: 'lnb' };
	}
	if (etape.pluginData?.resource === 'git:directory') {
		return { step: 'activatePlugin', pluginPath: 'lnb-core/lnb-core.php' };
	}
	return { ...etape, ...(etape.file && { file: local(etape.file) }), ...(etape.data && { data: local(etape.data) }) };
});
const fichier = join(await mkdtemp(join(tmpdir(), 'lnb-apercu-')), 'blueprint.json');
await writeFile(fichier, JSON.stringify({ ...blueprint, login: false }));

const enfant = spawn(
	'npx',
	[
		'--yes',
		'@wp-playground/cli@latest',
		'server',
		`--port=${process.argv[2] ?? 9400}`,
		`--php=${blueprint.preferredVersions.php}`,
		`--blueprint=${fichier}`,
		`--mount=${RACINE}:/lnb-src`,
		`--mount=${join(RACINE, 'themes', 'lnb')}:/wordpress/wp-content/themes/lnb`,
		`--mount=${join(RACINE, 'plugins', 'lnb-core')}:/wordpress/wp-content/plugins/lnb-core`,
	],
	{ stdio: 'inherit' }
);
enfant.on('exit', (code) => process.exit(code ?? 0));
