/**
 * Cookies : la fenêtre de choix, et les contenus d'autres sites (agenda et plans Google, vidéos).
 *
 * À la première visite, une fenêtre en bas de l'écran propose « Tout refuser », « Tout accepter » et « Personnaliser ».
 * Le choix est gardé six mois dans le navigateur (localStorage, pas de cookie), puis la question est reposée. « Gérer les
 * cookies », dans le pied de page, et la page Politique de cookies rouvrent les réglages.
 *
 * Un contenu d'un autre site attend dans un cadre (classe lnb-service, voir lnb_service() et lnb_proteger_cadres()). Il
 * n'est chargé qu'après accord : celui de la fenêtre, ou le bouton du cadre, qui vaut accord pour ce service. La question
 * n'est jamais posée deux fois. Sans JavaScript : ni fenêtre, ni contenu, mais le lien vers l'autre site.
 */
const CLE = 'lnb-cookies';
const DUREE = 183 * 24 * 60 * 60 * 1000;

const donnees = JSON.parse( document.getElementById( 'wp-script-module-data-lnb-cookies' )?.textContent || '{}' );
const { services = {}, textes = {}, politique = '' } = donnees;

/* Mémoire du choix : { date, choix: { service: true | false } } ----------------------------------------------- */

function lire() {
	try {
		const garde = JSON.parse( localStorage.getItem( CLE ) || 'null' );
		return garde?.choix && Date.now() - garde.date < DUREE ? garde : null;
	} catch {
		return null;
	}
}

let memoire = lire();
const accepte = ( service ) => memoire?.choix[ service ] === true;
const tous = ( oui ) => Object.fromEntries( Object.keys( services ).map( ( s ) => [ s, oui ] ) );

function garder( choix ) {
	memoire = { date: Date.now(), choix: { ...tous( false ), ...choix } };
	try {
		localStorage.setItem( CLE, JSON.stringify( memoire ) );
	} catch {
		// Navigation privée stricte : le choix ne vaut que pour cette page.
	}
	appliquer();
}

/* Contenus d'autres sites ------------------------------------------------------------------------------------- */

function charger( bloc ) {
	if ( bloc.querySelector( 'iframe' ) ) {
		return;
	}
	const cadre = document.createElement( 'iframe' );
	cadre.title = bloc.dataset.lnbTitre;
	cadre.loading = 'lazy';
	cadre.allowFullscreen = true;
	cadre.src = bloc.dataset.lnbSrc;
	bloc.querySelector( '.lnb-service-cadre' ).hidden = true;
	bloc.prepend( cadre );
}

function decharger( bloc ) {
	bloc.querySelector( 'iframe' )?.remove();
	bloc.querySelector( '.lnb-service-cadre' ).hidden = false;
}

const blocs = [ ...document.querySelectorAll( '[data-lnb-src]' ) ];
blocs.forEach( ( bloc ) => {
	bloc.querySelector( '.lnb-service-cadre button' ).addEventListener( 'click', () => {
		garder( { ...memoire?.choix, [ bloc.dataset.lnbService ]: true } );
		fermer();
		bloc.querySelector( 'iframe' ).focus();
	} );
} );

/** Met la page en accord avec le choix : cadres chargés ou retirés, état de la page Politique de cookies. */
function appliquer() {
	blocs.forEach( ( bloc ) => ( accepte( bloc.dataset.lnbService ) ? charger : decharger )( bloc ) );
	document.querySelectorAll( '.lnb-cookies-etat' ).forEach( ( liste ) => {
		liste.replaceChildren(
			...Object.entries( services ).map( ( [ cle, { nom } ] ) => {
				const etat = element( 'strong', '', memoire ? textes[ accepte( cle ) ? 'accepte' : 'refuse' ] : textes.attente );
				return element( 'li', '', element( 'span', '', nom ), etat );
			} )
		);
		liste.hidden = false;
	} );
}

/* Fenêtre ----------------------------------------------------------------------------------------------------- */

function element( balise, classe, ...contenu ) {
	const e = document.createElement( balise );
	if ( classe ) {
		e.className = classe;
	}
	e.append( ...contenu );
	return e;
}

function bouton( texte, action, contour = false ) {
	const b = element( 'button', 'wp-block-button__link wp-element-button', texte );
	b.type = 'button';
	b.addEventListener( 'click', action );
	return element( 'div', `wp-block-button${ contour ? ' is-style-outline' : '' }`, b );
}

let fenetre;
let origine; // Ce qui a ouvert les réglages, pour y rendre le focus.

function construire() {
	const titre = element( 'h2', '', textes.titre );
	titre.id = 'lnb-cookies-titre';
	const texte = element( 'p', '', textes.texte );
	if ( politique ) {
		const lien = element( 'a', '', textes.plus );
		lien.href = politique;
		texte.append( ' ', lien );
	}
	const reglages = element( 'ul', 'lnb-cookies-reglages' );
	for ( const [ cle, { nom, aide } ] of Object.entries( services ) ) {
		const coche = element( 'input' );
		coche.type = 'checkbox';
		coche.name = cle;
		coche.setAttribute( 'role', 'switch' );
		reglages.append( element( 'li', '', element( 'label', '', coche, element( 'span', '', element( 'strong', '', nom ), element( 'span', '', aide ) ) ) ) );
	}
	const personnaliser = bouton( textes.personnaliser, () => regler( true ), true );
	const enregistrer = bouton(
		textes.enregistrer,
		() => choisir( Object.fromEntries( [ ...reglages.querySelectorAll( 'input' ) ].map( ( c ) => [ c.name, c.checked ] ) ) ),
		true
	);
	const actions = element(
		'div',
		'lnb-cookies-actions',
		bouton( textes.refuser, () => choisir( tous( false ) ) ),
		bouton( textes.accepter, () => choisir( tous( true ) ) ),
		personnaliser,
		enregistrer
	);
	fenetre = element( 'section', 'lnb-cookies', element( 'div', '', titre, texte ), reglages, actions );
	fenetre.setAttribute( 'aria-labelledby', titre.id );
	fenetre.regler = ( ouverts ) => {
		reglages.hidden = ! ouverts;
		personnaliser.hidden = ouverts;
		enregistrer.hidden = ! ouverts;
		reglages.querySelectorAll( 'input' ).forEach( ( c ) => ( c.checked = accepte( c.name ) ) );
	};
	// En tête de page pour le clavier et les lecteurs d'écran, en bas de l'écran pour les yeux.
	document.body.prepend( fenetre );
}

function regler( focus = false ) {
	fenetre.regler( true );
	if ( focus ) {
		fenetre.querySelector( 'input' ).focus();
	}
}

function ouvrir() {
	if ( ! fenetre ) {
		construire();
	}
	fenetre.hidden = false;
	fenetre.regler( false );
}

function fermer() {
	if ( ! fenetre || fenetre.hidden ) {
		return;
	}
	fenetre.hidden = true;
	origine?.focus();
	origine = null;
}

function choisir( choix ) {
	garder( choix );
	fermer();
}

document.addEventListener( 'click', ( e ) => {
	const lien = e.target.closest( '.lnb-gerer-cookies' );
	if ( lien ) {
		e.preventDefault();
		ouvrir();
		origine = lien;
		regler( true );
	}
} );

// Échap referme les réglages rouverts sans rien changer ; à la première visite, un choix est attendu.
document.addEventListener( 'keydown', ( e ) => {
	if ( e.key === 'Escape' && memoire && fenetre?.contains( document.activeElement ) ) {
		fermer();
	}
} );

appliquer();
if ( ! memoire && Object.keys( services ).length ) {
	ouvrir();
}
