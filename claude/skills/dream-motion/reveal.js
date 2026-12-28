/**
 * Reveal-on-scroll.
 *
 * data-reveal on an element fades that element in. data-reveal="items" leaves
 * the element alone and staggers its [data-reveal-item] children, each with an
 * optional --reveal-delay. A plain data-reveal can carry data-reveal-index to
 * arrive after its neighbours, as the contact details do.
 *
 * Progressive enhancement: the hiding styles are scoped to a class this module
 * adds, so without JavaScript, without IntersectionObserver or with reduced
 * motion every section is simply visible.
 */

const STEP_MS = 90;
const MAX_STEPS = 7;
// Longer than the slowest entrance: 500ms plus the largest delay.
const SETTLE_MS = 1300;

export default function initReveal() {
	const targets = [ ...document.querySelectorAll( '[data-reveal]' ) ];

	if ( ! targets.length || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}

	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}

	// This runs after the first paint. Whatever is on screen by now has been
	// seen, so hiding it to animate it again would flash.
	const waiting = targets.filter( ( target ) => {
		if ( target.getBoundingClientRect().top >= window.innerHeight ) {
			return true;
		}
		target.removeAttribute( 'data-reveal' );
		return false;
	} );

	document.documentElement.classList.add( 'dream-reveal-ready' );

	const observer = new IntersectionObserver(
		( entries ) => {
			entries.forEach( ( { target, isIntersecting } ) => {
				if ( ! isIntersecting ) {
					return;
				}

				const index = Number( target.dataset.revealIndex || 0 );
				if ( index > 0 ) {
					target.style.transitionDelay = `${ Math.min( index, MAX_STEPS ) * STEP_MS }ms`;
				}

				observer.unobserve( target );
				target.classList.add( 'is-revealed' );

				// Hand the element back to its own styles, or the entrance's
				// duration and delay would also apply to its hover.
				window.setTimeout( () => {
					target.removeAttribute( 'data-reveal' );
					target.style.transitionDelay = '';
				}, SETTLE_MS );
			} );
		},
		{ rootMargin: '0px 0px -10% 0px', threshold: 0.05 }
	);

	waiting.forEach( ( target ) => observer.observe( target ) );
}
