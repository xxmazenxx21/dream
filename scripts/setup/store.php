<?php
/**
 * Store options and the classic cart/checkout pages.
 *
 * Idempotent. Re-running puts these options back to the values below, so
 * change a store-wide default here as well as in wp-admin. Never touches
 * products or orders. Run with: make store-setup
 *
 * @package dream
 */

$dream_options = array(
	'timezone_string'                                 => 'Africa/Cairo',

	// Egypt, EGP, no tax.
	'woocommerce_default_country'                     => 'EG:EGC',
	'woocommerce_currency'                            => 'EGP',
	'woocommerce_currency_pos'                        => 'left_space',
	'woocommerce_calc_taxes'                          => 'no',
	'woocommerce_prices_include_tax'                  => 'no',

	// Guests can buy; they may also create an account while doing so.
	'woocommerce_enable_guest_checkout'               => 'yes',
	'woocommerce_enable_signup_and_login_from_checkout' => 'yes',

	// A new shop would only show empty review sections.
	'woocommerce_enable_reviews'                      => 'no',

	// WooCommerce hides a new store behind a "coming soon" page by default.
	'woocommerce_coming_soon'                         => 'no',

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
