/**
 * Liste déroulante aux couleurs du site, à la place de la liste du navigateur (impossible à styler).
 *
 * Modèle « combobox » de l'ARIA Authoring Practices Guide : flèches, Début, Fin, Page préc./suiv., Entrée,
 * Espace, Échap, Tab et saisie des premières lettres au clavier. Les groupes (<optgroup>) sont gardés.
 * La vraie liste <select> reste dans le formulaire, masquée : c'est elle qui est envoyée.
 * Sans JavaScript, la liste du navigateur reste en place, avec le chevron du thème.
 *
 * Utilisation : toute liste <select data-lnb-liste> de la page est remplacée au chargement ;
 * les autres modules importent ameliorerListe() (module « lnb-liste »).
 */

let compteur = 0;

/** Nom accessible : le texte du libellé, sans la liste ni l'astérisque. */
function nomDuChamp( select ) {
	const label = select.closest( 'label' ) || ( select.id && document.querySelector( `label[for="${ select.id }"]` ) );
	if ( ! label ) {
		return select.name;
	}
	const copie = label.cloneNode( true );
	copie.querySelectorAll( '.wpcf7-form-control-wrap, [aria-hidden="true"], select' ).forEach( ( e ) => e.remove() );
	return copie.textContent.replace( /\s+/g, ' ' ).trim() || select.name;
}

export function ameliorerListe( select ) {
	if ( select.dataset.lnbListeFaite ) {
		return;
	}
	select.dataset.lnbListeFaite = '1';
	const id = `lnb-liste-${ ++compteur }`;
	const nom = nomDuChamp( select );

	const boite = document.createElement( 'div' );
	boite.className = 'lnb-liste';

	const champ = document.createElement( 'div' );
	champ.className = 'lnb-liste-champ';
	champ.id = `${ id }-champ`;
	champ.tabIndex = 0;
	champ.setAttribute( 'role', 'combobox' );
	champ.setAttribute( 'aria-haspopup', 'listbox' );
	champ.setAttribute( 'aria-expanded', 'false' );
	champ.setAttribute( 'aria-controls', `${ id }-choix` );
	champ.setAttribute( 'aria-label', nom );

	const liste = document.createElement( 'ul' );
	liste.className = 'lnb-liste-choix';
	liste.id = `${ id }-choix`;
	liste.tabIndex = -1;
	liste.hidden = true;
	liste.setAttribute( 'role', 'listbox' );
	liste.setAttribute( 'aria-label', nom );

	// Les groupes (<optgroup>) deviennent des groupes d'options, avec leur intitulé.
	let groupe = null;
	let parent = liste;
	const options = [ ...select.options ].map( ( o, i ) => {
		const og = o.parentElement.tagName === 'OPTGROUP' ? o.parentElement : null;
		if ( og !== groupe ) {
			groupe = og;
			parent = liste;
			if ( og ) {
				const bloc = document.createElement( 'li' );
				bloc.setAttribute( 'role', 'presentation' );
				const titre = document.createElement( 'span' );
				titre.className = 'lnb-liste-groupe';
				titre.id = `${ id }-g${ i }`;
				titre.textContent = og.label;
				parent = document.createElement( 'ul' );
				parent.setAttribute( 'role', 'group' );
				parent.setAttribute( 'aria-labelledby', titre.id );
				bloc.append( titre, parent );
				liste.append( bloc );
			}
		}
		const li = document.createElement( 'li' );
		li.id = `${ id }-${ i }`;
		li.className = 'lnb-liste-option';
		li.setAttribute( 'role', 'option' );
		li.textContent = o.textContent;
		parent.append( li );
		return li;
	} );

	boite.append( champ, liste );
	select.after( boite );
	select.hidden = true;
	select.tabIndex = -1;

	let actif = Math.max( 0, select.selectedIndex );
	let recherche = '';
	let minuterie;

	const ouverte = () => champ.getAttribute( 'aria-expanded' ) === 'true';

	function afficher() {
		const i = Math.max( 0, select.selectedIndex );
		champ.textContent = select.options[ i ]?.textContent || '';
		options.forEach( ( li, j ) => li.setAttribute( 'aria-selected', String( j === i ) ) );
	}

	function activer( i ) {
		actif = Math.min( Math.max( i, 0 ), options.length - 1 );
		options.forEach( ( li, j ) => li.classList.toggle( 'is-actif', j === actif ) );
		champ.setAttribute( 'aria-activedescendant', options[ actif ].id );
		if ( ouverte() ) {
			options[ actif ].scrollIntoView( { block: 'nearest' } );
		}
	}

	// La liste s'ouvre là où elle tient en entier : en dessous du champ, sinon au-dessus,
	// sinon on fait défiler la page (ou le panneau mobile) pour la montrer.
	function placer() {
		liste.classList.remove( 'is-haut' );
		liste.style.maxHeight = '';
		if ( getComputedStyle( liste ).position !== 'absolute' ) {
			liste.scrollIntoView( { block: 'nearest' } );
			return;
		}
		const champRect = champ.getBoundingClientRect();
		const entete = document.querySelector( '.lnb-entete-site' );
		const plafond = Math.max( 0, entete ? entete.getBoundingClientRect().bottom : 0 );
		const voulue = liste.offsetHeight;
		const bas = window.innerHeight - champRect.bottom - 18;
		const haut = champRect.top - plafond - 18;
		if ( voulue <= bas ) {
			return;
		}
		if ( haut > bas && haut >= 200 ) {
			liste.classList.add( 'is-haut' );
			liste.style.maxHeight = Math.min( voulue, haut ) + 'px';
		} else if ( bas >= 200 ) {
			liste.style.maxHeight = bas + 'px';
		} else {
			liste.scrollIntoView( { block: 'nearest' } );
		}
	}

	function ouvrir() {
		if ( ouverte() ) {
			return;
		}
		liste.hidden = false;
		champ.setAttribute( 'aria-expanded', 'true' );
		boite.classList.add( 'is-ouverte' );
		placer();
		activer( Math.max( 0, select.selectedIndex ) );
	}

	function fermer() {
		liste.hidden = true;
		champ.setAttribute( 'aria-expanded', 'false' );
		champ.removeAttribute( 'aria-activedescendant' );
		boite.classList.remove( 'is-ouverte' );
	}

	function choisir( i ) {
		if ( select.selectedIndex !== i ) {
			select.selectedIndex = i;
			select.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		afficher();
	}

	/** Saisie au clavier : va à l'option qui commence par les lettres tapées. */
	function chercher( lettre ) {
		clearTimeout( minuterie );
		minuterie = setTimeout( () => ( recherche = '' ), 600 );
		recherche += lettre.toLowerCase();
		const ordre = [ ...options.keys() ].map( ( k ) => ( k + actif + ( recherche.length === 1 ? 1 : 0 ) ) % options.length );
		const trouve = ordre.find( ( k ) => options[ k ].textContent.trim().toLowerCase().startsWith( recherche ) );
		if ( trouve !== undefined ) {
			activer( trouve );
			if ( ! ouverte() ) {
				choisir( trouve );
			}
		}
	}

	champ.addEventListener( 'click', () => ( ouverte() ? fermer() : ouvrir() ) );

	champ.addEventListener( 'keydown', ( e ) => {
		const k = e.key;
		if ( ! ouverte() ) {
			if ( [ 'ArrowDown', 'ArrowUp', 'Enter', ' ' ].includes( k ) ) {
				e.preventDefault();
				ouvrir();
			} else if ( k === 'Home' || k === 'End' ) {
				e.preventDefault();
				ouvrir();
				activer( k === 'Home' ? 0 : options.length - 1 );
			} else if ( k.length === 1 && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
				chercher( k );
			}
			return;
		}
		switch ( k ) {
			case 'ArrowDown':
				e.preventDefault();
				activer( actif + 1 );
				break;
			case 'ArrowUp':
				e.preventDefault();
				if ( e.altKey ) {
					choisir( actif );
					fermer();
				} else {
					activer( actif - 1 );
				}
				break;
			case 'Home':
			case 'PageUp':
				e.preventDefault();
				activer( k === 'Home' ? 0 : actif - 10 );
				break;
			case 'End':
			case 'PageDown':
				e.preventDefault();
				activer( k === 'End' ? options.length - 1 : actif + 10 );
				break;
			case 'Enter':
			case ' ':
				e.preventDefault();
				choisir( actif );
				fermer();
				break;
			case 'Escape':
				e.preventDefault();
				fermer();
				break;
			case 'Tab':
				choisir( actif );
				fermer();
				break;
			default:
				if ( k.length === 1 && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
					chercher( k );
				}
		}
	} );

	champ.addEventListener( 'blur', ( e ) => {
		if ( ! boite.contains( e.relatedTarget ) ) {
			fermer();
		}
	} );

	// Le clic sur une option ne doit pas faire perdre le focus au champ.
	liste.addEventListener( 'mousedown', ( e ) => e.preventDefault() );
	liste.addEventListener( 'click', ( e ) => {
		const li = e.target.closest( '[role="option"]' );
		if ( li ) {
			choisir( options.indexOf( li ) );
			fermer();
			champ.focus();
		}
	} );
	liste.addEventListener( 'mousemove', ( e ) => {
		const li = e.target.closest( '[role="option"]' );
		if ( li && options.indexOf( li ) !== actif ) {
			activer( options.indexOf( li ) );
		}
	} );

	// Le libellé enveloppe la liste : un clic dessus donne le focus au champ, sans rien d'autre.
	select.closest( 'label' )?.addEventListener( 'click', ( e ) => {
		e.preventDefault();
		if ( ! boite.contains( e.target ) ) {
			champ.focus();
		}
	} );

	// Après l'envoi, Contact Form 7 vide le formulaire : la liste suit.
	select.form?.addEventListener( 'reset', () => setTimeout( afficher ) );
	select.addEventListener( 'change', afficher );

	afficher();
}

document.querySelectorAll( 'select[data-lnb-liste]:not([multiple]):not([size])' ).forEach( ameliorerListe );
