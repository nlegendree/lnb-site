/**
 * Page Calendrier : le calendrier public de la ligue, affiché dans la page du site.
 *
 * Il vient de l'outil du calendrier, dans un cadre aussi haut que son contenu : la page garde une seule barre de
 * défilement. La vue choisie (un joueur, un club, des filtres, une date) est gardée après le # de l'adresse, qui se
 * partage et se recharge : /calendrier/#v=club&h=club-rouen. Le site et le cadre se parlent par messages, décrits dans
 * docs/calendrier-dans-le-site.md. Si le calendrier ne vient pas, les prochaines dates et le lien reprennent leur place.
 */
const ATTENTE = 15000;

function integrer( bloc ) {
	const base = new URL( bloc.dataset.lnbCalendrier );
	const barre = bloc.querySelector( '.lnb-barre-filtre' );
	const bouton = barre.querySelector( 'button' );
	const lien = bloc.querySelector( '.lnb-calendrier-repli a' );
	const entete = document.querySelector( '.lnb-entete-site' );
	const choix = document.querySelector( '.lnb-choix-bande' );
	const racine = document.documentElement;
	const cadre = document.createElement( 'iframe' );
	let vue = window.location.hash.slice( 1 );
	let fiche = false;
	let ouvert = false;
	// L'internaute a fait défiler la page lui-même : on ne la déplace plus sous ses yeux.
	let deplacee = false;
	let attendue = window.scrollY;

	const adresse = () => {
		const url = new URL( base );
		url.search = new URLSearchParams( vue );
		url.searchParams.set( 'embed', '1' );
		return url.href;
	};
	// Bas de ce qui reste collé en haut : l'en-tête, et le choix « Carambole / Snooker » sauf sur la fiche d'une date.
	const bas = () => ( entete ? entete.getBoundingClientRect().bottom : 0 ) + ( choix?.offsetHeight ?? 0 );
	const dire = ( message ) => cadre.contentWindow?.postMessage( { lnb: 'site', ...message }, base.origin );
	const situer = () => dire( { top: bas() - cadre.getBoundingClientRect().top, height: window.innerHeight - bas() } );
	const aller = ( y ) => {
		attendue = Math.max( 0, Math.round( y ) );
		window.scrollTo( { top: attendue, behavior: 'instant' } );
	};
	const absente = ( oui ) => {
		bloc.classList.toggle( 'lnb-calendrier-absent', oui );
		if ( oui && lien ) {
			lien.href = `${ base.href }?${ vue }`;
		}
	};

	const attente = setTimeout( () => absente( true ), ATTENTE );
	window.addEventListener( 'message', ( { source, origin, data } ) => {
		if ( source !== cadre.contentWindow || origin !== base.origin || data?.lnb !== 'calendar' ) {
			return;
		}
		if ( data.failed ) {
			clearTimeout( attente );
			absente( true );
		}
		if ( data.height > 0 ) {
			cadre.style.height = `${ data.height }px`;
			situer();
		}
		if ( 'string' === typeof data.view ) {
			clearTimeout( attente );
			absente( false );
			bloc.classList.add( 'lnb-calendrier-pret' );
			deplacee = deplacee && fiche === data.detail;
			vue = data.view;
			fiche = !! data.detail;
			racine.classList.toggle( 'lnb-calendrier-fiche', fiche );
			barre.hidden = fiche;
			bouton.querySelector( 'span' ).textContent = data.filters ? ` (${ data.filters })` : '';
			window.history.replaceState( window.history.state, '', window.location.pathname + window.location.search + ( vue ? `#${ vue }` : '' ) );
		}
		if ( 'number' === typeof data.scroll && ! ( data.opening && deplacee ) ) {
			aller( data.scroll ? window.scrollY + cadre.getBoundingClientRect().top + data.scroll - bas() - 8 : 0 );
		}
		if ( 'boolean' === typeof data.panel ) {
			racine.classList.toggle( 'lnb-page-fixe', data.panel );
			if ( ouvert && ! data.panel ) {
				bouton.focus( { preventScroll: true } );
			}
			ouvert = data.panel;
		}
	} );

	bouton.addEventListener( 'click', () => {
		// Le panneau s'ouvre dans le cadre : il lui faut tout l'écran sous l'en-tête.
		const reste = cadre.getBoundingClientRect().top - bas();
		if ( reste > 0 ) {
			aller( window.scrollY + reste );
		}
		situer();
		dire( { filter: true } );
	} );
	let image = 0;
	const suivre = () => {
		deplacee = deplacee || Math.abs( window.scrollY - attendue ) > 40;
		cancelAnimationFrame( image );
		image = requestAnimationFrame( situer );
	};
	window.addEventListener( 'scroll', suivre, { passive: true } );
	window.addEventListener( 'resize', suivre );
	window.addEventListener( 'hashchange', () => {
		vue = window.location.hash.slice( 1 );
		cadre.contentWindow.location.replace( adresse() );
	} );

	cadre.title = 'Calendrier de la ligue';
	cadre.src = adresse();
	bloc.prepend( cadre );
}

document.querySelectorAll( '[data-lnb-calendrier]' ).forEach( integrer );
