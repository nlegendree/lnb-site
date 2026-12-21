#!/usr/bin/env node
/**
 * Export du contenu public du site actuel de la ligue, par son API REST.
 *
 * Lit les pages, articles, médias et catégories (100 par requête, en suivant
 * l'en-tête X-WP-TotalPages), avec une pause de 300 ms entre deux requêtes,
 * et enregistre le JSON brut dans tools/export/data/ (jamais committé).
 *
 * Utilisation (Node 22 ou plus, sans dépendance) :
 *   node tools/export/export.mjs
 * Derrière un proxy HTTP(S), sur Node >= 22.21 :
 *   NODE_USE_ENV_PROXY=1 node tools/export/export.mjs
 */

import { mkdir, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const SITE = 'https://billardnormandie.fr/';
const TYPES = ['pages', 'posts', 'media', 'categories'];
const PER_PAGE = 100;
const PAUSE_MS = 300;
const RETRIES = 3;
const DATA_DIR = join(dirname(fileURLToPath(import.meta.url)), 'data');

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/** Construit l'URL d'une route REST au format ?rest_route= (compatible permaliens simples). */
function restUrl(route, params = {}) {
	const url = new URL(SITE);
	url.searchParams.set('rest_route', route);
	for (const [key, value] of Object.entries(params)) {
		url.searchParams.set(key, String(value));
	}
	return url;
}

/** Requête GET avec quelques nouvelles tentatives en cas d'erreur réseau ou serveur. */
async function get(url) {
	let lastError;
	for (let attempt = 1; attempt <= RETRIES; attempt++) {
		try {
			const response = await fetch(url, {
				headers: { Accept: 'application/json', 'User-Agent': 'lnb-site-export/1.0' },
			});
			if (!response.ok) {
				throw new Error(`HTTP ${response.status} pour ${url}`);
			}
			return { body: await response.json(), headers: response.headers };
		} catch (error) {
			lastError = error;
			if (attempt < RETRIES) {
				await sleep(PAUSE_MS * 2 ** attempt);
			}
		}
	}
	throw lastError;
}

/** Récupère toutes les pages de résultats d'une collection REST. */
async function exportCollection(type) {
	const items = [];
	let totalPages = 1;
	for (let page = 1; page <= totalPages; page++) {
		const { body, headers } = await get(restUrl(`/wp/v2/${type}`, { per_page: PER_PAGE, page }));
		totalPages = Number(headers.get('x-wp-totalpages')) || 1;
		items.push(...body);
		process.stdout.write(`  ${type} : page ${page}/${totalPages} (${items.length} éléments)\n`);
		await sleep(PAUSE_MS);
	}
	return items;
}

async function main() {
	await mkdir(DATA_DIR, { recursive: true });

	console.log(`Export de ${SITE}`);
	const { body: index } = await get(restUrl('/'));
	const site = {
		name: index.name,
		description: index.description,
		url: index.url,
		home: index.home,
		timezone_string: index.timezone_string,
		gmt_offset: index.gmt_offset,
		namespaces: index.namespaces,
	};
	await writeFile(join(DATA_DIR, 'site.json'), JSON.stringify(site, null, '\t'));
	await sleep(PAUSE_MS);

	const summary = { exported_at: new Date().toISOString(), site: SITE, counts: {} };
	for (const type of TYPES) {
		const items = await exportCollection(type);
		await writeFile(join(DATA_DIR, `${type}.json`), JSON.stringify(items, null, '\t'));
		summary.counts[type] = items.length;
	}
	await writeFile(join(DATA_DIR, 'summary.json'), JSON.stringify(summary, null, '\t'));

	console.log('Terminé :', summary.counts);
}

main().catch((error) => {
	console.error('Échec de l\'export :', error.message);
	process.exit(1);
});
