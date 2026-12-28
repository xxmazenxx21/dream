<?php
/**
 * Store options and the classic cart/checkout pages.
 *
 * Idempotent. Re-running puts the options in $dream_options back to the values
 * below, so change a store-wide default here as well as in wp-admin. Payment,
 * delivery, the store address and the email recipient are written once and then
 * belong to the client. Never touches products or orders. Run with: make store-setup
 *
 * @package dream
 */

// WooCommerce finishes a new installation on the first visit to wp-admin: order
// storage, the current email design. Do it now, so that a new site is complete
// before anybody logs in. Does nothing on an existing one.
WC_Install::newly_installed();

$dream_options = array(
	'timezone_string'                                 => 'Africa/Cairo',

	// Egypt, EGP, no tax.
	'woocommerce_default_country'                     => 'EG:EGC',
	'woocommerce_currency'                            => 'EGP',
	'woocommerce_currency_pos'                        => 'left_space',
	'woocommerce_calc_taxes'                          => 'no',
	'woocommerce_prices_include_tax'                  => 'no',

	// Sell and deliver inside Egypt only. Export goes through quotes.
	'woocommerce_allowed_countries'                   => 'specific',
	'woocommerce_specific_allowed_countries'          => array( 'EG' ),
	'woocommerce_ship_to_countries'                   => 'specific',
	'woocommerce_specific_ship_to_countries'          => array( 'EG' ),
	'woocommerce_enable_shipping_calc'                => 'no',

	// The rest of the address fields are in the theme, inc/checkout.php.
	'woocommerce_checkout_phone_field'                => 'required',
	'woocommerce_checkout_company_field'              => 'hidden',
	'woocommerce_checkout_address_2_field'            => 'hidden',

	// Guests can buy; they may also create an account while doing so.
	'woocommerce_enable_guest_checkout'               => 'yes',
	'woocommerce_enable_signup_and_login_from_checkout' => 'yes',

	// A new shop would only show empty review sections.
	'woocommerce_enable_reviews'                      => 'no',

	// WooCommerce hides a new store behind a "coming soon" page by default.
	'woocommerce_coming_soon'                         => 'no',

	// Order emails in the brand's colours, from scripts/brand/tokens.py.
	'woocommerce_email_auto_sync_with_theme'          => 'no',
	'woocommerce_email_base_color'                    => '#1b2f78',
	'woocommerce_email_background_color'              => '#f7fafd',
	'woocommerce_email_body_background_color'         => '#ffffff',
	'woocommerce_email_text_color'                    => '#1b2f78',
	'woocommerce_email_footer_text_color'             => '#4f5b7a',
	'woocommerce_email_header_image_width'            => '160',

	// It sets marketing cookies for every visitor, and the Policies page says that
	// the site only uses the cookies it needs.
	'woocommerce_feature_order_attribution_enabled'   => 'no',

	// Onboarding, tracking and marketing prompts.
	'woocommerce_onboarding_profile'                  => array( 'skipped' => true ),
	'woocommerce_task_list_hidden'                    => 'yes',
	'woocommerce_allow_tracking'                      => 'no',
	'woocommerce_show_marketplace_suggestions'        => 'no',
	'woocommerce_merchant_email_notifications'        => 'no',
);

foreach ( $dream_options as $name => $value ) {
	update_option( $name, $value );
}
delete_transient( '_wc_activation_redirect' );
WP_CLI::log( sprintf( '  %d store options set', count( $dream_options ) ) );

// --- what the client may change: written only while it is still the default -----

$dream_details  = require __DIR__ . '/site-details-data.php';
$dream_defaults = array(
	'woocommerce_store_address'     => array( '', 'Al Narges Villas, District 2, Villa 28' ),
	'woocommerce_store_city'        => array( '', 'Fifth Settlement' ),
	'woocommerce_email_footer_text' => array( '{site_title}<br />{store_address}', '{site_title}<br />' . $dream_details['tagline'][0] ),
);
foreach ( $dream_defaults as $name => $values ) {
	if ( (string) get_option( $name ) === $values[0] ) {
		update_option( $name, $values[1] );
		WP_CLI::log( "  set {$name}" );
	}
}

$dream_new_order = (array) get_option( 'woocommerce_new_order_settings', array() );
if ( empty( $dream_new_order['recipient'] ) || get_option( 'admin_email' ) === $dream_new_order['recipient'] ) {
	update_option(
		'woocommerce_new_order_settings',
		array_merge( array( 'enabled' => 'yes' ), array_filter( $dream_new_order ), array( 'recipient' => $dream_details['contact']['form_email'] ) )
	);
	WP_CLI::log( '  set the recipient of new order emails' );
}

// Cash on delivery. WooCommerce's other payment methods are off until somebody
// switches them on, and that choice is never undone here.
if ( ! get_option( 'woocommerce_cod_settings' ) ) {
	update_option(
		'woocommerce_cod_settings',
		array(
			'enabled'            => 'yes',
			'title'              => 'Cash on delivery',
			'description'        => 'Pay when you receive your order.',
			'instructions'       => 'Pay when you receive your order.',
			'enable_for_methods' => array(),
			'enable_for_virtual' => 'no',
		)
	);
	WP_CLI::log( '  switched on cash on delivery' );
}

/*
 * One delivery zone, Egypt, with a flat rate that is switched OFF and has no
 * cost: the client has not given it yet, and until then no order can be placed.
 * inc/checkout.php also refuses a flat rate of zero. Created once and never
 * touched again, whatever happens to it afterwards.
 */
if ( ! get_option( 'dream_shipping_zone' ) ) {
	global $wpdb;

	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'Egypt' );
	$zone->add_location( 'EG', 'country' );
	$zone->save();

	$instance = $zone->add_shipping_method( 'flat_rate' );
	update_option(
		"woocommerce_flat_rate_{$instance}_settings",
		array(
			'title'      => 'Delivery',
			'tax_status' => 'none',
			'cost'       => '',
		)
	);
	// WooCommerce has no function for this; its own settings screen does the same.
	$wpdb->update( $wpdb->prefix . 'woocommerce_shipping_zone_methods', array( 'is_enabled' => 0 ), array( 'instance_id' => $instance ) );
	WC_Cache_Helper::get_transient_version( 'shipping', true );

	update_option( 'dream_shipping_zone', $zone->get_id() );
	WP_CLI::log( '  created the Egypt delivery zone, with its flat rate switched off' );
}

// --- pages -------------------------------------------------------------------

// WooCommerce creates its pages on activation; this only fills in missing ones.
if ( wc_get_page_id( 'shop' ) < 1 || wc_get_page_id( 'cart' ) < 1 || wc_get_page_id( 'checkout' ) < 1 || wc_get_page_id( 'myaccount' ) < 1 ) {
	WC_Install::create_pages();
}

/*
 * New stores get the block cart and checkout. The theme styles the classic
 * templates, so both pages carry the shortcodes instead - see CLAUDE.md.
 */
$dream_classic = array(
	'cart'     => '[woocommerce_cart]',
	'checkout' => '[woocommerce_checkout]',
);

foreach ( $dream_classic as $key => $shortcode ) {
	$page = get_post( wc_get_page_id( $key ) );

	if ( ! $page ) {
		WP_CLI::error( "WooCommerce has no {$key} page" );
	}

	if ( false === strpos( $page->post_content, $shortcode ) ) {
		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => "<!-- wp:shortcode -->\n{$shortcode}\n<!-- /wp:shortcode -->",
			)
		);
		WP_CLI::log( "  {$key} page switched to {$shortcode}" );
	}
}

// WooCommerce's sample refund policy, as long as nobody has published or edited it.
$dream_refunds = get_page_by_path( 'refund_returns' );
if ( $dream_refunds && 'draft' === $dream_refunds->post_status && $dream_refunds->post_modified === $dream_refunds->post_date ) {
	wp_delete_post( $dream_refunds->ID, true );
	WP_CLI::log( '  removed the sample refund policy draft' );
}

WP_CLI::success( 'Store configured.' );
