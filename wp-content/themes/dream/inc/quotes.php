<?php
/**
 * Request a quote: products without a price, and the prefilled contact message.
 *
 * A product with no price is not for sale online yet. It shows no price and no
 * cart, only a link to the contact form that names the product. Entering a
 * price in wp-admin is all it takes to bring WooCommerce's own price and cart
 * back - nothing else is stored or switched.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a product can only be quoted, because it has no price.
 *
 * A variable product takes its price from its variations, so it counts as
 * unpriced until at least one of them has a price.
 *
 * @param WC_Product $product Product.
 * @return bool
 */
function dream_is_quote_only( $product ) {
	return '' === (string) $product->get_price();
}

/**
 * Contact page URL that asks for a quote for one product.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function dream_quote_url( $product ) {
	return add_query_arg( 'quote', $product->get_slug(), dream_contact_url() );
}

/**
 * A product's name as plain text, in the current language.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function dream_product_name( $product ) {
	return dream_translate_plain( $product->get_name() );
}

/**
 * The message the contact form starts with when it was opened for a product.
 *
 * The slug in the URL only looks a product up; it is never printed.
 *
 * @return string Empty string without a known, published product.
 */
function dream_quote_message() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a link's parameter; it changes nothing.
	$slug = isset( $_GET['quote'] ) && is_string( $_GET['quote'] ) ? sanitize_title( wp_unslash( $_GET['quote'] ) ) : '';
	$post = '' !== $slug ? get_page_by_path( $slug, OBJECT, 'product' ) : null;

	if ( ! $post || 'publish' !== $post->post_status ) {
		return '';
	}

	return sprintf(
		/* translators: %s: product name. */
		__( 'I would like a quote for: %s', 'dream' ),
		dream_product_name( wc_get_product( $post ) )
	);
}

/**
 * Print a product's "Request a Quote" button.
 *
 * @param WC_Product $product   Product.
 * @param string     $css_class Button classes.
 * @return void
 */
function dream_quote_button( $product, $css_class ) {
	printf(
		'<a class="%1$s" href="%2$s" aria-label="%3$s">%4$s</a>',
		esc_attr( $css_class ),
		esc_url( dream_quote_url( $product ) ),
		/* translators: %s: product name. */
		esc_attr( sprintf( __( 'Request a Quote: %s', 'dream' ), dream_product_name( $product ) ) ),
		esc_html__( 'Request a Quote', 'dream' )
	);
}

/**
 * The button on a product card: the cart, or a quote without a price.
 *
 * @return void
 */
function dream_loop_action() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	if ( dream_is_quote_only( $product ) ) {
		dream_quote_button( $product, 'button dream-quote' );
	} else {
		woocommerce_template_loop_add_to_cart();
	}
}

/**
 * The price on the product page.
 *
 * A variable product prints its price inside the form, after the options that
 * decide it - see dream_variable_price().
 *
 * @return void
 */
function dream_single_price() {
	global $product;

	if ( ! dream_is_quote_only( $product ) && ! $product->is_type( 'variable' ) ) {
		woocommerce_template_single_price();
	}
}

/**
 * The price of a variable product, between its options and the cart button.
 *
 * @return void
 */
function dream_variable_price() {
	woocommerce_template_single_price();
}

/**
 * The cart form on the product page, or the quote button without a price.
 *
 * WooCommerce's own form is not printed for an unpriced variable product: it
 * would call it out of stock and unavailable.
 *
 * @return void
 */
function dream_single_action() {
	global $product;

	if ( dream_is_quote_only( $product ) ) {
		echo '<p class="dream-single__quote">';
		dream_quote_button( $product, 'dream-btn dream-btn--accent dream-btn--lg' );
		echo '</p>';
		return;
	}

	woocommerce_template_single_add_to_cart();

	printf(
		'<p class="dream-single__bulk">%1$s <a href="%2$s">%3$s</a></p>',
		esc_html__( 'Ordering in bulk?', 'dream' ),
		esc_url( dream_quote_url( $product ) ),
		esc_html__( 'Request a quote', 'dream' )
	);
}

/**
 * Swap WooCommerce's price and cart output for the functions above.
 *
 * @return void
 */
function dream_quote_hooks() {
	remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
	add_action( 'woocommerce_after_shop_loop_item', 'dream_loop_action', 10 );

	// Name, short description, options, price, cart.
	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
	add_action( 'woocommerce_single_product_summary', 'dream_single_price', 25 );
	add_action( 'woocommerce_after_variations_table', 'dream_variable_price' );

	remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
	add_action( 'woocommerce_single_product_summary', 'dream_single_action', 30 );
}
add_action( 'template_redirect', 'dream_quote_hooks' );
