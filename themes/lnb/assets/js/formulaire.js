/**
 * Formulaire de contact : liste déroulante aux couleurs du site, et objet choisi d'après l'adresse.
 *
 * 1. Objet : un lien peut mener à /contact/?objet=Formation. Contact Form 7
 *    choisit déjà l'objet si sa liste porte l'option « default:get » ; sinon ce module s'en charge.
 * 2. Liste déroulante : la liste du navigateur est remplacée par la liste du thème (module liste.js).
 *
 * Sans JavaScript, la liste du navigateur reste en place, avec le chevron du thème.
 */

import { ameliorerListe } from 'lnb-liste';

/** Choisit l'option dont la valeur est dans l'adresse (?objet=...), à la casse près. */
function choisirDepuisAdresse( select ) {
	const voulu = new URLSearchParams( window.location.search ).get( select.name );
	if ( ! voulu ) {
		return;
	}
	const option = [ ...select.options ].find( ( o ) => o.value.trim().toLowerCase() === voulu.trim().toLowerCase() );
	if ( option ) {
		select.value = option.value;
	}
}

document.querySelectorAll( '.wpcf7-form select:not([multiple]):not([size])' ).forEach( ( select ) => {
	choisirDepuisAdresse( select );
	ameliorerListe( select );
} );
