<?php
/**
 * Trim Rank Math to the modules this site uses and skip its setup wizard and
 * account connection.
 *
 * Idempotent: once configured, the client's own module choices are kept.
 *
 * @package dream
 */

if ( get_option( 'rank_math_wizard_completed' ) ) {
	WP_CLI::log( '  Rank Math already configured' );
	return;
}

update_option( 'rank_math_modules', array( 'sitemap', 'rich-snippet', 'woocommerce', 'link-counter' ) );
update_option( 'rank_math_registration_skip', 1 );
update_option( 'rank_math_wizard_completed', true );
update_option( 'rank_math_is_configured', true );
delete_transient( '_rank_math_activation_redirect' );

WP_CLI::success( 'Rank Math configured.' );
