/**
 * Contenu d'un autre site (publications Facebook ; agenda et plans Google de la page Snooker), affiché seulement après accord, au clic.
 *
 * L'accord est gardé six mois dans le navigateur (localStorage, pas de cookie) et se retire dans la page Politique de
 * cookies (bloc data-lnb-service="choix"). Sans accord, aucune requête ne part vers cet autre site.
 */
const SERVICES = {
	google: { cle: 'lnb-services', nom: 'Google' },
	facebook: { cle: 'lnb-services-facebook', nom: 'Facebook' },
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

/**
 * Facebook dessine son cadre à la largeur demandée dans l'adresse (180 à 500 px) : on lui donne celle du bloc, et une
 * hauteur moindre que l'écran, pour qu'il reste toujours de la page autour où faire défiler.
 */
function dimensionner( bloc, cadre ) {
	const largeur = Math.max( 180, Math.min( 500, Math.floor( bloc.clientWidth ) ) );
	if ( cadre.src && Math.abs( cadre.offsetWidth - largeur ) <= 24 ) {
		return;
	}
	const hauteur = Math.max( 360, Math.min( 600, Math.floor( window.innerHeight * 0.65 ) ) );
	const adresse = new URL( bloc.dataset.lnbSrc );
	adresse.searchParams.set( 'width', String( largeur ) );
	adresse.searchParams.set( 'height', String( hauteur ) );
	cadre.style.width = `${ largeur }px`;
	cadre.style.height = `${ hauteur }px`;
	cadre.src = adresse.href;
}

function afficher( bloc, focus = false ) {
	const cadre = document.createElement( 'iframe' );
	const facebook = 'facebook' === bloc.dataset.lnbService;
	cadre.title = bloc.dataset.lnbTitre;
	cadre.loading = 'lazy';
	if ( ! facebook ) {
		cadre.src = bloc.dataset.lnbSrc;
	}
	bloc.querySelector( '.lnb-service-cadre' ).replaceWith( cadre );
	if ( facebook ) {
		dimensionner( bloc, cadre );
		let attente;
		window.addEventListener( 'resize', () => {
			clearTimeout( attente );
			attente = setTimeout( () => dimensionner( bloc, cadre ), 400 );
		} );
	}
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
