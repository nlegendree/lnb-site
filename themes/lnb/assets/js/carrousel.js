/**
 * Rangées de cartes sur téléphone (classe lnb-carrousel) : elles défilent au doigt (CSS, aimantées sur chaque carte),
 * et ce module ajoute un point par carte dessous, plein pour la carte affichée. Un point touché amène sa carte.
 * Tout tient à l'écran, ou sur ordinateur : pas de points. Sans JavaScript, les rangées défilent quand même.
 * Même composant que sur le site du BCS.
 */
const doux = window.matchMedia( '(prefers-reduced-motion: no-preference)' );

function carrousel( rangee ) {
	const cartes = [ ...rangee.children ];
	if ( cartes.length < 2 ) {
		return;
	}
	const points = document.createElement( 'div' );
	points.className = 'lnb-carrousel__points';
	points.setAttribute( 'role', 'group' );
	points.setAttribute( 'aria-label', 'Choisir la carte affichée' );
	points.append(
		...cartes.map( ( carte, i ) => {
			const point = document.createElement( 'button' );
			const titre = carte.querySelector( 'h3, time' )?.textContent.trim();
			point.type = 'button';
			point.setAttribute( 'aria-label', `${ titre || 'Carte' } (${ i + 1 } sur ${ cartes.length })` );
			point.addEventListener( 'click', () =>
				rangee.scrollTo( { left: carte.offsetLeft - cartes[ 0 ].offsetLeft, behavior: doux.matches ? 'smooth' : 'auto' } )
			);
			return point;
		} )
	);
	rangee.after( points );

	const etat = () => {
		const fin = rangee.scrollWidth - rangee.clientWidth;
		points.hidden = fin <= 4;
		const ecarts = cartes.map( ( c ) => Math.abs( Math.min( c.offsetLeft - cartes[ 0 ].offsetLeft, fin ) - rangee.scrollLeft ) );
		const actif = rangee.scrollLeft >= fin - 4 ? cartes.length - 1 : ecarts.indexOf( Math.min( ...ecarts ) );
		[ ...points.children ].forEach( ( p, i ) => p.setAttribute( 'aria-current', String( i === actif ) ) );
	};
	rangee.addEventListener( 'scroll', etat, { passive: true } );
	new ResizeObserver( etat ).observe( rangee );
	etat();
}

document.querySelectorAll( '.lnb-carrousel' ).forEach( carrousel );
