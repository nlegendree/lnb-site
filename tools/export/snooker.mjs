#!/usr/bin/env node
/**
 * Copie de la page Snooker du site actuel, pour l'aperçu : playground/snooker.html (contenu et styles) et
 * playground/snooker/ (polices). La page est tenue par le responsable du snooker : elle est reprise à l'identique.
 *
 * Le script ouvre la page dans un navigateur, garde les règles CSS qui s'appliquent à son contenu, et les enferme sous
 * .lnb-copie. Seules différences voulues : pas d'e-mail ni de téléphone (le bouton mène à la page Contact), l'agenda
 * et les plans Google demandent l'accord de l'internaute, les animations d'entrée sont retirées.
 *
 * Utilisation (Playwright installé) : node tools/export/snooker.mjs, puis node tools/export/to-wxr.mjs
 */

import { mkdir, writeFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const { chromium } = createRequire(import.meta.url)('playwright');
const RACINE = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const SITE = 'https://billardnormandie.fr';

const navigateur = await chromium.launch();
const page = await navigateur.newPage({ viewport: { width: 1440, height: 900 } });
await page.goto(`${SITE}/snooker/`, { waitUntil: 'load', timeout: 90000 });

const { html, css } = await page.evaluate(async (site) => {
	const CLASSE = 'elementor-52';
	// Le contenu tel que le serveur l'envoie, avant que les scripts d'Elementor ne le changent.
	const source = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
	const racine = document.querySelector(`.${CLASSE}`);
	const propre = source.querySelector(`.${CLASSE}`);
	const banniere = source.querySelector('.entry-content, .post-thumbnail, .wp-post-image')?.ownerDocument.querySelector('img.wp-post-image');

	/* Styles ---------------------------------------------------------------------------------------------------- */
	const tous = [racine, ...racine.querySelectorAll('*'), ...propre.querySelectorAll('*'), propre];
	const ancetres = [];
	for (let n = racine.parentElement; n && n !== document.documentElement; n = n.parentElement) {
		ancetres.unshift(n);
	}
	const garder = (selecteur) => {
		const nu = selecteur.replace(/::?(?:before|after|placeholder|first-letter|hover|focus|active|visited|focus-visible|-[\w-]+)(?![\w(-])/g, '').trim() || '*';
		try {
			return tous.some((e) => e.matches(nu));
		} catch {
			return false;
		}
	};
	const enfermer = (selecteur) => '.lnb-copie ' + selecteur.replace(/^html\s+/, '').replace(/^body(?=[\s.>])/, '.lnb-copie-page');
	const lire = (regles) => {
		let texte = '';
		for (const regle of regles) {
			if (regle instanceof CSSStyleRule) {
				const selecteurs = regle.selectorText.split(/,(?![^(]*\))/).map((s) => s.trim()).filter((s) => !/^(?:html|body)$/.test(s) && garder(s));
				if (selecteurs.length && regle.style.length) {
					texte += `${selecteurs.map(enfermer).join(',')}{${regle.style.cssText}}\n`;
				}
			} else if (regle instanceof CSSMediaRule) {
				const dedans = lire(regle.cssRules);
				texte += dedans && `@media ${regle.conditionText}{${dedans}}\n`;
			}
		}
		return texte;
	};
	let css = '';
	for (const feuille of document.styleSheets) {
		if (feuille.href?.startsWith(site) || !feuille.href) {
			try {
				css += lire(feuille.cssRules);
			} catch {
				// Feuille d'un autre site : polices seulement.
			}
		}
	}
	const herite = getComputedStyle(racine.parentElement);
	css =
		`.lnb-copie{${['font-family', 'font-size', 'font-weight', 'color', 'letter-spacing', 'text-align', 'box-sizing'].map((p) => `${p}:${herite.getPropertyValue(p)}`).join(';')};line-height:${parseFloat(herite.lineHeight) / parseFloat(herite.fontSize)}}\n` +
		// Les réglages du thème de la ligue pour les titres et les paragraphes s'arrêtent à la copie.
		'.lnb-copie :is(h1,h2,h3,h4,h5,h6){color:inherit;font-family:inherit;font-style:inherit;font-stretch:normal;line-height:inherit;letter-spacing:normal;word-spacing:normal;text-wrap:wrap}\n.lnb-copie :is(p,ul){max-width:none}\n' +
		css.replace(/url\("(?!data:|https?:)([^"]+)"\)/g, 'none').replaceAll('http://billardnormandie.fr', site);

	/* Contenu --------------------------------------------------------------------------------------------------- */
	propre.querySelectorAll('script, style').forEach((e) => e.remove());
	propre.querySelectorAll('.elementor-invisible').forEach((e) => e.classList.remove('elementor-invisible'));
	propre.querySelectorAll('*').forEach((e) => {
		for (const { name } of [...e.attributes]) {
			if (/^data-|^on|^role$|^itemprop$/.test(name) && name !== 'data-element_type') {
				e.removeAttribute(name);
			}
		}
		if (e.srcset) {
			e.setAttribute('srcset', e.getAttribute('srcset').replaceAll('http://billardnormandie.fr', site));
		}
		for (const cle of ['href', 'src', 'poster']) {
			const valeur = e.getAttribute(cle);
			if (valeur) {
				e.setAttribute(cle, valeur.replace(/^https?:\/\/(?:www\.)?billardnormandie\.fr/, site).replace(/^(?:mailto|tel):.*/, '/?page_id=90004&objet=Snooker#formulaire'));
			}
		}
	});
	propre.querySelectorAll('a[target="_blank"]').forEach((a) => a.setAttribute('rel', 'noopener'));
	propre.querySelectorAll('video').forEach((v) => {
		v.removeAttribute('autoplay');
		v.setAttribute('preload', 'none');
	});
	propre.querySelectorAll('iframe').forEach((cadre) => {
		const agenda = cadre.src.includes('calendar.google');
		const titre = agenda ? 'Agenda du snooker' : `Plan : ${cadre.getAttribute('aria-label')}`;
		const bloc = document.createElement('div');
		bloc.className = `lnb-service lnb-copie-${agenda ? 'agenda' : 'plan'}`;
		bloc.dataset.lnbService = agenda ? 'google-agenda' : 'google-plans';
		bloc.dataset.lnbSrc = cadre.getAttribute('src');
		bloc.dataset.lnbTitre = titre;
		bloc.innerHTML = `<div class="lnb-service-cadre" hidden><p>${agenda ? 'Cet agenda vient' : 'Ce plan vient'} de Google, qui peut déposer des cookies.</p><button type="button" class="wp-element-button">${agenda ? 'Afficher l’agenda' : 'Afficher le plan'}</button></div>`;
		const lien = document.createElement('noscript');
		lien.innerHTML = `<a href="${bloc.dataset.lnbSrc.replace('&output=embed', '')}">${titre}</a>`;
		bloc.append(lien);
		cadre.replaceWith(bloc);
	});
	propre.querySelectorAll('.elementor-image-carousel').forEach((c) => c.classList.add('lnb-carrousel', 'lnb-copie-carrousel'));
	propre.querySelectorAll('img').forEach((img, i) => i > 1 && img.setAttribute('loading', 'lazy'));

	// Les éléments qui entourent le contenu, sans rien d'eux que leurs classes : des règles en dépendent.
	let interieur = (banniere ? `<img class="lnb-copie-banniere" src="${banniere.src.replace(/^http:/, 'https:')}" alt="Snooker, compétition régionale">` : '') + propre.outerHTML;
	for (const a of ancetres.reverse()) {
		interieur = `<div class="${a === document.body ? 'lnb-copie-page ' : ''}${a.className}">${interieur}</div>`;
	}
	// WordPress changerait les tirets, les points de suspension et les apostrophes du texte : on les protège.
	const proteger = (texte) => texte.replaceAll(' - ', ' &#45; ').replaceAll('...', '&#46;&#46;&#46;').replaceAll("'", '&#39;');
	return { html: interieur.replace(/>\s+</g, '> <').replace(/[ \t\n]+/g, ' ').replace(/>[^<]+</g, proteger), css };
}, SITE);
await navigateur.close();

const ajouts = await import('node:fs/promises').then((fs) => fs.readFile(join(RACINE, 'tools', 'export', 'snooker.css'), 'utf8'));
await mkdir(join(RACINE, 'playground'), { recursive: true });
await writeFile(join(RACINE, 'playground', 'snooker.html'), `<style>\n${css}${ajouts}</style>\n<div class="lnb-copie">${html}</div>\n`);
console.log(`snooker.html : ${Math.round((css.length + html.length) / 1024)} Ko`);
