/**
 * Page Documents : un dossier, une recherche ou le bouton de retour changent les fichiers sur place, sans recharger la
 * page. Les groupes de dossiers restent comme on les a laissés, et l'adresse suit (lien à partager, bouton Précédent).
 *
 * Sur ordinateur, ouvrir un groupe ou un sous-dossier referme ses voisins. Sans JavaScript, tout marche par les liens.
 */
const BLOC = '.wp-block-lnb-documents';
const bloc = document.querySelector( BLOC );
const ordinateur = window.matchMedia( '(min-width: 768px)' );
const doux = window.matchMedia( '(prefers-reduced-motion: no-preference)' );
const pages = new Map();
let demande = 0;

/** Un seul ouvert parmi des voisins : c'est le navigateur qui s'en charge, par l'attribut name. */
function accordeons() {
	bloc.querySelectorAll( '.lnb-dossiers, .lnb-docs, .lnb-sous-dossier-contenu' ).forEach( ( liste, i ) => {
		[ ...liste.children ]
			.filter( ( e ) => e.matches( 'details' ) )
			.forEach( ( e ) => {
				if ( ordinateur.matches && ! bloc.classList.contains( 'is-sans-fichiers' ) ) {
					e.setAttribute( 'name', `lnb-documents-${ i }` );
				} else {
					e.removeAttribute( 'name' );
				}
			} );
	} );
}

async function lire( adresse ) {
	if ( ! pages.has( adresse ) ) {
		pages.set(
			adresse,
			fetch( adresse, { credentials: 'same-origin' } ).then( async ( reponse ) => {
				const page = new DOMParser().parseFromString( reponse.ok ? await reponse.text() : '', 'text/html' );
				const nouveau = page.querySelector( BLOC );
				if ( ! nouveau ) {
					throw new Error( 'Page illisible' );
				}
				return { nouveau, titre: page.title };
			} )
		);
		pages.get( adresse ).catch( () => pages.delete( adresse ) );
	}
	return pages.get( adresse );
}

/** Le dossier choisi se marque tout de suite ; ses fichiers arrivent ensuite. */
function marquer( adresse ) {
	bloc.querySelectorAll( '.lnb-dossiers a.lnb-dossier' ).forEach( ( lien ) => {
		const ici = lien.href === adresse;
		lien.classList.toggle( 'is-courant', ici );
		lien.toggleAttribute( 'aria-current', ici );
		if ( ici ) {
			lien.setAttribute( 'aria-current', 'page' );
			lien.closest( 'details' ).open = true;
		}
	} );
}

async function montrer( adresse, { historique = true } = {} ) {
	const rang = ++demande;
	let page;
	marquer( adresse );
	bloc.setAttribute( 'aria-busy', 'true' );
	try {
		page = await lire( adresse );
	} catch {
		location.assign( adresse );
		return;
	}
	if ( rang !== demande ) {
		return;
	}
	bloc.removeAttribute( 'aria-busy' );
	const nouveau = page.nouveau.cloneNode( true );
	if ( historique ) {
		history.pushState( null, '', adresse );
	}
	document.title = page.titre;

	const changeForme = bloc.className !== nouveau.className;
	bloc.className = nouveau.className;
	bloc.querySelector( '.lnb-bandeau' ).replaceWith( nouveau.querySelector( '.lnb-bandeau' ) );

	// À l'arrivée sur la page, le premier dossier est montré sans avoir été choisi.
	if ( ! bloc.querySelector( '.is-courant' ) ) {
		const premier = nouveau.querySelector( '.is-premier' )?.getAttribute( 'href' );
		[ ...bloc.querySelectorAll( '.lnb-dossiers a.lnb-dossier' ) ].find( ( l ) => l.getAttribute( 'href' ) === premier )?.classList.add( 'is-courant' );
	}

	const grille = bloc.querySelector( '.lnb-documents-grille' );
	const avant = grille.querySelector( '.lnb-documents-fichiers' );
	const apres = nouveau.querySelector( '.lnb-documents-fichiers' );
	avant?.remove();
	if ( apres ) {
		grille.append( apres );
	}
	accordeons();

	// Au téléphone, un dossier est un écran : on en voit le haut. Sur ordinateur, la page ne bouge que si les fichiers
	// ne sont pas visibles.
	if ( ! ordinateur.matches ) {
		window.scrollTo( { top: 0, behavior: 'instant' } );
		const titre = bloc.querySelector( 'h1' );
		titre.tabIndex = -1;
		titre.focus( { preventScroll: true } );
	} else if ( apres && historique ) {
		const { top } = apres.getBoundingClientRect();
		const entete = document.querySelector( '.lnb-entete-site' )?.offsetHeight ?? 0;
		if ( top < entete || top > window.innerHeight * 0.75 || changeForme ) {
			window.scrollTo( { top: window.scrollY + top - entete - 24, behavior: doux.matches ? 'smooth' : 'instant' } );
		}
	}
}

/** Lien de cette page, vers un dossier ou vers la liste. */
function lienDocuments( cible ) {
	const lien = cible.closest?.( 'a[href]' );
	return lien && ! lien.target && ! lien.hash && lien.origin === location.origin && lien.pathname === location.pathname ? lien : null;
}

if ( bloc?.querySelector( '.lnb-bandeau' ) ) {
	accordeons();
	ordinateur.addEventListener( 'change', accordeons );
	bloc.addEventListener( 'click', ( e ) => {
		const lien = lienDocuments( e.target );
		if ( lien && ! e.defaultPrevented && e.button === 0 && ! ( e.metaKey || e.ctrlKey || e.shiftKey || e.altKey ) ) {
			e.preventDefault();
			if ( lien.href !== location.href ) {
				montrer( lien.href );
			}
		}
	} );
	// Le dossier se prépare quand la souris s'y arrête.
	let attente;
	bloc.addEventListener( 'pointerover', ( e ) => {
		clearTimeout( attente );
		const lien = e.pointerType === 'mouse' && lienDocuments( e.target );
		if ( lien ) {
			attente = setTimeout( () => lire( lien.href ).catch( () => {} ), 120 );
		}
	} );
	// Le groupe qu'on ouvre reste sous la souris pendant que celui du dessus se referme.
	bloc.addEventListener( 'click', ( e ) => {
		const titre = e.target.closest( 'summary' );
		if ( ! titre || ! ordinateur.matches ) {
			return;
		}
		const place = titre.getBoundingClientRect().top;
		const fin = performance.now() + 300;
		const tenir = () => {
			const ecart = titre.getBoundingClientRect().top - place;
			if ( Math.abs( ecart ) >= 1 ) {
				window.scrollBy( { top: ecart, behavior: 'instant' } );
			}
			if ( performance.now() < fin ) {
				requestAnimationFrame( tenir );
			}
		};
		requestAnimationFrame( tenir );
	} );
	bloc.addEventListener( 'submit', ( e ) => {
		const formulaire = e.target.closest( '.lnb-recherche' );
		if ( formulaire ) {
			e.preventDefault();
			const adresse = new URL( formulaire.action );
			const mots = new FormData( formulaire ).get( 'document' ).trim();
			if ( mots ) {
				adresse.searchParams.set( 'document', mots );
			}
			montrer( adresse.href );
		}
	} );
	window.addEventListener( 'popstate', () => montrer( location.href, { historique: false } ) );
}
