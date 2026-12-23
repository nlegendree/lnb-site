/**
 * Contour du clavier : il n'apparaît qu'avec la touche Tab, et disparaît au premier clic.
 *
 * Le navigateur le montre aussi au clic dans un champ, ou dès qu'on appuie sur une touche après un clic, même Maj. La classe
 * lnb-souris le retient (voir style.css). Sans JavaScript, le contour du navigateur reste.
 */
const page = document.documentElement;

page.classList.add( 'lnb-souris' );
window.addEventListener( 'pointerdown', () => page.classList.add( 'lnb-souris' ), true );
window.addEventListener( 'keydown', ( e ) => {
	if ( 'Tab' === e.key && ! e.ctrlKey && ! e.metaKey && ! e.altKey ) {
		page.classList.remove( 'lnb-souris' );
	}
}, true );
