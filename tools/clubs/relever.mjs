#!/usr/bin/env node
/**
 * Relève les clubs de la ligue sur le site public de la FFB (fiches des clubs, www.ffbillard.com) et écrit
 * playground/clubs.json : numéro, nom, département, adresse de la salle, site web, billards par type, accès
 * handicapé. noms.json corrige les noms et adresses que la FFB écrit en capitales ou sans accents.
 * Les téléphones et les mails des fiches ne sont ni lus ni gardés : ce sont souvent ceux de personnes.
 *
 * Utilisation (Node 22 ou plus) : node tools/clubs/relever.mjs
 * Derrière un proxy HTTP(S) : NODE_USE_ENV_PROXY=1 node tools/clubs/relever.mjs
 */

import { readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ICI = dirname(fileURLToPath(import.meta.url));
const SORTIE = join(ICI, '..', '..', 'playground', 'clubs.json');
const SITE = 'https://www.ffbillard.com';
const DEPARTEMENTS = {
	Calvados: '/comites/cdb-calvados-14.html',
	Eure: '/comites/cdb-eure-27.html',
	Manche: '/comites/cdb-manche-50.html',
	Orne: '/comites/cdb-orne-61.html',
	'Seine-Maritime': '/comites/cdb-seine-maritime-76.html',
};
/** Libellé de la fiche FFB => clé de clubs.json. */
const BILLARDS = {
	'Carambole 3.10': 'carambole_310',
	'Carambole 2.80': 'carambole_280',
	'Carambole autre': 'carambole_autre',
	Blackball: 'blackball',
	Snooker: 'snooker',
	Américain: 'americain',
};

const ENTITES = { nbsp: ' ', amp: '&', quot: '"', deg: '°', eacute: 'é', egrave: 'è', agrave: 'à', ecirc: 'ê', ccedil: 'ç', rsquo: '’', ocirc: 'ô', icirc: 'î', acirc: 'â', ugrave: 'ù', iuml: 'ï', euml: 'ë', Eacute: 'É', Egrave: 'È' };
const texte = (html) =>
	html
		.replace(/<br\s*\/?>/gi, ', ')
		.replace(/<[^>]+>/g, ' ')
		.replace(/&#0?39;/g, '’')
		.replace(/&(\w+);/g, (entite, nom) => ENTITES[nom] ?? entite)
		.replace(/\s+/g, ' ')
		.replace(/\s+,/g, ',')
		.replace(/^[,\s]+|[,\s]+$/g, '');

async function page(chemin) {
	const reponse = await fetch(SITE + chemin, { headers: { 'User-Agent': 'lnb-site-export/1.0' } });
	if (!reponse.ok) {
		throw new Error(`HTTP ${reponse.status} pour ${chemin}`);
	}
	return new TextDecoder('utf-8').decode(await reponse.arrayBuffer());
}

/** « BILLARD CLUB DE BERNAY » => « Billard Club de Bernay ». */
function capitales(nom) {
	const petits = new Set(['de', 'du', 'des', 'la', 'le', 'les', 'et', 'lès', 'sur']);
	return nom
		.toLocaleLowerCase('fr')
		.split(' ')
		.map((mot, i) => (i && petits.has(mot) ? mot : mot.replace(/(^|[-’'])(\p{L})/gu, (_, a, b) => a + b.toLocaleUpperCase('fr'))))
		.join(' ');
}

/** Lignes « libellé, valeur » de la fiche. */
function lignes(html) {
	const cases = [...html.matchAll(/<div class="colonne_(\d+)[^"]*">([\s\S]*?)<\/div>/g)].map((m) => texte(m[2]));
	const valeurs = {};
	for (let i = 0; i + 1 < cases.length; i += 2) {
		valeurs[cases[i]] ??= cases[i + 1];
	}
	return valeurs;
}

/** Une adresse « Chez M. … » est celle d'une personne, pas d'une salle : elle ne sort pas de la fiche FFB. */
const adresseDeSalle = (adresse) => (/\b(chez|mr?\.|mme|monsieur|madame|r[ée]sidence|appt?|appartement)\b/i.test(adresse) ? '' : adresse);

const noms = JSON.parse(await readFile(join(ICI, 'noms.json'), 'utf8'));
const clubs = [];
for (const [departement, chemin] of Object.entries(DEPARTEMENTS)) {
	const html = await page(chemin);
	const liste = html.slice(html.lastIndexOf('Clubs du d&eacute;partement'));
	const fiches = [...new Set([...liste.matchAll(/href="(\/clubs\/[^"]+-(\d{5})\.html)"/g)].map((m) => m[1]))];
	for (const fiche of fiches) {
		const complet = await page(fiche);
		const debut = complet.indexOf('id="gmap_infos_titre"');
		const infos = complet.slice(debut, debut + 12000);
		const nom = texte(infos.match(/>([^<]*)<\/h2>/)[1]).replace(/^.*?: /, '');
		const v = lignes(infos.replace(/<div class="colonne_\d+ rouge">[\s\S]*?<\/div>/g, ''));
		const numero = v['Club N°'];
		const corrige = noms[numero] ?? {};
		const site = infos.match(/Site Web<\/div>\s*<div[^>]*><a href="(https?:\/\/[^"]+)"/)?.[1] ?? '';
		clubs.push({
			numero,
			nom: corrige.nom ?? capitales(nom),
			departement,
			adresse: corrige.adresse ?? adresseDeSalle(v.Adresse ?? ''),
			code_postal: v['Code postal'] ?? '',
			ville: corrige.ville ?? capitales(v.Ville ?? ''),
			site: corrige.site ?? site,
			fiche_ffb: SITE + fiche,
			acces_handicape: v['Accès handicapé'] === 'Oui',
			billards: Object.fromEntries(Object.entries(BILLARDS).map(([libelle, cle]) => [cle, Number(v[libelle] ?? 0)])),
		});
	}
	console.log(`${departement} : ${fiches.length} clubs`);
}
clubs.sort((a, b) => a.numero.localeCompare(b.numero));
await writeFile(SORTIE, JSON.stringify({ source: SITE, releve_le: new Date().toISOString().slice(0, 10), clubs }, null, '\t') + '\n');
console.log(`${clubs.length} clubs écrits dans playground/clubs.json`);
