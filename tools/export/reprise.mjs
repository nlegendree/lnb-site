#!/usr/bin/env node
/**
 * Écrit plugins/lnb-core/donnees/reprise.json, ce que l'écran « Mise en place du site » de LNB Core pose sur le vrai
 * site : pages, articles convertis en blocs et clubs, tels que l'aperçu les montre (playground/content.xml, déjà trié).
 *
 * Restent sur le vrai site : la page Snooker, dont seule l'adresse change, et les photos. Le Design system n'y va pas.
 *
 * Utilisation : node tools/export/reprise.mjs   (après to-wxr.mjs)
 */

import { readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const lire = (chemin) => readFile(join(RACINE, chemin), 'utf8');

const CDATA = '<!\\[CDATA\\[([\\s\\S]*?)\\]\\]>';
const texte = (brut) => brut.replaceAll(']]]]><![CDATA[>', ']]>');
const valeur = (item, balise) => texte(item.match(new RegExp(`<${balise}>(?:${CDATA}|([^<]*))</${balise}>`))?.slice(1).find((v) => v !== undefined) ?? '');

const wxr = await lire('playground/content.xml');
const plan = JSON.parse(await lire('tools/export/adresses.json'));
const tri = JSON.parse(await lire('tools/export/tri.json'));
const releve = wxr.match(/export du ([\d-]+T[\d:]+)/)?.[1];
if (!releve) {
	throw new Error('Date du relevé introuvable dans content.xml.');
}

const reprise = { releve, pages: [], articles: [], clubs: [], retirer: Object.keys(plan.retirer).map(Number), sans_photo: tri.images_ecartees.une.coordonnees };
for (const [item] of wxr.matchAll(/<item>[\s\S]*?<\/item>/g)) {
	const id = Number(valeur(item, 'wp:post_id'));
	const type = valeur(item, 'wp:post_type');
	const commun = { titre: valeur(item, 'title'), slug: valeur(item, 'wp:post_name') };
	const contenu = valeur(item, 'content:encoded');
	const termes = [...item.matchAll(/<category domain="(\w+)" nicename="([^"]*)"><!\[CDATA\[([\s\S]*?)\]\]><\/category>/g)].map(([, taxonomie, slug, nom]) => [taxonomie, slug, nom]);
	if (type === 'page' && id !== 90001) {
		const composition = contenu.trim().match(/^<!-- wp:pattern \{"slug":"([^"]+)"\} \/-->$/)?.[1] ?? '';
		// Une page créée pour la refonte n'a pas encore d'ID sur le vrai site : on la cherche par son adresse.
		reprise.pages.push({ id: id < 90000 ? id : 0, ...commun, parent: Number(valeur(item, 'wp:post_parent')), extrait: valeur(item, 'excerpt:encoded'), composition });
	} else if (type === 'post') {
		reprise.articles.push({ id, contenu, termes });
	} else if (type === 'lnb_club') {
		const metas = Object.fromEntries([...item.matchAll(new RegExp(`<wp:meta_key>${CDATA}</wp:meta_key><wp:meta_value>${CDATA}</wp:meta_value>`, 'g'))].map(([, cle, v]) => [cle, texte(v)]).filter(([, v]) => v !== ''));
		reprise.clubs.push({ ...commun, termes, metas });
	}
}
await writeFile(join(RACINE, 'plugins', 'lnb-core', 'donnees', 'reprise.json'), JSON.stringify(reprise, null, '\t') + '\n');
console.log(`reprise.json : ${reprise.pages.length} pages, ${reprise.articles.length} articles, ${reprise.clubs.length} clubs, ${reprise.retirer.length} pages à retirer`);
