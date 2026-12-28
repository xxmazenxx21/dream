/**
 * Keep the floating WhatsApp button off the page's own controls.
 *
 * The page scrolls under the button. While a button, a field or a footer link is
 * in its place, the button steps aside, so it never takes a click meant for it.
 */

const CONTROLS = [
	'.dream-btn',
	'.button',
	'.dream-link',
	'.dream-pills__item',
	'#content button',
	'#content input:not([type="hidden"])',
	'#content select',
	'#content textarea',
	'.dream-footer a',
].join( ',' );
const GAP = 8;

export default function initWhatsapp() {
	const button = document.querySelector( '[data-whatsapp]' );

	if ( ! button || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}

	let observer = null;

	const watch = () => {
		if ( observer ) {
			observer.disconnect();
		}

		// Shrink the observed area from the whole screen to the button's place.
		const box = button.getBoundingClientRect();
		const width = document.documentElement.clientWidth;
		const margins = [
			box.top - GAP,
			width - box.right - GAP,
			window.innerHeight - box.bottom - GAP,
			box.left - GAP,
		].map( ( side ) => `${ -Math.max( 0, Math.round( side ) ) }px` );
		const covered = new Set();

		observer = new IntersectionObserver(
			( entries ) => {
				entries.forEach( ( { target, isIntersecting } ) => {
					covered[ isIntersecting ? 'add' : 'delete' ]( target );
				} );
				button.classList.toggle( 'is-away', covered.size > 0 );
			},
			{ rootMargin: margins.join( ' ' ) }
		);

		document.querySelectorAll( CONTROLS ).forEach( ( control ) => observer.observe( control ) );
	};

	watch();

	let timer = 0;
	window.addEventListener( 'resize', () => {
		window.clearTimeout( timer );
		timer = window.setTimeout( watch, 150 );
	} );
}
