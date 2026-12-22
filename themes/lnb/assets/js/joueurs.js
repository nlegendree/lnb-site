/**
 * « Trouver mes dates » : le nom d'un joueur se cherche parmi ceux du calendrier, et le bouton ouvre ses dates.
 *
 * Modèle « combobox » de l'ARIA Authoring Practices Guide : on tape, les noms trouvés s'affichent dessous, flèches
 * et Entrée choisissent, Échap referme. Si la liste ne vient pas, le champ reste caché et le bouton ouvre la
 * recherche du calendrier.
 */
const simple = ( texte ) => texte.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();

async function rechercher( formulaire ) {
	// Le calendrier est une page du site : la vue va après le # de son adresse (assets/js/calendrier.js).
	if ( formulaire.dataset.lnbPage ) {
		formulaire.addEventListener( 'submit', ( e ) => {
			e.preventDefault();
			window.location.assign( `${ formulaire.dataset.lnbPage }#${ new URLSearchParams( new FormData( formulaire ) ) }` );
		} );
	}
	const boite = formulaire.querySelector( '.lnb-joueur' );
	let joueurs = [];
	boite.hidden = false;
	try {
		joueurs = await ( await fetch( formulaire.dataset.lnbJoueurs ) ).json();
	} catch {
		// Calendrier injoignable : le bouton suffit.
	}
	if ( ! Array.isArray( joueurs ) || ! joueurs.length ) {
		boite.hidden = true;
		return;
	}
	const champ = boite.querySelector( 'input' );
	const choisi = formulaire.querySelector( '[name="p"]' );
	const cles = joueurs.map( ( j ) => simple( `${ j.name } ${ j.club || '' }` ) );
	const liste = document.createElement( 'ul' );
	liste.className = 'lnb-liste-choix';
	liste.id = 'lnb-joueur-choix';
	liste.hidden = true;
	liste.setAttribute( 'role', 'listbox' );
	liste.setAttribute( 'aria-label', boite.querySelector( 'label' ).textContent );
	champ.setAttribute( 'role', 'combobox' );
	champ.setAttribute( 'aria-autocomplete', 'list' );
	champ.setAttribute( 'aria-expanded', 'false' );
	champ.setAttribute( 'aria-controls', liste.id );
	boite.append( liste );
	let trouves = [];
	let actif = -1;

	const fermer = () => {
		liste.hidden = true;
		actif = -1;
		champ.setAttribute( 'aria-expanded', 'false' );
		champ.removeAttribute( 'aria-activedescendant' );
	};
	const viser = ( rang ) => {
		actif = ( rang + trouves.length ) % trouves.length;
		[ ...liste.children ].forEach( ( li, i ) => {
			li.classList.toggle( 'is-actif', i === actif );
			li.setAttribute( 'aria-selected', String( i === actif ) );
		} );
		champ.setAttribute( 'aria-activedescendant', liste.children[ actif ].id );
		liste.children[ actif ].scrollIntoView( { block: 'nearest' } );
	};
	const choisir = ( joueur ) => {
		champ.value = joueur.name;
		choisi.value = joueur.id;
		choisi.disabled = ! joueur.id;
		fermer();
	};
	const ouvrir = () => {
		const mots = simple( champ.value ).split( /\s+/ ).filter( Boolean );
		trouves = mots.length ? joueurs.filter( ( j, i ) => mots.every( ( m ) => cles[ i ].includes( m ) ) ).slice( 0, 30 ) : [];
		if ( ! mots.length ) {
			fermer();
			return;
		}
		liste.replaceChildren(
			...trouves.map( ( j, i ) => {
				const li = document.createElement( 'li' );
				li.className = 'lnb-liste-option';
				li.id = `lnb-joueur-${ i }`;
				li.setAttribute( 'role', 'option' );
				const nom = document.createElement( 'strong' );
				nom.textContent = j.name;
				li.append( nom, j.club ? ` ${ j.club }` : '' );
				li.addEventListener( 'pointerdown', ( e ) => e.preventDefault() );
				li.addEventListener( 'click', () => choisir( j ) );
				return li;
			} )
		);
		if ( ! trouves.length ) {
			const li = document.createElement( 'li' );
			li.className = 'lnb-liste-option';
			li.setAttribute( 'role', 'option' );
			li.setAttribute( 'aria-disabled', 'true' );
			li.textContent = 'Aucun joueur à ce nom.';
			liste.append( li );
		}
		actif = -1;
		champ.removeAttribute( 'aria-activedescendant' );
		liste.hidden = false;
		champ.setAttribute( 'aria-expanded', 'true' );
	};

	champ.addEventListener( 'input', () => {
		choisi.disabled = true;
		ouvrir();
	} );
	champ.addEventListener( 'blur', fermer );
	champ.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Escape' ) {
			fermer();
		} else if ( [ 'ArrowDown', 'ArrowUp' ].includes( e.key ) ) {
			e.preventDefault();
			if ( liste.hidden ) {
				ouvrir();
			}
			if ( ! liste.hidden && trouves.length ) {
				viser( e.key === 'ArrowDown' ? actif + 1 : ( actif < 0 ? 0 : actif ) - 1 );
			}
		} else if ( e.key === 'Enter' && ! liste.hidden && trouves.length ) {
			e.preventDefault();
			choisir( trouves[ Math.max( 0, actif ) ] );
		}
	} );
}

document.querySelectorAll( 'form[data-lnb-joueurs]' ).forEach( rechercher );
