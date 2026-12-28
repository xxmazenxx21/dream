<?php
/**
 * The WordPress-side checks of `make verify`, in one WP-CLI call.
 *
 * Read-only: it submits, stores and emails nothing. Prints one
 * "yes|label" or "no|label" line per check, which verify.sh turns into results.
 *
 * @package dream
 */

$check = static function ( $ok, $label ) {
	WP_CLI::line( ( $ok ? 'yes' : 'no' ) . '|' . $label );
};

// --- plugins and store options -------------------------------------------------

foreach ( array( 'WooCommerce', 'TRP_Translate_Press', 'RankMath', 'QueryMonitor' ) as $class ) {
	$check( class_exists( $class ), "plugin is active: {$class}" );
}

$expected = array(
	'woocommerce_currency'              => 'EGP',
	'woocommerce_calc_taxes'            => 'no',
	'woocommerce_enable_guest_checkout' => 'yes',
	'woocommerce_allow_tracking'        => 'no',
	'woocommerce_coming_soon'           => 'no',
	'permalink_structure'               => '/%postname%/',
);
foreach ( $expected as $name => $value ) {
	$check( get_option( $name ) === $value, "{$name} = {$value}" );
}
$check( 0 === strpos( (string) get_option( 'woocommerce_default_country' ), 'EG' ), 'store country is Egypt' );

// Classic shortcodes, or the theme's cart and checkout styling never applies.
foreach ( array( 'cart', 'checkout' ) as $page_key ) {
	$content = (string) get_post_field( 'post_content', wc_get_page_id( $page_key ) );
	$check( false !== strpos( $content, "[woocommerce_{$page_key}]" ), "{$page_key} page uses the classic shortcode" );
}
$check( 'products' === get_post_field( 'post_name', wc_get_page_id( 'shop' ) ), 'the shop page has the slug "products"' );

// --- structure -------------------------------------------------------------------

$check( 'page' === get_option( 'show_on_front' ) && 'home' === get_post_field( 'post_name', (int) get_option( 'page_on_front' ) ), 'Home is the static front page' );

foreach ( array( 'primary', 'footer-quick' ) as $location ) {
	$check( has_nav_menu( $location ), "menu assigned: {$location}" );
}
global $wp_registered_sidebars;
$check( empty( $wp_registered_sidebars ), 'no widget areas are registered' );

global $wpdb;
foreach ( array( 'trp_dictionary_en_us_ar', 'trp_gettext_ar', 'trp_gettext_en_us' ) as $table ) {
	$name = $wpdb->prefix . $table;
	$check( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) === $name, "TranslatePress table exists: {$table}" );
}

// TranslatePress marks titles in the loop with a tag. A template that escapes the
// tag along with the title stores rows like these and stays in English.
$escaped = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}trp_dictionary_en_us_ar WHERE original LIKE '%trp-post-container%'" );
$check( '0' === $escaped, "no template escapes TranslatePress's title marker ({$escaped} rows)" );

$menu_pages = static function ( $location ) {
	$locations = get_nav_menu_locations();
	$items     = isset( $locations[ $location ] ) ? wp_get_nav_menu_items( $locations[ $location ] ) : array();
	return array_map( 'intval', wp_list_pluck( $items ? $items : array(), 'object_id' ) );
};
$policies = (int) get_option( 'wp_page_for_privacy_policy' );
$check( $policies && 'publish' === get_post_status( $policies ) && (int) get_option( 'woocommerce_terms_page_id' ) === $policies, 'one published page is both the privacy and the terms page' );
$check( $policies && in_array( $policies, $menu_pages( 'footer-quick' ), true ) && ! in_array( $policies, $menu_pages( 'primary' ), true ), 'Policies is in the footer menu and not in the header' );

// --- selling -----------------------------------------------------------------------

$check( array( 'EG' ) === array_keys( WC()->countries->get_allowed_countries() ) && array( 'EG' ) === array_keys( WC()->countries->get_shipping_countries() ), 'the shop sells and delivers to Egypt only' );
$fields = WC()->countries->get_address_fields( 'EG', 'billing_' );
$check( ! array_intersect( array( 'billing_postcode', 'billing_company', 'billing_address_2' ), array_keys( $fields ) ) && ! empty( $fields['billing_phone']['required'] ) && ! empty( $fields['billing_state']['required'] ), 'the checkout asks for a phone and a governorate, and for no postcode' );

// An order may never leave with free delivery because nobody entered the cost.
$rate = static function ( $cost ) {
	return new WC_Shipping_Rate( 'flat_rate:1', 'Delivery', $cost, array(), 'flat_rate' );
};
$rates = apply_filters( 'woocommerce_package_rates', array( 'none' => $rate( '' ), 'zero' => $rate( '0' ), 'paid' => $rate( '50' ) ), array() );
$check( array( 'paid' ) === array_keys( $rates ), 'a flat rate without a cost is never offered' );
$check( 'no' === get_option( 'woocommerce_feature_order_attribution_enabled' ), 'no marketing cookies from order attribution' );
$check( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT, 'the file editor is off' );

// --- contact form ------------------------------------------------------------------

$type = get_post_type_object( 'dream_message' );
$check( $type && ! $type->public && ! $type->publicly_queryable && ! $type->show_in_rest && 'do_not_allow' === $type->cap->create_posts, 'the messages post type is private, non-REST and read-only' );

$recipient = dream_option( 'form_email' );
$check( is_email( dream_contact_recipient() ) && ( $recipient ? $recipient : get_option( 'admin_email' ) ) === dream_contact_recipient(), 'contact form has a recipient' );

// The validator is pure, so its rules can be exercised without submitting.
$valid = array(
	'name'    => 'Test',
	'phone'   => '+20 100 000 0000',
	'email'   => 'a@example.com',
	'message' => 'Hello',
);
$cases = array(
	array( array(), '' ),
	array( array( 'email' => '' ), '' ),
	array( array( 'name' => '' ), 'name' ),
	array( array( 'phone' => '+44 (0)20 7946-0958' ), '' ),
	array( array( 'phone' => '12345' ), 'phone' ),
	array( array( 'phone' => '0100ABC0000' ), 'phone' ),
	array( array( 'email' => 'nope' ), 'email' ),
	array( array( 'message' => '' ), 'message' ),
);
$wrong = 0;
foreach ( $cases as $case ) {
	$result = dream_contact_validate( array_merge( $valid, $case[0] ) );
	$wrong += implode( ',', array_keys( $result['errors'] ) ) === $case[1] ? 0 : 1;
}
$check( 0 === $wrong, "validator accepts and rejects the right input ({$wrong} wrong)" );
