<?php
/**
 * Remove what `wp core install` puts on a brand-new site: the sample post, the
 * sample page, the draft privacy page and the default widgets.
 *
 * bootstrap.sh runs this once, in the same run that performed the install. It
 * is never run against a site that already existed.
 *
 * @package dream
 */

$dream_samples = array(
	'hello-world'    => 'post',
	'sample-page'    => 'page',
	'privacy-policy' => 'page',
);

foreach ( $dream_samples as $slug => $sample_type ) {
	$found = get_posts(
		array(
			'name'        => $slug,
			'post_type'   => $sample_type,
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);

	if ( $found ) {
		wp_delete_post( (int) $found[0], true );
		WP_CLI::log( "  removed sample {$sample_type}: {$slug}" );
	}
}

update_option( 'wp_page_for_privacy_policy', 0 );
update_option( 'blogdescription', '' );

/*
 * The theme registers no widget areas, but the default Search, Recent Posts
 * and Recent Comments widgets still exist as rows. Left there, they would
 * appear on every shop page the moment anything registered a sidebar.
 */
update_option( 'sidebars_widgets', array( 'wp_inactive_widgets' => array() ) );
WP_CLI::log( '  cleared the default widgets' );
