#!/usr/bin/env node
/**
 * Fichiers déposés sur le site actuel (comptes rendus, règlements, stages...) => plugins/lnb-core/donnees/archives.json,
 * montrés par LNB Core dans la page Documents, « Archives du site ». Les fichiers restent à leur adresse d'origine.
 *
 * Lit l'export brut (export.mjs), garde le libellé des anciennes pages, et vérifie chaque fichier (taille, date).
 *
 * Utilisation : NODE_USE_ENV_PROXY=1 node tools/export/archives.mjs
 */

import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const SITE = 'https://billardnormandie.fr';
const lire = async (nom) => JSON.parse(await readFile(join(RACINE, 'tools', 'export', 'data', nom), 'utf8'));

/** Dossier => pages de l'ancien site, et ce que l'adresse du fichier doit contenir. */
const DOSSIERS = [
	['Assemblées générales', [75], /AG[_-]|assemblee/i],
	['Comptes rendus du comité directeur', [75], /CR/],
	['Règlements', [79], /r[eè]glement/i],
	['Développement et équipe technique', [79], /ETR|d[eé]veloppement|candidature/i],
	['Défraiements', [79], /d[eé]fraiement/i],
	['Prévention des violences', [79], /violence/i],
	['Mesures sanitaires, 2021 et 2022', [79], /sanitaire/i],
	['Feuilles de match, 2020 à 2022', [77, 69], /./],
	['Stages de 2020', [546], /./],
	['Aide aux clubs', [777], /./],
	['Calendriers 2019-2020', [23, 19], /./],
];
/** Libellés illisibles ou absents sur l'ancien site. */
const NOMS = {
	'24-LNB-LNB-Projet-Règlement-Carambole-2022-2023.docx': 'Règlement carambole 2022-2023',
	'LNB-Règlement-Chpt-5-Quilles-2019.docx': 'Règlement, chapitre 5 Quilles',
	'conventionviolencessexsport_plaket.pdf': 'Prévention contre les violences sexuelles',
	'LNB-plan-de-développement-du-Billard-en-Normandie-2023.pdf': 'Plan de développement du billard en Normandie 2023',
	'2020-2021_lnb_poule_de_3_a_6_version_5_3.xltm': 'Poule de 3 à 6, 2020-2021',
	'2020-2021_lnb_ranking_6_joueurs_version_7_7.xltm': 'Ranking 6 joueurs, 2020-2021',
	'2020-2021_lnb_ranking_9_joueurs_version_8_6.xltm': 'Ranking 9 joueurs, 2020-2021',
	'2020-2021_lnb_ranking_12_joueurs_version_9_5.xltm': 'Ranking 12 joueurs, 2020-2021',
	'2020-2021_cdf_jds_par_equipe_version_08.xltm': 'Jeux de série par équipes, 2020-2021',
	'2020-2021_cdf_3_bandes_par_equipe_version_7.xltm': '3 Bandes par équipes, 2020-2021',
	'2021-2022_cdf_3_bandes_par_equipe_version_7_1_du_01-10-20211.xlsx': '3 Bandes par équipes, 2021-2022',
	'doc-Stage-R3R4_150220_JP.docx': 'Libre R4 et R3, Rouen, 15 février 2020',
	'doc-Stage-J-F_3_220220_PM.docx': 'Libre débutants, Le Havre, 22 février 2020',
	'doc-Stage-cadre_070320_PM.docx': 'Libre et cadre, La Saussaye, 7 mars 2020',
	'doc-Stage-1b_290220_JP.docx': '1 Bande, Lisieux, 29 février 2020',
	'doc-Stage-1b_110420_JP.docx': '1 Bande, Cany-Barville, 11 avril 2020',
	'doc-affiche-3-B_040420_VL.docx': '3 Bandes, Saint-Marcel, 4 avril 2020',
	'4-Projet-Bernay.pptx': 'Projet de développement du club de Bernay',
	'9-LNB-EXEMPLAIRE-DON.docx': 'Dons : exemplaire de reçu',
	'8-LNB-explicatif-DON.docx': 'Dons : explications',
	'5-Plaquette-2018-BasiCompta-CDOS-76.pdf': 'BasiCompta : plaquette 2018',
	'6-presentation-Basic-Compta.docx': 'BasiCompta : présentation',
	'7-LNB-Déplacement-Billard-vierge.xlsx': 'Fiche de déplacement',
	'LNB-PROJET-Calendrier-Carambole-2019-2020-V3.xlsx': 'Calendrier carambole 2019-2020, projet',
	'LNB-CalendrierCarambole2019-2020V6.pdf': 'Calendrier carambole 2019-2020',
};
const pages = new Map((await lire('pages.json')).map((p) => [p.id, p.content.rendered]));
const texte = (html) =>
	html
		.replace(/<[^>]+>/g, ' ')
		.replace(/&#8217;|&rsquo;/g, '’')
		.replace(/&nbsp;/g, ' ')
		.replace(/&amp;/g, '&')
		.replace(/\s+/g, ' ')
		.trim();

const vus = new Set();
const sortie = [];
for (const [dossier, sources, filtre] of DOSSIERS) {
	const fichiers = [];
	for (const [, href, libelle] of sources.flatMap((id) => [...pages.get(id).matchAll(/<a [^>]*href="([^"]*)"[^>]*>([\s\S]*?)<\/a>/g)])) {
		let url = href.replace(/^#+/, '').replace(/^https?:\/\/(?:www\.)?billardnormandie\.fr/, SITE);
		if (url.endsWith('/assemblee_generale_lnb_2018/')) {
			url = `${SITE}/wp-content/uploads/2019/09/Assemblee_generale_LNB_2018.zip`;
		}
		const nom = decodeURI(url).split('/').at(-1);
		if (!url.startsWith(SITE) || !/\.\w{3,4}$/.test(nom) || !filtre.test(nom) || vus.has(url)) {
			continue;
		}
		vus.add(url);
		const reponse = await fetch(encodeURI(decodeURI(url)), { method: 'HEAD' });
		if (!reponse.ok) {
			console.warn(`Absent (${reponse.status}) : ${nom}`);
			continue;
		}
		const propre = texte(libelle)
			.replace(/^Compte rendu(?: réunion)? du comité directeur du 0?/i, 'Compte rendu du ')
			.replace(/^Compte rendu du 1 /, 'Compte rendu du 1er ')
			.replace(/^PV de l['’]assemblée générale (\d{4}) \( ?(.*?) ?\)$/, 'Assemblée générale $1, $2')
			.replace(/février2022/, 'février 2022')
			.replace(/ (Avril|Aout|Mars|Novembre|Décembre|Octobre|Février)\b/g, (m) => m.toLowerCase().replace('aout', 'août'));
		fichiers.push({
			nom: NOMS[nom] ?? propre,
			fichier: encodeURI(decodeURI(url)).slice(SITE.length),
			taille: Number(reponse.headers.get('content-length')) || 0,
			date: new Date(reponse.headers.get('last-modified') ?? 0).toISOString().slice(0, 10),
		});
	}
	sortie.push({ dossier, fichiers });
	console.log(dossier, ':', fichiers.map((f) => f.nom).join(' | '));
}
await mkdir(join(RACINE, 'plugins', 'lnb-core', 'donnees'), { recursive: true });
await writeFile(join(RACINE, 'plugins', 'lnb-core', 'donnees', 'archives.json'), JSON.stringify(sortie, null, '\t') + '\n');
