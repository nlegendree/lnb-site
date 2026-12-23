/**
 * Contour du clavier : caché après un clic, il revient à la première vraie touche.
 *
 * Le navigateur montre le contour dès qu'on appuie sur une touche, même Maj ou Ctrl. La classe lnb-souris le retient (voir
 * style.css). Sans JavaScript, le contour du navigateur reste.
 */
const page = document.documentElement;
const muettes = [ 'Shift', 'Control', 'Alt', 'AltGraph', 'Meta', 'CapsLock', 'Fn', 'NumLock' ];

window.addEventListener( 'pointerdown', () => page.classList.add( 'lnb-souris' ), true );
window.addEventListener( 'keydown', ( e ) => {
	if ( ! muettes.includes( e.key ) && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
		page.classList.remove( 'lnb-souris' );
	}
}, true );
