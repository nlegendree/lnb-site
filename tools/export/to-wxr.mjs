#!/usr/bin/env node
/**
 * Génère, à partir de l'export brut de tools/export/data/ (voir export.mjs) et des clubs de playground/clubs.json :
 *   - playground/content.xml (format WXR 1.2, importable par WordPress) : pages, articles et clubs ;
 *   - playground/images.json : les images « à la une » des articles, qui restent sur le site actuel.
 *
 * Pages : IDs d'origine, adresses de tools/export/adresses.json, contenu tiré des compositions du thème (PAGES).
 * Les pages à retirer ne sont pas importées : LNB Core redirige leurs adresses.
 *
 * Articles : IDs, dates, adresses et catégories d'origine. Leur ancien HTML (Elementor) devient des blocs WordPress.
 * Le dépôt est public : tools/export/tri.json liste les articles et les images écartés, et le script s'arrête
 * si un téléphone, un mail ou une adresse personnelle reste dans le résultat.
 *
 * Aucune image n'est téléchargée : elles s'affichent depuis https://billardnormandie.fr.
 *
 * Utilisation : node tools/export/to-wxr.mjs
 */

import { readFile, writeFile } from 'node:fs/promises';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const lire = async (chemin) => JSON.parse(await readFile(join(RACINE, chemin), 'utf8'));

const SITE = 'https://billardnormandie.fr';
const HOTES = /^https?:\/\/(?:www\.)?billardnormandie\.fr/i;

/** Contenu des pages : composition du thème, titre affiché dans le bandeau, et une ligne (extrait). */
const PAGES = {
	7: { composition: 'accueil-contenu', titre: 'Accueil' },
	23: { composition: 'calendrier-contenu', titre: 'Calendrier', extrait: 'Toutes les dates de la saison, par mode de jeu, par club et par joueur.' },
	44: { composition: 'carambole-contenu', titre: 'Carambole', extrait: 'Libre, cadre, bande, 3 bandes, 5 quilles et 4 billes, en individuel et par équipes.' },
	52: { composition: 'snooker-contenu', titre: 'Snooker', extrait: 'Deux divisions régionales, la Coupe de Normandie et les scores en direct sur CueScore.' },
	2298: { composition: 'classements-snooker', titre: 'Classements snooker', extrait: 'Les classements de la ligue et de la fédération, sur CueScore.' },
	46: { composition: 'billards-a-poches-contenu', titre: 'Billards à poches', extrait: 'Le blackball et le billard américain en Normandie.' },
	13: { composition: 'clubs-contenu', titre: 'Clubs', extrait: '22 clubs dans cinq départements.' },
	546: { composition: 'formation-contenu', titre: 'Formation', extrait: 'Apprendre, progresser, encadrer ou arbitrer.' },
	38: { composition: 'ligue-contenu', titre: 'La ligue', extrait: 'Elle organise le billard en Normandie et accompagne ses clubs.' },
	9: { composition: 'presentation-contenu', titre: 'Présentation et rôle', extrait: 'Une instance régionale de la Fédération Française de Billard, depuis 1957.' },
	11: { composition: 'comite-contenu', titre: 'Comité directeur', extrait: 'Les bénévoles qui font vivre la ligue, et leur fonction.' },
	69: { composition: 'documents-contenu', titre: 'Documents', extrait: 'Statuts, comptes rendus, défraiements et prévention.' },
	777: { composition: 'aide-contenu', titre: 'Aide aux clubs', extrait: 'Des documents prêts à l’emploi pour développer son club.' },
	71: { titre: 'Actualités', extrait: 'Les nouvelles de la ligue et de ses clubs.' },
	90001: { composition: 'design-system', titre: 'Design system', extrait: 'Les couleurs, les textes et les éléments du site, sur une page.' },
	90002: { composition: 'mentions-legales', titre: 'Mentions légales', extrait: 'Qui édite ce site, qui l’héberge et ce que deviennent vos données.' },
	90003: { composition: 'politique-de-cookies', titre: 'Politique de cookies', extrait: 'Aucun cookie de mesure d’audience ni de publicité.' },
	90004: { composition: 'contact-contenu', titre: 'Contact', extrait: 'Une question sur une compétition, un club ou la ligue ? Écrivez-nous.' },
	90005: { composition: 'plan-du-site', titre: 'Plan du site', extrait: 'Toutes les pages, sur une seule page.' },
};

/** Catégories de l'ancien site (ID) => catégorie gardée. Les trois « Résultats » n'en font plus qu'une. */
const CATEGORIES = {
	3: ['carambole', 'Carambole'],
	4: ['resultats', 'Résultats'],
	6: ['billards-a-poche', 'Billards à poches'],
	7: ['blackball', 'Blackball'],
	8: ['resultats', 'Résultats'],
	9: ['americain', 'Américain'],
	10: ['resultats', 'Résultats'],
	11: ['snooker', 'Snooker'],
	13: ['administratif', 'Vie de la ligue'],
	15: ['evenement', 'Évènement'],
};

const LIBELLES_BILLARDS = ['carambole_310', 'carambole_280', 'carambole_autre', 'blackball', 'snooker', 'americain'];

/* Textes et balises ------------------------------------------------------------------------------------------ */

const ENTITES = { nbsp: ' ', quot: '"', apos: "'", lt: '<', gt: '>', rsquo: '’', lsquo: '‘', rdquo: '”', ldquo: '“', laquo: '«', raquo: '»', ndash: '–', mdash: '—', hellip: '…', euro: '€', deg: '°' };
const decoder = (texte) =>
	texte
		.replace(/&#(\d+);/g, (_, code) => String.fromCodePoint(Number(code)))
		.replace(/&#x([0-9a-f]+);/gi, (_, code) => String.fromCodePoint(parseInt(code, 16)))
		.replace(/&([a-z]+);/gi, (entite, nom) => ENTITES[nom] ?? entite)
		.replace(/&amp;/g, '&');
const echapper = (texte) => texte.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const attribut = (texte) => echapper(texte).replace(/"/g, '&quot;');
const cdata = (texte) => `<![CDATA[${String(texte ?? '').replaceAll(']]>', ']]]]><![CDATA[>')}]]>`;
const xml = (texte) => String(texte ?? '').replace(/[<>&"']/g, (c) => `&#${c.charCodeAt(0)};`);
const slug = (texte) =>
	texte
		.normalize('NFD')
		.replace(/[\u0300-\u036f]/g, '')
		.toLowerCase()
		.replace(/[^a-z0-9]+/g, '-')
		.replace(/^-|-$/g, '');

const VIDES = new Set(['br', 'img', 'hr', 'input', 'source', 'wbr']);

/** Arbre minimal d'un HTML bien formé (celui de l'API de WordPress) : { balise, attrs, enfants } ou du texte. */
function analyser(html) {
	const racine = { balise: '', attrs: {}, enfants: [] };
	const pile = [racine];
	for (const [, fermante, balise, attrs, texte] of html.replace(/<!--[\s\S]*?-->/g, '').matchAll(/<(\/?)([a-z][a-z0-9]*)((?:"[^"]*"|'[^']*'|[^>"'])*)>|([^<]+)/gi)) {
		if (texte !== undefined) {
			pile.at(-1).enfants.push(decoder(texte));
			continue;
		}
		const nom = balise.toLowerCase();
		if (fermante) {
			const rang = pile.findLastIndex((n) => n.balise === nom);
			if (rang > 0) {
				pile.length = rang;
			}
			continue;
		}
		const noeud = { balise: nom, attrs: {}, enfants: [] };
		for (const [, cle, valeur] of attrs.matchAll(/([a-z-]+)\s*=\s*"([^"]*)"/gi)) {
			noeud.attrs[cle.toLowerCase()] = decoder(valeur);
		}
		pile.at(-1).enfants.push(noeud);
		if (!VIDES.has(nom) && !attrs.trim().endsWith('/')) {
			pile.push(noeud);
		}
	}
	return racine;
}

const chercher = (noeud, balise) =>
	typeof noeud === 'string' ? [] : [...(noeud.balise === balise ? [noeud] : []), ...noeud.enfants.flatMap((e) => chercher(e, balise))];
const texteDe = (noeud) => (typeof noeud === 'string' ? noeud : noeud.enfants.map(texteDe).join(''));

/* Conversion des articles en blocs ---------------------------------------------------------------------------- */

const TELEPHONE = /(?<!\d)(?:\+33[ .]?[1-9]|0[1-9])(?:[ .-]?\d{2}){4}(?!\d)/g;
const MAIL = /[\w.+-]+@[\w-]+(?:\.[\w-]+)+/g;
/** Phrase « Téléphone : … » entière, puis tout numéro ou mail isolé. */
const sansCoordonnees = (texte) =>
	texte
		.replace(/(?:Tél(?:éphone)?|E-?mail)\.?\s*:?\s*(?=[\w+])(?:(?:\+33|0)[\d .-]{8,}|[\w.+-]+@[\w.-]+)\.?/gi, '')
		.replace(TELEPHONE, '')
		.replace(MAIL, '');

/** Adresse d'une image du site actuel, toujours en https ; vide si ce n'en est pas une. */
const image = (src = '') => (HOTES.test(src) && src.includes('/wp-content/uploads/') ? src.replace(HOTES, SITE) : '');

function convertisseur({ anciens, articles, plan }) {
	/** Lien adapté au nouveau site, ou vide s'il ne mène plus nulle part. */
	function lien(href = '') {
		if (/^mailto:|^tel:/i.test(href)) {
			return '/?page_id=90004';
		}
		if (!HOTES.test(href)) {
			return /^https?:\/\/[^/]+\.[a-z]{2,}(\/|$)/i.test(href) && !href.includes('read.html') ? href : '';
		}
		if (href.includes('/wp-content/')) {
			return href.replace(HOTES, SITE);
		}
		const chemin = new URL(href).pathname.replace(/\/?$/, '/');
		const id = plan.anciennes[chemin] ?? anciens.get(chemin);
		if (id) {
			return `/?page_id=${plan.retirer[id]?.vers ?? id}`;
		}
		return articles.has(chemin) ? `/?p=${articles.get(chemin)}` : '';
	}

	function enLigne(noeud) {
		if (typeof noeud === 'string') {
			return echapper(sansCoordonnees(noeud));
		}
		const dedans = noeud.enfants.map(enLigne).join('');
		switch (noeud.balise) {
			case 'br':
				return '<br>';
			case 'b':
			case 'strong':
				return dedans.trim() ? `<strong>${dedans}</strong>` : dedans;
			case 'i':
			case 'em':
				return dedans.trim() ? `<em>${dedans}</em>` : dedans;
			case 'sup':
			case 'sub':
				return `<${noeud.balise}>${dedans}</${noeud.balise}>`;
			case 'a': {
				const href = lien(noeud.attrs.href);
				return href && dedans.trim() ? `<a href="${attribut(href)}">${dedans}</a>` : dedans;
			}
			case 'img':
			case 'iframe':
			case 'script':
			case 'style':
				return '';
			default:
				return dedans;
		}
	}
	const propre = (html) => html.replace(/[\s\u00a0]+/g, ' ').replace(/(?:<br>\s*)+$|^(?:\s*<br>)+/g, '').trim();
	const paragraphe = (html) => {
		// Une adresse seule sur sa ligne devient un lien : WordPress y chargerait sinon le lecteur du service.
		const texte = propre(html).replace(/^(https?:\/\/[^\s<]+)$/, '<a href="$1">$1</a>');
		return texte ? `<!-- wp:paragraph -->\n<p>${texte}</p>\n<!-- /wp:paragraph -->` : '';
	};
	const blocImage = ({ src, alt }) =>
		`<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->\n<figure class="wp-block-image size-large"><img src="${attribut(src)}" alt="${attribut(alt)}"/></figure>\n<!-- /wp:image -->`;

	return function blocs(html, { ecartees = [] }) {
		let rang = 0;
		const images = (noeud) =>
			chercher(noeud, 'img')
				.filter(() => !ecartees.includes(++rang))
				.map((n) => ({ src: image(n.attrs.src), alt: n.attrs.alt && !/\.\w{3,4}$/.test(n.attrs.alt) ? n.attrs.alt : '' }))
				.filter((i) => i.src);
		const sortie = [];
		const poser = (bloc) => bloc && sortie.push(bloc);

		function parcourir(noeud) {
			if (typeof noeud === 'string') {
				return poser(paragraphe(enLigne(noeud)));
			}
			const { balise } = noeud;
			if (['script', 'style', 'svg'].includes(balise)) {
				return;
			}
			if (balise === 'iframe') {
				const video = noeud.attrs.src?.match(/youtube(?:-nocookie)?\.com\/embed\/([\w-]+)/)?.[1];
				return poser(video && paragraphe(`<a href="https://www.youtube.com/watch?v=${video}">Voir la vidéo sur YouTube</a>`));
			}
			if (['ul', 'ol'].includes(balise) && !/blocks-gallery/.test(noeud.attrs.class ?? '')) {
				const lignes = noeud.enfants.filter((e) => e.balise === 'li').map((li) => propre(enLigne(li))).filter(Boolean);
				const ordre = balise === 'ol';
				return poser(
					lignes.length &&
						`<!-- wp:list${ordre ? ' {"ordered":true}' : ''} -->\n<${balise} class="wp-block-list">${lignes.map((l) => `<!-- wp:list-item -->\n<li>${l}</li>\n<!-- /wp:list-item -->`).join('\n')}</${balise}>\n<!-- /wp:list -->`
				);
			}
			if (balise === 'table') {
				const rangees = chercher(noeud, 'tr').map((tr) => tr.enfants.filter((e) => ['td', 'th'].includes(e.balise)).map((c) => propre(enLigne(c))));
				const pleines = rangees.filter((r) => r.some(Boolean));
				const [tete, ...corps] = pleines;
				const ligne = (cellules, t) => `<tr>${cellules.map((c) => `<${t}>${c}</${t}>`).join('')}</tr>`;
				return poser(
					corps.length &&
						`<!-- wp:table -->\n<figure class="wp-block-table"><table class="has-fixed-layout"><thead>${ligne(tete, 'th')}</thead><tbody>${corps.map((r) => ligne(r, 'td')).join('')}</tbody></table></figure>\n<!-- /wp:table -->`
				);
			}
			if (balise === 'ul' || (balise === 'figure' && /blocks-gallery|wp-block-gallery/.test(noeud.attrs.class ?? ''))) {
				const photos = images(noeud);
				return poser(
					photos.length &&
						`<!-- wp:gallery {"linkTo":"none"} -->\n<figure class="wp-block-gallery has-nested-images columns-default is-cropped">${photos.map(blocImage).join('\n')}</figure>\n<!-- /wp:gallery -->`
				);
			}
			if (balise === 'img' || balise === 'figure') {
				if (chercher(noeud, 'table').length) {
					return noeud.enfants.forEach(parcourir);
				}
				return images(noeud).forEach((i) => poser(blocImage(i)));
			}
			if (/^h[1-6]$/.test(balise)) {
				const titre = propre(enLigne(noeud).replace(/<\/?(?:strong|em)>/g, ''));
				return poser(titre && `<!-- wp:heading -->\n<h2 class="wp-block-heading">${titre}</h2>\n<!-- /wp:heading -->`);
			}
			if (balise === 'p') {
				poser(paragraphe(enLigne(noeud)));
				images(noeud).forEach((i) => poser(blocImage(i)));
				return chercher(noeud, 'iframe').forEach(parcourir);
			}
			noeud.enfants.forEach(parcourir);
		}
		analyser(html).enfants.forEach(parcourir);
		return sortie.join('\n\n');
	};
}

/* Fichier WXR -------------------------------------------------------------------------------------------------- */

const element = ({ id, type, titre, lien, contenu = '', extrait = '', date, slug: nom, parent = 0, ordre = 0, termes = [], metas = {} }) => `
	<item>
		<title>${cdata(titre)}</title>
		<link>${xml(lien)}</link>
		<pubDate>${new Date(date.replace(' ', 'T') + 'Z').toUTCString()}</pubDate>
		<dc:creator>${cdata('lnb')}</dc:creator>
		<guid isPermaLink="false">${xml(`${SITE}/?p=${id}`)}</guid>
		<description></description>
		<content:encoded>${cdata(contenu)}</content:encoded>
		<excerpt:encoded>${cdata(extrait)}</excerpt:encoded>
		<wp:post_id>${id}</wp:post_id>
		<wp:post_date>${cdata(date)}</wp:post_date>
		<wp:post_date_gmt>${cdata(date)}</wp:post_date_gmt>
		<wp:comment_status>${cdata('closed')}</wp:comment_status>
		<wp:ping_status>${cdata('closed')}</wp:ping_status>
		<wp:post_name>${cdata(nom)}</wp:post_name>
		<wp:status>${cdata('publish')}</wp:status>
		<wp:post_parent>${parent}</wp:post_parent>
		<wp:menu_order>${ordre}</wp:menu_order>
		<wp:post_type>${cdata(type)}</wp:post_type>
		<wp:post_password>${cdata('')}</wp:post_password>
		<wp:is_sticky>0</wp:is_sticky>${termes.map(([domaine, s, n]) => `\n\t\t<category domain="${domaine}" nicename="${xml(s)}">${cdata(n)}</category>`).join('')}${Object.entries(metas)
			.map(([cle, valeur]) => `\n\t\t<wp:postmeta><wp:meta_key>${cdata(cle)}</wp:meta_key><wp:meta_value>${cdata(valeur)}</wp:meta_value></wp:postmeta>`)
			.join('')}
	</item>`;

/** Ce qu'un dépôt public ne doit jamais contenir. */
function verifier(nom, texte) {
	const sansLiens = texte.replace(/https?:\/\/[^\s"<>\]]+/g, '');
	const trouves = [...(sansLiens.match(TELEPHONE) ?? []), ...(sansLiens.match(MAIL) ?? []), ...(sansLiens.match(/\bappartement \d+|\bChez M/gi) ?? [])];
	if (trouves.length) {
		throw new Error(`${nom} contient des coordonnées personnelles : ${trouves.length} trouvée(s). Compléter tools/export/tri.json.`);
	}
}

async function main() {
	const [pages, articles, medias, resume, plan, tri, { clubs }] = await Promise.all(
		['tools/export/data/pages.json', 'tools/export/data/posts.json', 'tools/export/data/media.json', 'tools/export/data/summary.json', 'tools/export/adresses.json', 'tools/export/tri.json', 'playground/clubs.json'].map(lire)
	);
	const date = resume.exported_at.slice(0, 19).replace('T', ' ');
	const chemin = (url) => new URL(url).pathname;

	const oubliees = pages.filter((p) => !plan.pages[p.id] && !plan.retirer[p.id]);
	if (oubliees.length) {
		throw new Error(`Pages sans destination dans adresses.json : ${oubliees.map((p) => p.id).join(', ')}`);
	}

	const ecartes = new Set(Object.values(tri.articles_ecartes).flat());
	const sansUne = new Set(Object.values(tri.images_ecartees.une).flat());
	const retenus = articles.filter((a) => a.status === 'publish' && !ecartes.has(a.id));
	const blocs = convertisseur({
		plan,
		anciens: new Map(pages.map((p) => [chemin(p.link), p.id])),
		articles: new Map(retenus.map((a) => [chemin(a.link), a.id])),
	});

	const items = [];
	// Les parents avant les enfants.
	for (const [id, { slug: nom, parent, chemin: adresse }] of Object.entries(plan.pages).sort(([, a], [, b]) => (a.parent > 0) - (b.parent > 0))) {
		const { composition, titre, extrait } = PAGES[id];
		items.push(element({ id, type: 'page', titre, lien: SITE + adresse, date, slug: nom, parent, extrait, contenu: composition ? `<!-- wp:pattern {"slug":"lnb/${composition}"} /-->` : '' }));
	}

	for (const article of retenus) {
		const ecartees = Object.values(tri.images_ecartees.contenu).flatMap((liste) => liste[article.id] ?? []);
		const termes = new Map(article.categories.filter((c) => CATEGORIES[c]).map((c) => [CATEGORIES[c][0], ['category', ...CATEGORIES[c]]]));
		items.push(
			element({
				id: article.id,
				type: 'post',
				titre: decoder(article.title.rendered).replace(/\s+/g, ' ').trim(),
				lien: article.link,
				date: article.date.replace('T', ' '),
				slug: decodeURIComponent(article.slug),
				contenu: blocs(article.content.rendered, { ecartees }),
				termes: termes.size ? [...termes.values()] : [['category', 'administratif', 'Vie de la ligue']],
			})
		);
	}

	clubs.forEach((club, i) => {
		const disciplines = [
			club.billards.carambole_310 + club.billards.carambole_280 + club.billards.carambole_autre && ['lnb_discipline', 'carambole', 'Carambole'],
			club.billards.snooker && ['lnb_discipline', 'snooker', 'Snooker'],
			club.billards.blackball && ['lnb_discipline', 'blackball', 'Blackball'],
			club.billards.americain && ['lnb_discipline', 'americain', 'Américain'],
		].filter(Boolean);
		items.push(
			element({
				id: 91000 + i + 1,
				type: 'lnb_club',
				titre: club.nom,
				lien: `${SITE}/clubs/${slug(club.nom)}/`,
				date,
				slug: slug(club.nom),
				termes: [['lnb_departement', slug(club.departement), club.departement], ...disciplines],
				metas: {
					lnb_numero: club.numero,
					lnb_adresse: club.adresse,
					lnb_code_postal: club.code_postal,
					lnb_ville: club.ville,
					lnb_site: club.site,
					lnb_fiche_ffb: club.fiche_ffb,
					lnb_acces_handicape: club.acces_handicape ? '1' : '',
					...Object.fromEntries(LIBELLES_BILLARDS.map((cle) => [`lnb_billards_${cle}`, club.billards[cle] || ''])),
				},
			})
		);
	});

	const wxr = `<?xml version="1.0" encoding="UTF-8" ?>
<!-- Contenu de l'aperçu, généré par tools/export/to-wxr.mjs. Ne pas modifier à la main. -->
<!-- Source : ${SITE}/ , export du ${resume.exported_at} -->
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/"
>
<channel>
	<title>Ligue de Normandie de Billard</title>
	<link>${SITE}</link>
	<description>Contenu public du site actuel, trié pour l'aperçu de la refonte</description>
	<pubDate>${new Date(resume.exported_at).toUTCString()}</pubDate>
	<language>fr-FR</language>
	<wp:wxr_version>1.2</wp:wxr_version>
	<wp:base_site_url>${SITE}</wp:base_site_url>
	<wp:base_blog_url>${SITE}</wp:base_blog_url>
	<wp:author>
		<wp:author_id>1</wp:author_id>
		<wp:author_login>${cdata('lnb')}</wp:author_login>
		<wp:author_email>${cdata('')}</wp:author_email>
		<wp:author_display_name>${cdata('Ligue de Normandie de Billard')}</wp:author_display_name>
		<wp:author_first_name>${cdata('')}</wp:author_first_name>
		<wp:author_last_name>${cdata('')}</wp:author_last_name>
	</wp:author>
${items.join('\n')}
</channel>
</rss>
`;

	// Images à la une : l'aperçu les affiche depuis le site actuel (playground/apercu.php).
	const parId = new Map(medias.map((m) => [m.id, m]));
	const unes = retenus
		.filter((a) => a.featured_media && !sansUne.has(a.id) && image(parId.get(a.featured_media)?.source_url))
		.map((a) => {
			const m = parId.get(a.featured_media);
			const { width, height, sizes = {} } = m.media_details;
			return {
				article: a.id,
				id: m.id,
				type: m.mime_type,
				fichier: decodeURI(image(m.source_url)).split('/uploads/')[1],
				largeur: width,
				hauteur: height,
				tailles: Object.fromEntries(['medium', 'medium_large', 'large'].filter((t) => sizes[t]).map((t) => [t, { file: decodeURI(sizes[t].source_url).split('/').at(-1), width: sizes[t].width, height: sizes[t].height, 'mime-type': sizes[t].mime_type }])),
			};
		});
	const json = JSON.stringify(unes, null, '\t') + '\n';

	verifier('content.xml', wxr);
	verifier('images.json', json.replaceAll(/"(?:fichier|file)": "[^"]*"/g, ''));
	await writeFile(join(RACINE, 'playground', 'content.xml'), wxr);
	await writeFile(join(RACINE, 'playground', 'images.json'), json);
	console.log(`content.xml : ${Object.keys(plan.pages).length} pages, ${retenus.length} articles sur ${articles.length} (${ecartes.size} écartés), ${clubs.length} clubs`);
	console.log(`images.json : ${unes.length} images à la une`);
}

main().catch((erreur) => {
	console.error('Échec de la génération :', erreur.message);
	process.exit(1);
});
