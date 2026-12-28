<?php
/**
 * Create the two product categories, each with its thumbnail and description.
 *
 * Idempotent: a category that exists keeps its name, and its thumbnail and
 * description unless they are empty. Creates no products.
 * Run with: make categories (after make media, which imports the thumbnails)
 *
 * @package dream
 */

$dream_categories = array(
	'adults' => 'Adults',
	'kids'   => 'Kids',
);

$dream_descriptions = ( require __DIR__ . '/products-data.php' )['categories'];

foreach ( $dream_categories as $dream_slug => $dream_name ) {
	$dream_term = get_term_by( 'slug', $dream_slug, 'product_cat' );

	if ( $dream_term ) {
		$dream_term_id = (int) $dream_term->term_id;
		WP_CLI::log( sprintf( '  %-8s %-10s #%d', 'exists', $dream_slug, $dream_term_id ) );
	} else {
		$dream_result = wp_insert_term( $dream_name, 'product_cat', array( 'slug' => $dream_slug ) );
		if ( is_wp_error( $dream_result ) ) {
			WP_CLI::error( "category {$dream_slug}: " . $dream_result->get_error_message() );
		}
		$dream_term_id = (int) $dream_result['term_id'];
		WP_CLI::log( sprintf( '  %-8s %-10s #%d', 'created', $dream_slug, $dream_term_id ) );
	}

	if ( '' === (string) get_term_field( 'description', $dream_term_id, 'product_cat', 'raw' ) ) {
		wp_update_term( $dream_term_id, 'product_cat', array( 'description' => $dream_descriptions[ $dream_slug ][0] ) );
	}

	if ( ! get_term_meta( $dream_term_id, 'thumbnail_id', true ) ) {
		$dream_image = dream_attachment_id_by_slug( 'category-' . $dream_slug );
		if ( $dream_image ) {
			update_term_meta( $dream_term_id, 'thumbnail_id', $dream_image );
		} else {
			WP_CLI::warning( "no image category-{$dream_slug} - run make media first" );
		}
	}
}

WP_CLI::success( 'Product categories are in place.' );
