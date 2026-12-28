<?php
/**
 * Plugin Name:  Dream Hardening
 * Description:  Keeps user names away from visitors and switches off the file editor and XML-RPC.
 * Author:       Dream
 * Version:      1.0.0
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

// No editing of theme or plugin files from wp-admin.
defined( 'DISALLOW_FILE_EDIT' ) || define( 'DISALLOW_FILE_EDIT', true );

// Nothing here uses XML-RPC, and it is a common way to guess passwords.
add_filter( 'xmlrpc_enabled', '__return_false' );

/**
 * Remove the users endpoints of the REST API for visitors.
 *
 * @param array $endpoints Registered endpoints.
 * @return array
 */
function dream_hide_rest_users( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}

	return array_filter(
		$endpoints,
		static function ( $route ) {
			return 0 !== strpos( $route, '/wp/v2/users' );
		},
		ARRAY_FILTER_USE_KEY
	);
}
add_filter( 'rest_endpoints', 'dream_hide_rest_users' );

/**
 * Author pages do not exist: /author/name/ and /?author=1 are both "not found".
 *
 * Early, because WordPress redirects the second to the first, which would show
 * the user name in the address.
 *
 * @param WP_Query $query Main query.
 * @return void
 */
function dream_no_author_pages( $query ) {
	if ( ! is_admin() && $query->is_main_query() && $query->is_author() ) {
		$query->set_404();
		status_header( 404 );
		nocache_headers();
		remove_action( 'template_redirect', 'redirect_canonical' );
	}
}
add_action( 'parse_query', 'dream_no_author_pages' );

/**
 * Leave users out of WordPress's own sitemap.
 *
 * @param WP_Sitemaps_Provider $provider Sitemap provider.
 * @param string               $name     Provider name.
 * @return WP_Sitemaps_Provider|false
 */
function dream_no_user_sitemap( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'dream_no_user_sitemap', 10, 2 );

/**
 * Name the site, not a user, as the author in embeds.
 *
 * @param array $data oEmbed response data.
 * @return array
 */
function dream_oembed_author( $data ) {
	$data['author_name'] = get_bloginfo( 'name' );
	$data['author_url']  = home_url( '/' );

	return $data;
}
add_filter( 'oembed_response_data', 'dream_oembed_author', 20 );

/**
 * The same in the feeds.
 *
 * @param string $name Author name.
 * @return string
 */
function dream_feed_author( $name ) {
	return is_feed() ? get_bloginfo( 'name' ) : $name;
}
add_filter( 'the_author', 'dream_feed_author' );

/**
 * Do not say on the login screen whether a user name exists.
 *
 * @param string $error Error message.
 * @return string
 */
function dream_login_error( $error ) {
	global $errors;

	$codes = is_wp_error( $errors ) ? $errors->get_error_codes() : array();

	return array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password' ) )
		? 'The user name or the password is not correct.'
		: $error;
}
add_filter( 'login_errors', 'dream_login_error' );
