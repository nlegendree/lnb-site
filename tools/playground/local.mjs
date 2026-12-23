#!/usr/bin/env node
/**
 * Lance l'aperçu sur cet ordinateur, avec les fichiers du dossier de travail (pas encore envoyés sur GitHub) :
 * le même blueprint, dont le thème, l'extension et le contenu viennent du dépôt local.
 *
 * Utilisation : node tools/playground/local.mjs [port]   (9400 par défaut, arrêt avec Ctrl+C)
 * Derrière un proxy HTTP(S) : NODE_USE_ENV_PROXY=1 node tools/playground/local.mjs
 */

import { mkdtemp, writeFile } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { RACINE, blueprintLocal } from './commun.mjs';

const blueprint = await blueprintLocal();
const fichier = join(await mkdtemp(join(tmpdir(), 'lnb-apercu-')), 'blueprint.json');
await writeFile(fichier, JSON.stringify(blueprint));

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
