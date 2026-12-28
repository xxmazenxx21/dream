<?php
/**
 * The contact details, the tagline and the logo of the order emails.
 *
 * Idempotent: each one is only written while it is empty, so whatever the client
 * enters in the Customizer or in wp-admin is kept. Social links are left out: there
 * are none yet. Run with: make site-details (after make media)
 *
 * @package dream
 */

$dream_details = require __DIR__ . '/site-details-data.php';

foreach ( $dream_details['contact'] as $dream_key => $dream_value ) {
	if ( '' === dream_option( $dream_key ) ) {
		set_theme_mod( 'dream_' . $dream_key, $dream_value );
		WP_CLI::log( "  set {$dream_key}" );
	}
}

if ( '' === (string) get_option( 'blogdescription' ) ) {
	update_option( 'blogdescription', $dream_details['tagline'][0] );
	WP_CLI::log( '  set the tagline' );
}

if ( '' === (string) get_option( 'woocommerce_email_header_image' ) ) {
	$dream_logo = wp_get_attachment_image_url( dream_attachment_id_by_slug( 'dream-logo' ), 'dream-small' );
	if ( ! $dream_logo ) {
		WP_CLI::error( 'there is no logo - run make media first' );
	}
	update_option( 'woocommerce_email_header_image', $dream_logo );
	WP_CLI::log( '  set the logo of the order emails' );
}

WP_CLI::success( 'Site details are in place.' );
