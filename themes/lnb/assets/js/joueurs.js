/**
 * Champ d'un nom de joueur ou de club (« Trouver mes dates », page Calendrier) : il propose les noms du calendrier.
 *
 * Modèle « combobox » de l'ARIA Authoring Practices Guide : on tape, les noms trouvés s'affichent dessous, flèches
 * et Entrée choisissent, Échap referme. Un nom choisi ouvre ses dates. Si la liste ne vient pas, ou sans JavaScript, le
 * nom écrit est envoyé et le site cherche lui-même.
 */
const simple = ( texte ) => texte.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();

async function rechercher( formulaire ) {
	const boite = formulaire.querySelector( '.lnb-joueur' );
	const champ = boite.querySelector( 'input' );
	let joueurs = [];
	try {
		joueurs = await ( await fetch( formulaire.dataset.lnbJoueurs ) ).json();
	} catch {
		// Le nom écrit suffira.
	}
	if ( ! Array.isArray( joueurs ) || ! joueurs.length ) {
		return;
	}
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
		fermer();
		formulaire.requestSubmit();
	};
	const ouvrir = () => {
		const mots = simple( champ.value ).split( /\s+/ ).filter( Boolean );
		trouves = mots.length ? joueurs.filter( ( j, i ) => mots.every( ( m ) => cles[ i ].includes( m ) ) ) : [];
		// Les noms qui commencent par ce qui est écrit viennent d'abord.
		trouves = [ ...trouves.filter( ( j ) => simple( j.name ).startsWith( mots[ 0 ] ) ), ...trouves.filter( ( j ) => ! simple( j.name ).startsWith( mots[ 0 ] ) ) ].slice( 0, 30 );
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
			li.textContent = 'Aucun nom ne correspond.';
			liste.append( li );
		}
		actif = -1;
		champ.removeAttribute( 'aria-activedescendant' );
		liste.hidden = false;
		champ.setAttribute( 'aria-expanded', 'true' );
	};

	champ.addEventListener( 'input', ouvrir );
	champ.addEventListener( 'focus', () => champ.select() );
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
	// Le nom était déjà écrit quand la liste est arrivée.
	if ( document.activeElement === champ && champ.value !== champ.defaultValue ) {
		ouvrir();
	}
}

document.querySelectorAll( 'form[data-lnb-joueurs]' ).forEach( rechercher );
