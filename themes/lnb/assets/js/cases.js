/**
 * Listes à cocher (lnb_core_choix_multiple()) : le résumé suit les cases, une liste ouverte ferme les autres, Échap et un
 * clic ailleurs la ferment. Une catégorie qui n'existe pas dans les modes de jeu cochés disparaît. « Tous », en tête de
 * liste, revient à ne rien choisir. Le menu « S'abonner à l'agenda » se ferme de la même façon.
 *
 * Sans JavaScript, la liste est un bloc <details> : elle s'ouvre, se coche et s'envoie.
 */
const LISTES = '.lnb-cases';
const OUVRANTS = '.lnb-cases, [data-lnb-menu]';
const ouverts = () => [ ...document.querySelectorAll( OUVRANTS ) ].filter( ( l ) => l.open );

const coches = ( nom, formulaire ) => [ ...formulaire.querySelectorAll( `[data-lnb-cases="${ nom }"] input:checked` ) ].map( ( c ) => c.value );

function resumer( liste ) {
	const cases = [ ...liste.querySelectorAll( 'label:not([hidden]) input[name]' ) ];
	const choisies = cases.filter( ( c ) => c.checked );
	const { tous, pluriel } = liste.dataset;
	let texte = `${ choisies.length } ${ pluriel }`;
	const rien = ! choisies.length || choisies.length === cases.length;
	if ( rien ) {
		texte = tous;
	} else if ( choisies.length <= 2 ) {
		texte = choisies.map( ( c ) => c.parentElement.textContent ).join( ', ' );
	}
	liste.querySelector( '.lnb-cases-tous input' ).checked = rien;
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

/** « Tous » : aucune case, ou toutes quand ne rien cocher voudrait dire le choix habituel (niveau). */
function ajouterTous( liste ) {
	const label = document.createElement( 'label' );
	label.className = 'lnb-cases-tous';
	const boite = document.createElement( 'input' );
	boite.type = 'checkbox';
	label.append( boite, liste.dataset.tous );
	liste.querySelector( '.lnb-liste-choix' ).prepend( label );
}

function suivre( formulaire, touche ) {
	const liste = touche?.closest( LISTES );
	if ( liste ) {
		const cases = [ ...liste.querySelectorAll( 'input[name]' ) ];
		if ( ! touche.name || ! cases.some( ( c ) => c.checked ) ) {
			cases.forEach( ( c ) => ( c.checked = liste.dataset.lnbCases === 'niveau' ) );
		}
	}
	const format = formulaire.querySelector( '[name="format"]:checked' )?.value;
	accorder( formulaire.querySelector( '[data-lnb-cases="mode"]' ), format ? [ format ] : [] );
	const modes = coches( 'mode', formulaire );
	const offerts = [ ...formulaire.querySelectorAll( '[data-lnb-cases="mode"] label:not([hidden]) input' ) ].map( ( c ) => c.value );
	accorder( formulaire.querySelector( '[data-lnb-cases="categorie"]' ), modes.length ? modes : offerts );
	formulaire.querySelectorAll( LISTES ).forEach( resumer );
}

new Set( [ ...document.querySelectorAll( LISTES ) ].map( ( l ) => l.closest( 'form' ) ).filter( Boolean ) ).forEach( ( formulaire ) => {
	formulaire.querySelectorAll( LISTES ).forEach( ajouterTous );
	formulaire.addEventListener( 'change', ( e ) => suivre( formulaire, e.target ) );
	suivre( formulaire );
} );

document.addEventListener(
	'toggle',
	( e ) => {
		if ( e.target.matches?.( OUVRANTS ) && e.target.open ) {
			ouverts().forEach( ( l ) => ( l.open = l === e.target ) );
		}
	},
	true
);
document.addEventListener( 'pointerdown', ( e ) => {
	ouverts().forEach( ( l ) => {
		// Dans le panneau du téléphone, la liste s'ouvre sur place : la fermer ici déplacerait ce qu'on touche.
		if ( ! l.contains( e.target ) && getComputedStyle( l.lastElementChild ).position === 'absolute' ) {
			l.open = false;
		}
	} );
} );
document.addEventListener( 'keydown', ( e ) => {
	const ouvert = e.key === 'Escape' && ouverts().find( ( l ) => l.contains( document.activeElement ) );
	if ( ouvert ) {
		e.preventDefault(); // Le panneau des filtres, lui, reste ouvert.
		ouvert.open = false;
		ouvert.querySelector( 'summary' ).focus();
	}
} );
