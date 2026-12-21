/**
 * Panneaux qui montent du bas de l'écran sur téléphone (filtres, classe lnb-panneau) :
 * on les referme en les tirant vers le bas, par la poignée ou n'importe où quand le panneau est tout en haut,
 * comme dans les applications. Sans JavaScript, la croix et un toucher hors du panneau les referment.
 */

const telephone = window.matchMedia( '(max-width: 767px)' );
const lent = window.matchMedia( '(prefers-reduced-motion: reduce)' );
const FEUILLES = '.lnb-panneau[popover]';
const SEUIL = 90; // Pixels tirés vers le bas pour refermer.

let geste = null;

function remettre( feuille ) {
	feuille.style.removeProperty( 'translate' );
	feuille.style.removeProperty( 'transition' );
}

/** Une liste qui défile à l'intérieur du panneau garde la main tant qu'elle n'est pas revenue tout en haut. */
function listeDefilee( cible, feuille ) {
	for ( let e = cible; e && e !== feuille; e = e.parentElement ) {
		if ( e.scrollTop > 0 ) {
			return true;
		}
	}
	return false;
}

document.addEventListener(
	'touchstart',
	( e ) => {
		geste = null;
		if ( ! telephone.matches || e.touches.length !== 1 ) {
			return;
		}
		const feuille = e.target.closest?.( FEUILLES );
		if ( ! feuille || ! feuille.matches( ':popover-open' ) || feuille.scrollTop > 0 || listeDefilee( e.target, feuille ) ) {
			return;
		}
		geste = { feuille, y: e.touches[ 0 ].clientY, temps: e.timeStamp, ecart: 0, tire: false };
	},
	{ passive: true }
);

document.addEventListener(
	'touchmove',
	( e ) => {
		if ( ! geste ) {
			return;
		}
		const ecart = e.touches[ 0 ].clientY - geste.y;
		if ( ! geste.tire ) {
			if ( ecart < -6 ) {
				geste = null; // Vers le haut : le panneau défile normalement.
				return;
			}
			if ( ecart < 6 ) {
				return;
			}
			geste.tire = true;
			geste.feuille.style.transition = 'none';
		}
		e.preventDefault();
		geste.ecart = Math.max( 0, ecart );
		geste.feuille.style.translate = `0 ${ geste.ecart }px`;
	},
	{ passive: false }
);

function finir( e ) {
	const g = geste;
	geste = null;
	if ( ! g?.tire ) {
		return;
	}
	const { feuille, ecart } = g;
	const vitesse = ecart / Math.max( 1, e.timeStamp - g.temps );
	const duree = lent.matches ? 0 : 200;
	feuille.style.transition = duree ? `translate ${ duree }ms ease` : 'none';
	if ( e.type === 'touchend' && ( ecart > SEUIL || vitesse > 0.6 ) ) {
		feuille.style.translate = '0 100%';
		setTimeout( () => {
			feuille.hidePopover();
			remettre( feuille );
		}, duree );
	} else {
		feuille.style.translate = '0 0';
		setTimeout( () => remettre( feuille ), duree );
	}
}

document.addEventListener( 'touchend', finir );
document.addEventListener( 'touchcancel', finir );
