/**
 * Product archive behaviour: the category pill indicator, and the button states
 * for WooCommerce's own AJAX add-to-cart.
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

/**
 * Fade the product photo in when the chosen option brings another one.
 *
 * WooCommerce swaps the address of the image, so that is what is watched.
 */
function initPhotoFade() {
	const photo = document.querySelector( '.woocommerce-product-gallery__image img' );

	if ( ! photo || window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}

	let shown = photo.getAttribute( 'src' );

	new MutationObserver( () => {
		const next = photo.getAttribute( 'src' );
		if ( next === shown ) {
			return;
		}
		shown = next;

		const fade = () => photo.animate( [ { opacity: 0 }, { opacity: 1 } ], { duration: 300, easing: 'ease-out' } );
		// decode() waits for the new file, so the old photo is not what fades in.
		photo.decode().then( fade, () => {} );
	} ).observe( photo, { attributes: true, attributeFilter: [ 'src' ] } );
}

/**
 * Turn Arabic digits in a phone field into the ones WooCommerce accepts, as they
 * are typed. The server does it too.
 */
function initPhoneDigits() {
	document.querySelectorAll( '.woocommerce input[type="tel"]' ).forEach( ( field ) => {
		field.addEventListener( 'input', () => {
			const latin = field.value.replace( /[٠-٩]/g, ( digit ) => digit.charCodeAt( 0 ) - 0x660 );
			if ( latin !== field.value ) {
				field.value = latin;
			}
		} );
	} );
}

export default function initShop() {
	initPhoneDigits();
	initPhotoFade();
	initPills();
	initArchiveButtons();
}
