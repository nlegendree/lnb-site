/**
 * Menu sur téléphone : il se ferme en fondu, à la même vitesse qu'il s'ouvre (0,2 s, voir style.css).
 *
 * WordPress retire le menu d'un coup : on retient l'ordre de fermer (croix ou touche Échap) le temps du fondu, puis on
 * le lui rend. Sans JavaScript, ou en mouvement réduit, rien ne change.
 */
const reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );

document.querySelectorAll( '.lnb-menu' ).forEach( ( menu ) => {
	const panneau = menu.querySelector( '.wp-block-navigation__responsive-container' );
	const croix = menu.querySelector( '.wp-block-navigation__responsive-container-close' );
	if ( ! panneau || ! croix ) {
		return;
	}
	let rendu = false;

	function fermer( e ) {
		if ( rendu || reduit.matches || ! panneau.classList.contains( 'is-menu-open' ) ) {
			return;
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		if ( panneau.classList.contains( 'lnb-se-ferme' ) ) {
			return;
		}
		panneau.classList.add( 'lnb-se-ferme' );
		const fondu = panneau.getAnimations().map( ( a ) => a.finished );
		Promise.allSettled( fondu ).then( () => {
			rendu = true;
			croix.click();
			rendu = false;
			// WordPress retire ses classes juste après : la nôtre part avec elles, sans que le menu réapparaisse.
			const fin = () => ( panneau.classList.contains( 'is-menu-open' ) ? requestAnimationFrame( fin ) : panneau.classList.remove( 'lnb-se-ferme' ) );
			fin();
		} );
	}

	croix.addEventListener( 'click', fermer, true );
	window.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key ) {
			fermer( e );
		}
	}, true );
} );
