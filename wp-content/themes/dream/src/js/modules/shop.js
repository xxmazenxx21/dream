/**
 * Product archive behaviour: the category pill indicator, the staggered grid
 * reveal, and the button states for WooCommerce's own AJAX add-to-cart.
 */

import { showCartNotice } from './cart-notice.js';
import { direction } from './direction.js';

const reduced = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

/**
 * Slide a highlight behind the active category pill.
 *
 * Purely decorative: the pills are real links and the active one is already
 * marked with aria-current and a colour change.
 */
function initPills() {
	const nav = document.querySelector( '[data-pills]' );

	if ( ! nav ) {
		return;
	}

	const list = nav.querySelector( '.dream-pills__list' );
	const active = nav.querySelector( '.dream-pills__item.is-active' );

	if ( ! list || ! active || reduced() ) {
		return;
	}

	const indicator = document.createElement( 'li' );
	indicator.className = 'dream-pills__indicator';
	indicator.setAttribute( 'aria-hidden', 'true' );
	list.appendChild( indicator );

	const place = ( target, animate ) => {
		const listBox = list.getBoundingClientRect();
		const box = target.getBoundingClientRect();
		// The indicator rests on the list's start edge, and translate is
		// physical, so the distance is measured from the right in RTL.
		const x = direction() === 'rtl' ? box.right - listBox.right : box.left - listBox.left;

		indicator.style.transition = animate ? '' : 'none';
		indicator.style.width = `${ box.width }px`;
		indicator.style.height = `${ box.height }px`;
		indicator.style.transform = `translate(${ x }px, ${ box.top - listBox.top }px)`;
	};

	place( active, false );
	window.requestAnimationFrame( () => indicator.classList.add( 'is-ready' ) );

	nav.querySelectorAll( '.dream-pills__item' ).forEach( ( pill ) => {
		pill.addEventListener( 'mouseenter', () => place( pill, true ) );
		pill.addEventListener( 'focus', () => place( pill, true ) );
	} );

	nav.addEventListener( 'mouseleave', () => place( active, true ) );
	window.addEventListener( 'resize', () => place( active, false ) );
}

const CARD_STEP_MS = 70;
const CARD_ENTRANCE_MS = 500;

/**
 * Reveal product cards in a short stagger as the grid scrolls into view.
 *
 * Cards already on screen are left alone: the visitor has seen them, and hiding
 * them to animate them again would flash.
 */
function initGrid() {
	const cards = [ ...document.querySelectorAll( '.woocommerce ul.products li.product' ) ];

	if ( ! cards.length || ! ( 'IntersectionObserver' in window ) || reduced() ) {
		return;
	}

	const observer = new IntersectionObserver(
		( entries ) => {
			entries.forEach( ( { target, isIntersecting } ) => {
				if ( ! isIntersecting ) {
					return;
				}

				const delay = Number( target.dataset.revealIndex || 0 ) * CARD_STEP_MS;
				target.style.transitionDelay = `${ delay }ms`;
				target.classList.add( 'is-revealed' );
				observer.unobserve( target );

				// Left in place, the delay and the entrance's transition would
				// also apply to the card's hover.
				window.setTimeout( () => {
					target.classList.remove( 'is-waiting', 'is-revealed' );
					target.style.transitionDelay = '';
				}, delay + CARD_ENTRANCE_MS + 50 );
			} );
		},
		{ rootMargin: '0px 0px -8% 0px', threshold: 0.05 }
	);

	// The stagger restarts with each desktop row, or a lower row would start late.
	const perRow = ( card ) => ( card.parentElement.classList.contains( 'columns-3' ) ? 3 : 4 );

	// Measure every card before changing any, so the page is laid out once.
	const waiting = cards.map( ( card ) => card.getBoundingClientRect().top >= window.innerHeight );

	cards.forEach( ( card, index ) => {
		if ( ! waiting[ index ] ) {
			return;
		}
		card.dataset.revealIndex = String( index % perRow( card ) );
		card.classList.add( 'is-waiting' );
		observer.observe( card );
	} );
}

/**
 * Loading and success states for WooCommerce's archive add-to-cart buttons.
 *
 * WooCommerce already performs the request and swaps the cart fragments; this
 * only reflects it in the button and raises the shared notice.
 */
function initArchiveButtons() {
	if ( ! window.jQuery ) {
		return;
	}

	const $ = window.jQuery;

	$( document.body ).on( 'adding_to_cart', ( event, $button ) => {
		if ( $button && $button.length ) {
			$button.get( 0 ).classList.add( 'is-loading' );
		}
	} );

	$( document.body ).on( 'added_to_cart', ( event, fragments, cartHash, $button ) => {
		const i18n = ( window.dreamShop && window.dreamShop.i18n ) || {};
		showCartNotice( i18n.added || 'Added to your cart' );

		if ( ! $button || ! $button.length ) {
			return;
		}

		const button = $button.get( 0 );
		button.classList.remove( 'is-loading' );
		button.classList.add( 'is-done' );
		window.setTimeout( () => button.classList.remove( 'is-done' ), 2000 );
	} );
}

export default function initShop() {
	initPills();
	initGrid();
	initArchiveButtons();
}
