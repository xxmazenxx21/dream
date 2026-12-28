/**
 * Single product page: quantity stepper and AJAX add-to-cart.
 *
 * Progressive enhancement: the plain quantity field and form are what
 * WooCommerce renders, and with JavaScript off the page still works.
 */

import { showCartNotice } from './cart-notice.js';

const shop = () => window.dreamShop || {};
const strings = () => shop().i18n || {};

/* -------------------------------------------------------------------------
 * Quantity stepper
 * ---------------------------------------------------------------------- */

function initQuantity() {
	document.querySelectorAll( '[data-qty]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const wrapper = button.closest( '.quantity' );
			const input = wrapper && wrapper.querySelector( 'input.qty' );

			if ( ! input ) {
				return;
			}

			const step = parseFloat( input.getAttribute( 'step' ) ) || 1;
			const min = parseFloat( input.getAttribute( 'min' ) );
			const max = parseFloat( input.getAttribute( 'max' ) );
			const floor = Number.isNaN( min ) ? 1 : min;
			const current = parseFloat( input.value ) || floor;

			let next = button.dataset.qty === 'up' ? current + step : current - step;
			next = Math.max( floor, next );

			if ( ! Number.isNaN( max ) && max > 0 ) {
				next = Math.min( max, next );
			}

			if ( next === current ) {
				return;
			}

			input.value = String( next );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
	} );
}

/* -------------------------------------------------------------------------
 * AJAX add to cart
 * ---------------------------------------------------------------------- */

/**
 * Apply the cart fragments WooCommerce returns.
 *
 * @param {Object} fragments Selector => markup.
 */
function applyFragments( fragments ) {
	if ( ! fragments ) {
		return;
	}

	Object.keys( fragments ).forEach( ( selector ) => {
		document.querySelectorAll( selector ).forEach( ( element ) => {
			element.outerHTML = fragments[ selector ];
		} );
	} );
}

/**
 * Intercept the single product form and post it to WooCommerce's AJAX
 * endpoint instead of reloading the page.
 *
 * WooCommerce only wires this up on archives. For a variable product the
 * variation id is sent as product_id - the endpoint resolves the parent and
 * the chosen attributes from it.
 *
 * @param {HTMLFormElement} form The cart form.
 */
function bindForm( form ) {
	form.addEventListener( 'submit', ( event ) => {
		// A grouped product posts one quantity per child, which the AJAX
		// endpoint cannot take - let it submit normally.
		if ( form.classList.contains( 'grouped_form' ) ) {
			return;
		}

		const button = form.querySelector( 'button[type="submit"], .single_add_to_cart_button' );

		if ( button && button.classList.contains( 'disabled' ) ) {
			return; // Let WooCommerce explain why.
		}

		const variationInput = form.querySelector( 'input[name="variation_id"]' );
		const variationId = variationInput ? parseInt( variationInput.value, 10 ) : 0;
		const isVariable = form.classList.contains( 'variations_form' );

		if ( isVariable && ! variationId ) {
			return; // Nothing chosen yet; WooCommerce prompts for it.
		}

		const addToCart = form.querySelector( '[name="add-to-cart"]' );
		const productId = variationId || ( addToCart && addToCart.value ) || form.dataset.product_id;

		if ( ! productId || ! shop().ajaxUrl ) {
			return; // Fall back to a normal submit.
		}

		event.preventDefault();

		const quantityInput = form.querySelector( 'input.qty' );
		const quantity = quantityInput ? quantityInput.value : 1;

		const body = new FormData();
		body.append( 'product_id', productId );
		body.append( 'quantity', quantity );

		if ( button ) {
			button.classList.add( 'is-loading' );
		}

		window
			.fetch( shop().ajaxUrl.replace( '%%endpoint%%', 'add_to_cart' ), {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} )
			.then( ( response ) => response.json() )
			.then( ( data ) => {
				if ( button ) {
					button.classList.remove( 'is-loading' );
				}

				if ( ! data || data.error ) {
					showCartNotice( strings().error || 'Could not add to cart', true );
					return;
				}

				applyFragments( data.fragments );

				if ( window.jQuery ) {
					// Same event an archive button fires, so the badge bump, the
					// notice and the button state all come from one place: see
					// cart.js and shop.js.
					window.jQuery( document.body ).trigger( 'added_to_cart', [
						data.fragments,
						data.cart_hash,
						window.jQuery( button ),
					] );
				} else {
					showCartNotice( strings().added || 'Added to your cart' );
				}
			} )
			.catch( () => {
				if ( button ) {
					button.classList.remove( 'is-loading' );
				}
				showCartNotice( strings().error || 'Could not add to cart', true );
			} );
	} );
}

function initAjaxCart() {
	document
		.querySelectorAll( '.single-product form.cart' )
		.forEach( ( form ) => bindForm( form ) );
}

export default function initProduct() {
	initQuantity();
	initAjaxCart();
}
