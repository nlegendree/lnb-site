/**
 * Contenu d'un autre site (agenda et plans Google de la page Snooker), affiché seulement après accord, au clic.
 *
 * L'accord est gardé six mois dans le navigateur (localStorage, pas de cookie) et se retire dans la page Politique de
 * cookies (bloc data-lnb-service="choix"). Sans accord, aucune requête ne part vers cet autre site.
 */
const SERVICES = {
	google: { cle: 'lnb-services', nom: 'Google' },
};
const DUREE = 183 * 24 * 60 * 60 * 1000;

const serviceDe = ( nom ) => SERVICES[ nom ] || SERVICES.google;

function lire( { cle } ) {
	try {
		const date = JSON.parse( localStorage.getItem( cle ) || 'null' );
		return typeof date === 'number' && Date.now() - date < DUREE;
	} catch {
		return false;
	}
}

function garder( { cle }, oui ) {
	try {
		if ( oui ) {
			localStorage.setItem( cle, JSON.stringify( Date.now() ) );
		} else {
			localStorage.removeItem( cle );
		}
	} catch {
		// Navigation privée stricte : l'accord ne vaut que pour cette page.
	}
}

function afficher( bloc, focus = false ) {
	const cadre = document.createElement( 'iframe' );
	cadre.title = bloc.dataset.lnbTitre;
	cadre.loading = 'lazy';
	cadre.src = bloc.dataset.lnbSrc;
	bloc.querySelector( '.lnb-service-cadre' ).replaceWith( cadre );
	if ( focus ) {
		cadre.focus();
	}
}

document.querySelectorAll( '[data-lnb-src]' ).forEach( ( bloc ) => {
	const service = serviceDe( bloc.dataset.lnbService );
	if ( lire( service ) ) {
		afficher( bloc );
		return;
	}
	const cadre = bloc.querySelector( '.lnb-service-cadre' );
	cadre.hidden = false;
	cadre.querySelector( 'button' ).addEventListener( 'click', () => {
		garder( service, true );
		afficher( bloc, true );
	} );
} );

document.querySelectorAll( '[data-lnb-service="choix"]' ).forEach( ( bloc ) => {
	const service = serviceDe( bloc.dataset.lnbChoix );
	const etat = document.createElement( 'p' );
	const bouton = document.createElement( 'button' );
	etat.setAttribute( 'role', 'status' );
	bouton.type = 'button';
	bouton.className = 'wp-element-button';
	const dire = () => {
		const oui = lire( service );
		etat.textContent = oui ? `Vous avez accepté les contenus de ${ service.nom }.` : `Vous n’avez pas accepté les contenus de ${ service.nom }.`;
		bouton.textContent = oui ? 'Retirer mon accord' : `Accepter les contenus de ${ service.nom }`;
	};
	bouton.addEventListener( 'click', () => {
		garder( service, ! lire( service ) );
		dire();
	} );
	bloc.append( etat, bouton );
	bloc.hidden = false;
	dire();
} );
