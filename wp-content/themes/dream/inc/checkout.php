<?php
/**
 * Checkout: the address fields, and no order without a delivery cost.
 *
 * The shop sells online inside Egypt only; export goes through quotes. The
 * country, the payment method and the delivery zone are store options, set by
 * scripts/setup/store.php.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ask only for what a delivery in Egypt needs.
 *
 * Applies to the checkout and to the addresses in My account.
 *
 * @param array $fields Default address fields.
 * @return array
 */
function dream_address_fields( $fields ) {
	unset( $fields['postcode'], $fields['company'], $fields['address_2'] );

	// The governorate first, then the town in it.
	$fields['state']['label']    = __( 'Governorate', 'dream' );
	$fields['state']['required'] = true;
	$fields['state']['priority'] = 45;
	$fields['city']['priority']  = 47;

	return $fields;
}
add_filter( 'woocommerce_default_address_fields', 'dream_address_fields' );

/**
 * Read a phone number typed on an Arabic keyboard, which WooCommerce refuses.
 *
 * @param string $phone Phone number.
 * @return string
 */
function dream_checkout_phone( $phone ) {
	return dream_latin_digits( (string) $phone );
}
add_filter( 'woocommerce_process_checkout_field_billing_phone', 'dream_checkout_phone' );
add_filter( 'woocommerce_process_myaccount_field_billing_phone', 'dream_checkout_phone' );

/**
 * Never offer a flat rate that has no cost.
 *
 * WooCommerce starts a flat rate at 0, so switching it on before entering the
 * cost would deliver for free. Free delivery on purpose has its own method.
 *
 * @param WC_Shipping_Rate[] $rates Rates offered for a package.
 * @return WC_Shipping_Rate[]
 */
function dream_drop_unpriced_rates( $rates ) {
	return array_filter(
		$rates,
		static function ( $rate ) {
			return 'flat_rate' !== $rate->get_method_id() || (float) $rate->get_cost() > 0;
		}
	);
}
add_filter( 'woocommerce_package_rates', 'dream_drop_unpriced_rates', 100 );

/**
 * Whether the cart holds something to deliver and there is no way to deliver it.
 *
 * Does not ask WC_Cart::needs_shipping(): that says no as soon as the shop has no
 * delivery method left, and the order would go out with free delivery.
 *
 * @return bool
 */
function dream_delivery_unavailable() {
	$cart = WC()->cart;

	if ( ! $cart ) {
		return false;
	}

	$physical = array_filter(
		$cart->get_cart(),
		static function ( $item ) {
			return $item['data']->needs_shipping();
		}
	);

	if ( ! $physical ) {
		return false;
	}

	foreach ( WC()->shipping()->get_packages() as $package ) {
		if ( ! empty( $package['rates'] ) ) {
			return false;
		}
	}

	return true;
}

/**
 * What a customer reads while there is no delivery.
 *
 * @return string HTML.
 */
function dream_no_delivery_message() {
	return sprintf(
		/* translators: 1: opening link tag to the contact page, 2: closing link tag. */
		__( 'Delivery is not available yet. Please %1$scontact us%2$s to order.', 'dream' ),
		'<a href="' . esc_url( dream_contact_url() ) . '">',
		'</a>'
	);
}
add_filter( 'woocommerce_no_shipping_available_html', 'dream_no_delivery_message' );
add_filter( 'woocommerce_cart_no_shipping_available_html', 'dream_no_delivery_message' );

/**
 * Refuse an order that cannot be delivered.
 *
 * @param array    $data   Posted checkout data.
 * @param WP_Error $errors Validation errors.
 * @return void
 */
function dream_block_order_without_delivery( $data, $errors ) {
	if ( dream_delivery_unavailable() ) {
		// WooCommerce would blame the address, or the payment method.
		$errors->remove( 'shipping' );
		$errors->remove( 'payment' );
		$errors->add( 'shipping', dream_no_delivery_message() );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'dream_block_order_without_delivery', 10, 2 );

/**
 * The same rule for orders sent to WooCommerce's Store API.
 *
 * @param WP_Error $errors Cart errors.
 * @return void
 */
function dream_block_api_order_without_delivery( $errors ) {
	if ( dream_delivery_unavailable() ) {
		$errors->add( 'dream_no_delivery', wp_strip_all_tags( dream_no_delivery_message() ) );
	}
}
add_action( 'woocommerce_store_api_cart_errors', 'dream_block_api_order_without_delivery' );

// The terms link opens the Policies page. WooCommerce would also print that whole
// page inside the checkout form.
remove_action( 'woocommerce_checkout_terms_and_conditions', 'wc_terms_and_conditions_page_content', 30 );

/**
 * Translate the name of the delivery method where WooCommerce joins it to a price
 * or a sentence, which TranslatePress cannot match.
 *
 * Only what is shown: the order keeps the name as entered in wp-admin.
 *
 * @param string           $label Label with the price, as HTML.
 * @param WC_Shipping_Rate $rate  Shipping rate.
 * @return string
 */
function dream_shipping_label( $label, $rate ) {
	return dream_is_arabic() ? str_replace( $rate->get_label(), dream_translate( $rate->get_label() ), $label ) : $label;
}
add_filter( 'woocommerce_cart_shipping_method_full_label', 'dream_shipping_label', 10, 2 );

/**
 * The same on the thank-you page and in My account.
 *
 * @param string $name Delivery method of an order.
 * @return string
 */
function dream_order_shipping_method( $name ) {
	return is_admin() || ! dream_is_arabic() ? $name : dream_translate( $name );
}
add_filter( 'woocommerce_order_shipping_method', 'dream_order_shipping_method' );

/**
 * Leave "Downloads" out of My account: nothing here can be downloaded.
 *
 * @param string[] $items Menu items.
 * @return string[]
 */
function dream_account_menu( $items ) {
	unset( $items['downloads'] );

	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'dream_account_menu' );

/**
 * Say in Arabic what happens to the customer's details.
 *
 * WooCommerce saves this sentence as a setting, in English, with a placeholder
 * inside. An English text changed in the Customizer is left alone.
 *
 * @param string $text Text from the settings.
 * @param string $type 'checkout' or 'registration'.
 * @return string
 */
function dream_privacy_text( $text, $type ) {
	return 'checkout' === $type && dream_is_arabic()
		? __( 'Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our [privacy_policy].', 'dream' )
		: $text;
}
add_filter( 'woocommerce_get_privacy_policy_text', 'dream_privacy_text', 10, 2 );
