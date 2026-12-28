<?php
/**
 * Create the products and their attributes, from products-data.php.
 *
 * Idempotent by slug: a product that exists, in the trash included, is never
 * changed, so the client's prices and edits are safe. Products are created
 * without a price; the theme then offers a quote instead of the cart. Never
 * touches orders.
 * Run with: make products (after make media and make categories)
 *
 * @package dream
 */

$dream_data = require __DIR__ . '/products-data.php';

/**
 * Create a product attribute and its terms, unless they exist.
 *
 * @param string $slug Attribute slug, without "pa_".
 * @param array  $spec 'label' and 'terms', from products-data.php.
 * @return void
 */
function dream_setup_attribute( $slug, array $spec ) {
	$taxonomy = wc_attribute_taxonomy_name( $slug );

	if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
		$id = wc_create_attribute(
			array(
				'name' => $spec['label'][0],
				'slug' => $slug,
			)
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( "attribute {$slug}: " . $id->get_error_message() );
		}
		WP_CLI::log( sprintf( '  %-8s attribute %s', 'created', $slug ) );
	}

	// WooCommerce registers it on the next request; the terms are needed in this one.
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy( $taxonomy, 'product' );
	}

	$order = 0;
	foreach ( $spec['terms'] as $term_slug => $name ) {
		++$order;
		if ( get_term_by( 'slug', $term_slug, $taxonomy ) ) {
			continue;
		}
		$term = wp_insert_term( $name[0], $taxonomy, array( 'slug' => $term_slug ) );
		if ( is_wp_error( $term ) ) {
			WP_CLI::error( "{$slug} {$term_slug}: " . $term->get_error_message() );
		}
		update_term_meta( $term['term_id'], 'order', $order );
	}
}

/**
 * ID of the product with this slug, whatever its status.
 *
 * @param string $slug Product slug.
 * @return int 0 when there is none.
 */
function dream_setup_find_product( $slug ) {
	// WordPress renames a trashed post, and one the client threw away must not
	// come back.
	foreach ( array( $slug, $slug . '__trashed' ) as $name ) {
		$found = get_posts(
			array(
				'name'        => $name,
				'post_type'   => 'product',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		if ( $found ) {
			return (int) $found[0];
		}
	}

	return 0;
}

/**
 * Create one product, with its variations when it has several kinds of bristles.
 *
 * @param string $slug  Product slug.
 * @param array  $spec  One product from products-data.php.
 * @param int    $order Position in the shop.
 * @return int Product ID.
 */
function dream_setup_product( $slug, array $spec, $order ) {
	$category = get_term_by( 'slug', $spec['category'], 'product_cat' );
	$image    = dream_attachment_id_by_slug( 'product-' . $slug );

	if ( ! $category || ! $image ) {
		WP_CLI::error( "{$slug}: no category or no image - run make media and make categories first" );
	}

	$options     = array(
		'bristles' => isset( $spec['bristles'] ) ? $spec['bristles'] : array(),
		'contents' => isset( $spec['contents'] ) ? $spec['contents'] : array(),
		'made-in'  => array( 'egypt' ),
	);
	$is_variable = count( $options['bristles'] ) > 1;
	$attributes  = array();

	foreach ( array_filter( $options ) as $key => $terms ) {
		$taxonomy  = wc_attribute_taxonomy_name( $key );
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $key ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options(
			array_map(
				static function ( $term ) use ( $taxonomy ) {
					return (int) get_term_by( 'slug', $term, $taxonomy )->term_id;
				},
				$terms
			)
		);
		$attribute->set_position( count( $attributes ) );
		$attribute->set_visible( true );
		$attribute->set_variation( $is_variable && 'bristles' === $key );
		$attributes[] = $attribute;
	}

	$description = '';
	if ( ! empty( $spec['points'] ) ) {
		$description = "<ul>\n<li>" . implode( "</li>\n<li>", array_column( $spec['points'], 0 ) ) . "</li>\n</ul>";
	}

	$product = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
	$product->set_name( $spec['name'] . ' Toothbrush' );
	$product->set_slug( $slug );
	$product->set_status( empty( $spec['draft'] ) ? 'publish' : 'draft' );
	$product->set_featured( ! empty( $spec['featured'] ) );
	$product->set_menu_order( $order );
	$product->set_short_description( $spec['short'][0] );
	$product->set_description( $description );
	$product->set_category_ids( array( (int) $category->term_id ) );
	$product->set_image_id( $image );
	$product->set_attributes( $attributes );
	if ( $is_variable ) {
		$product->set_default_attributes( array( 'pa_bristles' => 'soft' ) );
	}
	$id = $product->save();

	if ( $is_variable ) {
		foreach ( $options['bristles'] as $index => $term ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $id );
			$variation->set_attributes( array( 'pa_bristles' => $term ) );
			$variation->set_menu_order( $index + 1 );
			$variation->save();
		}
	}

	return $id;
}

foreach ( $dream_data['attributes'] as $dream_slug => $dream_spec ) {
	dream_setup_attribute( $dream_slug, $dream_spec );
}

$dream_order   = 0;
$dream_created = 0;
foreach ( $dream_data['products'] as $dream_slug => $dream_spec ) {
	++$dream_order;
	$dream_id    = dream_setup_find_product( $dream_slug );
	$dream_state = 'exists';

	if ( ! $dream_id ) {
		$dream_id    = dream_setup_product( $dream_slug, $dream_spec, $dream_order );
		$dream_state = 'created';
		++$dream_created;
	}
	WP_CLI::log( sprintf( '  %-8s %-20s #%d', $dream_state, $dream_slug, $dream_id ) );
}

WP_CLI::success( "{$dream_created} product(s) created." );
