/**
 * Menu sur téléphone : il se ferme en fondu, à la même vitesse qu'il s'ouvre (0,2 s, voir style.css).
 *
 * WordPress retire le menu d'un coup : on retient l'ordre de fermer (croix ou touche Échap) le temps du fondu, puis on
 * le lui rend. Sans JavaScript, ou en mouvement réduit, rien ne change.
 *
 * « La ligue » y déplie ses pages, avec un chevron qui se retourne. Repliée au départ, sauf sur une de ses pages. Le
 * dépliage de WordPress n'est pas repris : il replie la liste dès qu'on touche ailleurs, et la ligne visée se déplace.
 */
const reduit = window.matchMedia( '(prefers-reduced-motion: reduce)' );

document.querySelectorAll( '.lnb-menu' ).forEach( ( menu ) => {
	const panneau = menu.querySelector( '.wp-block-navigation__responsive-container' );
	const croix = menu.querySelector( '.wp-block-navigation__responsive-container-close' );
	if ( ! panneau || ! croix ) {
		return;
	}
	menu.classList.add( 'lnb-repliable' );
	menu.querySelectorAll( '.has-child' ).forEach( ( rubrique ) => {
		const bouton = rubrique.querySelector( '.wp-block-navigation-submenu__toggle' );
		const ouverte = () => panneau.classList.contains( 'is-menu-open' );
		const dire = () => bouton.setAttribute( 'aria-expanded', String( rubrique.classList.contains( 'lnb-deplie' ) ) );
		rubrique.classList.toggle( 'lnb-deplie', !! rubrique.querySelector( '.current-menu-item' ) );
		bouton.addEventListener( 'click', ( e ) => {
			if ( ouverte() ) {
				e.stopImmediatePropagation();
				rubrique.classList.toggle( 'lnb-deplie' );
				dire();
			}
		}, true );
		// À l'ouverture du menu, l'état dit aux lecteurs d'écran est le bon ; à la fermeture, WordPress reprend la main.
		new MutationObserver( () => ( ouverte() ? dire() : bouton.setAttribute( 'aria-expanded', 'false' ) ) ).observe( panneau, { attributeFilter: [ 'class' ] } );
	} );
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
