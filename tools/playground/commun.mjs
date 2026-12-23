/** Ce que partagent les scripts de l'aperçu. */

import { createHash } from 'node:crypto';
import { readFile, readdir } from 'node:fs/promises';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

export const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
export const DEPOT = 'nlegendree/lnb-site';
export const BRUT = `https://raw.githubusercontent.com/${DEPOT}/`;
export const INSTANTANE = join(RACINE, 'playground', 'instantane.zip');
export const EMPREINTE = join(RACINE, 'playground', 'instantane.txt');

/** Le blueprint complet, dont le thème, l'extension et le contenu viennent du dossier de travail (monté dans /lnb-src). */
export async function blueprintLocal() {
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
	return { ...blueprint, login: false };
}

/** Empreinte de tout ce qui fait l'instantané : change dès qu'un de ces fichiers change. La branche visée n'y compte pas. */
export async function empreinte() {
	const fichiers = [];
	for (const dossier of ['themes/lnb', 'plugins/lnb-core', 'playground']) {
		for (const f of await readdir(join(RACINE, dossier), { recursive: true, withFileTypes: true })) {
			const chemin = relative(RACINE, join(f.parentPath, f.name));
			if (f.isFile() && !/^playground\/(instantane\.|apercu-)/.test(chemin)) {
				fichiers.push(chemin);
			}
		}
	}
	const somme = createHash('sha256');
	for (const chemin of fichiers.sort()) {
		let contenu = await readFile(join(RACINE, chemin));
		if (chemin === 'playground/blueprint.json') {
			contenu = contenu.toString().replace(/"ref": "[^"]+"/g, '').replace(/(lnb-site\/)\S+?(\/playground\/)/g, '$1$2');
		}
		somme.update(chemin).update('\0').update(contenu).update('\0');
	}
	return somme.digest('hex');
}
