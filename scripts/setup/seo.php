<?php
/**
 * Rank Math: its modules, and what search engines may see.
 *
 * Runs once per version below, so the client's own choices are kept afterwards.
 * The default share image is set by media.php.
 *
 * @package dream
 */

$dream_version = 2;

if ( (int) get_option( 'dream_seo_setup' ) >= $dream_version ) {
	WP_CLI::log( '  Rank Math already configured' );
	return;
}

// The modules this site uses; no setup wizard and no account connection.
if ( ! get_option( 'rank_math_wizard_completed' ) ) {
	update_option( 'rank_math_modules', array( 'sitemap', 'rich-snippet', 'woocommerce', 'link-counter' ) );
	update_option( 'rank_math_registration_skip', 1 );
	update_option( 'rank_math_wizard_completed', true );
	update_option( 'rank_math_is_configured', true );
	delete_transient( '_rank_math_activation_redirect' );
}

$dream_rank_math = array(
	'rank-math-options-titles'  => array(
		// No user name in the page source or in an author page.
		'disable_author_archives'       => 'on',
		'pt_page_default_rich_snippet'  => 'off',
		'knowledgegraph_type'           => 'company',
		'knowledgegraph_name'           => 'Dream Oral Care',
		'noindex_search'                => 'on',
		'noindex_empty_taxonomies'      => 'on',
	),
	'rank-math-options-sitemap' => array(
		'authors_sitemap'         => 'off',
		'pt_post_sitemap'         => 'off',
		'tax_category_sitemap'    => 'off',
		'tax_product_cat_sitemap' => 'on',
	),
);
foreach ( $dream_rank_math as $dream_name => $dream_values ) {
	update_option( $dream_name, array_merge( (array) get_option( $dream_name, array() ), $dream_values ) );
}

update_option( 'dream_seo_setup', $dream_version );
WP_CLI::success( 'Rank Math configured.' );
