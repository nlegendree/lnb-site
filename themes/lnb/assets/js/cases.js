/**
 * Listes à cocher (lnb_core_choix_multiple()) : le résumé suit les cases, une liste ouverte ferme les autres, Échap et un
 * clic ailleurs la ferment. Une catégorie qui n'existe pas dans les modes de jeu cochés disparaît.
 *
 * Sans JavaScript, la liste est un bloc <details> : elle s'ouvre, se coche et s'envoie.
 */
const LISTES = '.lnb-cases';

const coches = ( nom, formulaire ) => [ ...formulaire.querySelectorAll( `[data-lnb-cases="${ nom }"] input:checked` ) ].map( ( c ) => c.value );

function resumer( liste ) {
	const cases = [ ...liste.querySelectorAll( 'label:not([hidden]) input' ) ];
	const choisies = cases.filter( ( c ) => c.checked );
	const { tous, pluriel } = liste.dataset;
	let texte = `${ choisies.length } ${ pluriel }`;
	if ( ! choisies.length || choisies.length === cases.length ) {
		texte = tous;
	} else if ( choisies.length === 1 ) {
		texte = choisies[ 0 ].parentElement.textContent;
	}
	liste.querySelector( 'summary' ).textContent = texte;
}

/** Ne garde, dans une liste, que les cases qui vont avec d'autres choix. */
function accorder( liste, valeurs ) {
	liste?.querySelectorAll( 'label[data-avec]' ).forEach( ( label ) => {
		const avec = label.dataset.avec.split( ' ' );
		label.hidden = valeurs.length > 0 && ! valeurs.some( ( v ) => avec.includes( v ) );
		if ( label.hidden ) {
			label.querySelector( 'input' ).checked = false;
		}
	} );
}

function suivre( formulaire ) {
	const format = formulaire.querySelector( '[name="format"]' )?.value;
	accorder( formulaire.querySelector( '[data-lnb-cases="mode"]' ), format ? [ format ] : [] );
	const modes = coches( 'mode', formulaire );
	const offerts = [ ...formulaire.querySelectorAll( '[data-lnb-cases="mode"] label:not([hidden]) input' ) ].map( ( c ) => c.value );
	accorder( formulaire.querySelector( '[data-lnb-cases="categorie"]' ), modes.length ? modes : offerts );
	formulaire.querySelectorAll( LISTES ).forEach( resumer );
}

new Set( [ ...document.querySelectorAll( LISTES ) ].map( ( l ) => l.closest( 'form' ) ).filter( Boolean ) ).forEach( ( formulaire ) => {
	formulaire.addEventListener( 'change', () => suivre( formulaire ) );
	suivre( formulaire );
} );

document.addEventListener(
	'toggle',
	( e ) => {
		if ( e.target.matches?.( LISTES ) && e.target.open ) {
			document.querySelectorAll( `${ LISTES }[open]` ).forEach( ( l ) => ( l.open = l === e.target ) );
		}
	},
	true
);
document.addEventListener( 'pointerdown', ( e ) => {
	document.querySelectorAll( `${ LISTES }[open]` ).forEach( ( l ) => {
		// Dans le panneau du téléphone, la liste s'ouvre sur place : la fermer ici déplacerait ce qu'on touche.
		if ( ! l.contains( e.target ) && getComputedStyle( l.querySelector( '.lnb-liste-choix' ) ).position === 'absolute' ) {
			l.open = false;
		}
	} );
} );
document.addEventListener( 'keydown', ( e ) => {
	const ouverte = e.key === 'Escape' && document.activeElement?.closest( `${ LISTES }[open]` );
	if ( ouverte ) {
		e.preventDefault(); // Le panneau des filtres, lui, reste ouvert.
		ouverte.open = false;
		ouverte.querySelector( 'summary' ).focus();
	}
} );
