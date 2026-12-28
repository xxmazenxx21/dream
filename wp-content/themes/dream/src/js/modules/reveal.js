/**
 * Appear on scroll, and the floating box in the home page's spotlight.
 *
 * Every [data-reveal] element and every product card appears once, on its own,
 * when it scrolls into view. Those that arrive together, such as a row of cards,
 * follow one another. The styles are in css/components/motion.css.
 *
 * Progressive enhancement: this module adds the class that hides an element, so
 * without JavaScript, without IntersectionObserver or with reduced motion
 * everything is simply visible.
 */

const TARGETS = '[data-reveal], ul.products > li.product';
const STEP_MS = 80;
const MAX_STEPS = 5;

/**
 * Hide what is below the screen, and let each element appear when it comes up.
 */
function initAppear() {
	// Measure everything before changing anything, so the page is laid out once.
	// Whatever is on screen by now has been seen: hiding it to show it again
	// would flash.
	const waiting = [ ...document.querySelectorAll( TARGETS ) ].filter(
		( target ) => target.getBoundingClientRect().top >= window.innerHeight
	);

	const observer = new IntersectionObserver(
		( entries ) => {
			entries
				.filter( ( entry ) => entry.isIntersecting )
				.forEach( ( { target }, index ) => {
					observer.unobserve( target );
					target.style.setProperty( '--reveal-delay', `${ Math.min( index, MAX_STEPS ) * STEP_MS }ms` );
					target.classList.replace( 'is-waiting', 'is-revealed' );
				} );
		},
		{ rootMargin: '0px 0px -8% 0px', threshold: 0.05 }
	);

	waiting.forEach( ( target ) => {
		target.classList.add( 'is-waiting' );
		target.addEventListener( 'animationend', function done( event ) {
			// Animations inside the element bubble up here too.
			if ( event.target !== target ) {
				return;
			}
			target.removeEventListener( 'animationend', done );
			target.classList.remove( 'is-revealed' );
			target.style.removeProperty( '--reveal-delay' );
		} );
		observer.observe( target );
	} );
}

/**
 * Run the float only while its element is on screen.
 */
function initFloat() {
	const observer = new IntersectionObserver( ( entries ) => {
		entries.forEach( ( { target, isIntersecting } ) => target.classList.toggle( 'is-floating', isIntersecting ) );
	} );

	document.querySelectorAll( '[data-float]' ).forEach( ( target ) => observer.observe( target ) );
}

export default function initReveal() {
	if (
		! ( 'IntersectionObserver' in window ) ||
		document.body.classList.contains( 'dream-still' ) ||
		window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
	) {
		return;
	}

	initAppear();
	initFloat();

	// iOS only applies :active, the press on a card, when a touch is listened for.
	document.addEventListener( 'touchstart', () => {}, { passive: true } );
}
