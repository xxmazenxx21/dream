<?php
/**
 * WooCommerce integration.
 *
 * Rule for this theme: prefer hooks over template overrides. Only copy a
 * template into woocommerce/ when markup genuinely cannot be reached by a
 * hook - see woocommerce/README.md.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Declare WooCommerce support and gallery features.
 *
 * @return void
 */
function dream_woocommerce_setup() {
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1200,
			'product_grid'          => array(
				'default_rows'    => 3,
				'min_rows'        => 1,
				'default_columns' => 3,
				'min_columns'     => 1,
				'max_columns'     => 6,
			),
		)
	);

	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'dream_woocommerce_setup' );

/*
 * Hook customisations.
 *
 * Everything that changes WooCommerce output lives below this line.
 */

/**
 * Replace WooCommerce's content wrapper with the theme's container.
 *
 * WooCommerce's default wrapper emits `#primary .content-area`, which does not
 * exist in this theme. Swapping it here keeps every store page inside the same
 * container as the rest of the site without overriding a single template.
 *
 * @return void
 */
function dream_wc_wrapper_start() {
	// The hero is printed before the container so it can run edge to edge.
	if ( dream_is_product_search() ) {
		/*
		 * This branch comes first: WordPress treats ?s=x&post_type=product as a
		 * post type archive as well as a search, so is_shop() is true here too
		 * and would otherwise print the catalogue hero over the results.
		 */
		get_template_part(
			'template-parts/page-hero',
			null,
			array(
				/* translators: %s: the search term. */
				'title' => sprintf( __( 'Results for “%s”', 'dream' ), get_search_query( false ) ),
			)
		);
	} elseif ( is_shop() ) {
		get_template_part( 'template-parts/page-hero', null, array( 'title' => woocommerce_page_title( false ) ) );
	} elseif ( is_product_taxonomy() ) {
		$dream_term = get_queried_object();

		get_template_part(
			'template-parts/page-hero',
			null,
			array(
				'title' => $dream_term->name,
				'lead'  => wp_strip_all_tags( $dream_term->description ),
			)
		);
	}

	echo '<div class="dream-container"><main id="main" class="site-main dream-main">';

	if ( is_shop() || is_product_taxonomy() || dream_is_product_search() ) {
		get_template_part( 'template-parts/products/toolbar' );
	}
}

/**
 * Is this request a product search?
 *
 * A search for ?post_type=product is neither is_shop() nor a taxonomy archive,
 * but WooCommerce renders it with archive-product.php - so the hero, the
 * toolbar and the empty state all have to recognise it.
 *
 * @return bool
 */
function dream_is_product_search() {
	return is_search() && 'product' === get_query_var( 'post_type' );
}

/**
 * Close the theme's content wrapper.
 *
 * @return void
 */
function dream_wc_wrapper_end() {
	echo '</main></div>';
}

/**
 * Swap WooCommerce's wrappers for the theme's and hide the duplicated title.
 *
 * @return void
 */
function dream_wc_layout_hooks() {
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

	add_action( 'woocommerce_before_main_content', 'dream_wc_wrapper_start', 10 );
	add_action( 'woocommerce_after_main_content', 'dream_wc_wrapper_end', 10 );

	// The hero above already prints it.
	add_filter( 'woocommerce_show_page_title', '__return_false' );

	// No sidebar anywhere in the design, so the store pages must not ask for
	// one - WooCommerce calls get_sidebar() on every archive by default.
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

	// "Showing 1-4 of 4 results" above a four-item grid is noise; the sorting
	// control stays.
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );

	// WooCommerce's empty state is a bare info notice. Ours explains what
	// happened and offers a way back to the full catalogue.
	remove_action( 'woocommerce_no_products_found', 'wc_no_products_found', 10 );
	add_action( 'woocommerce_no_products_found', 'dream_no_products_found', 10 );

	// The sorting control moves into the toolbar row beside the search field;
	// template-parts/products/toolbar.php prints it.
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

	// The loop price is replaced so variable products can say "From ..." only
	// when their variations actually differ in price.
	remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
	add_action( 'woocommerce_after_shop_loop_item_title', 'dream_loop_price', 10 );

	// Category label above the product name.
	add_action( 'woocommerce_shop_loop_item_title', 'dream_loop_category_label', 5 );

	// --- single product -----------------------------------------------------
	// Category label above the product title, matching the cards.
	add_action( 'woocommerce_single_product_summary', 'dream_single_category_label', 4 );

	// Quantity stepper controls around WooCommerce's own number input.
	add_action( 'woocommerce_before_quantity_input_field', 'dream_quantity_minus' );
	add_action( 'woocommerce_after_quantity_input_field', 'dream_quantity_plus' );
}
add_action( 'template_redirect', 'dream_wc_layout_hooks' );

/**
 * Keep the header cart badge in sync after an AJAX add-to-cart.
 *
 * WooCommerce's cart-fragments script replaces every element matching a key in
 * this array with the markup it maps to, so the badge updates for guests and
 * signed-in customers alike without any custom request.
 *
 * @param array $fragments Cart fragments.
 * @return array
 */
function dream_cart_fragment( $fragments ) {
	$fragments['.dream-cart__count'] = dream_cart_badge();

	// The screen-reader label travels with it, so the announced count matches.
	$count = dream_cart_count();

	$fragments['[data-cart-label]'] = sprintf(
		'<span class="screen-reader-text" data-cart-label>%s</span>',
		esc_html(
			sprintf(
				/* translators: %s: number of items in the cart. */
				_n( '%s item in cart', '%s items in cart', $count, 'dream' ),
				number_format_i18n( $count )
			)
		)
	);

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'dream_cart_fragment' );

/**
 * Products per row in the shop grid.
 *
 * The CSS grid is responsive on its own; this only keeps WooCommerce's own
 * column classes consistent with it.
 *
 * @return int
 */
function dream_loop_columns() {
	return 3;
}
add_filter( 'loop_shop_columns', 'dream_loop_columns' );

/**
 * Products per page on the shop archive.
 *
 * @return int
 */
function dream_products_per_page() {
	return 12;
}
add_filter( 'loop_shop_per_page', 'dream_products_per_page' );

/*
 * Further customisations belong here: remove_action / add_action against
 * woocommerce_* hooks. Keep each change small and commented with why.
 *
 * Reference hooks:
 *   woocommerce_before_shop_loop_item / woocommerce_after_shop_loop_item
 *   woocommerce_single_product_summary
 *   woocommerce_before_cart / woocommerce_before_checkout_form
 */

/**
 * Price shown on a product card.
 *
 * WooCommerce renders a range for variable products, which reads oddly when
 * every variation costs the same. This says "From X" only when the variations
 * genuinely differ, and otherwise falls back to the normal price.
 *
 * @return void
 */
function dream_loop_price() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	if ( $product->is_type( 'variable' ) ) {
		$min = $product->get_variation_price( 'min', true );
		$max = $product->get_variation_price( 'max', true );

		if ( $min !== $max ) {
			printf(
				'<span class="price">%s</span>',
				wp_kses_post(
					sprintf(
						/* translators: %s: the lowest price among a product's variations. */
						__( 'From %s', 'dream' ),
						wc_price( $min )
					)
				)
			);
			return;
		}
	}

	printf( '<span class="price">%s</span>', wp_kses_post( $product->get_price_html() ) );
}

/**
 * Category label printed above a product card's name.
 *
 * @return void
 */
function dream_loop_category_label() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$terms = get_the_terms( $product->get_id(), 'product_cat' );

	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}

	$term = reset( $terms );

	printf( '<span class="dream-loop__cat">%s</span>', esc_html( $term->name ) );
}

/**
 * Button label for a variable product in the loop.
 *
 * WooCommerce says "Select options"; this wording is translatable through the
 * theme's own text domain.
 *
 * @param string     $text    Button text.
 * @param WC_Product $product Product.
 * @return string
 */
function dream_loop_add_to_cart_text( $text, $product ) {
	if ( $product instanceof WC_Product && $product->is_type( 'variable' ) ) {
		return __( 'Choose options', 'dream' );
	}

	return $text;
}
add_filter( 'woocommerce_product_add_to_cart_text', 'dream_loop_add_to_cart_text', 10, 2 );

/**
 * Translate variation descriptions for Arabic pages.
 *
 * WooCommerce ships variation data to the browser inside the
 * data-product_variations JSON attribute. TranslatePress works on rendered
 * HTML and never looks inside an attribute's JSON, so without this the
 * chosen variation's description stays English on /ar/.
 *
 * @param array $data Variation data passed to the front end.
 * @return array
 */
function dream_translate_variation( $data ) {
	if ( ! empty( $data['variation_description'] ) ) {
		$data['variation_description'] = dream_translate( $data['variation_description'] );
	}

	return $data;
}
add_filter( 'woocommerce_available_variation', 'dream_translate_variation' );

/**
 * Category label above the single product title.
 *
 * @return void
 */
function dream_single_category_label() {
	global $product;

	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$terms = get_the_terms( $product->get_id(), 'product_cat' );

	if ( ! $terms || is_wp_error( $terms ) ) {
		return;
	}

	$term = reset( $terms );

	printf(
		'<a class="dream-single__cat" href="%s">%s</a>',
		esc_url( (string) get_term_link( $term ) ),
		esc_html( $term->name )
	);
}

/**
 * Minus control for the quantity stepper.
 *
 * Printed server-side around WooCommerce's own input so the field still works
 * when JavaScript is unavailable; src/js/modules/product.js wires the buttons.
 *
 * @return void
 */
function dream_quantity_minus() {
	printf(
		'<button type="button" class="dream-qty__btn" data-qty="down" aria-label="%s">&minus;</button>',
		esc_attr__( 'Decrease quantity', 'dream' )
	);
}

/**
 * Plus control for the quantity stepper.
 *
 * @return void
 */
function dream_quantity_plus() {
	printf(
		'<button type="button" class="dream-qty__btn" data-qty="up" aria-label="%s">+</button>',
		esc_attr__( 'Increase quantity', 'dream' )
	);
}

/**
 * Expose what the front-end scripts need for AJAX add-to-cart.
 *
 * WooCommerce only wires AJAX add-to-cart on archives; the single product page
 * posts to the same endpoint, so the script needs the base URL and the strings.
 *
 * @return void
 */
function dream_localize_product_script() {
	if ( ! wp_script_is( 'dream-main', 'enqueued' ) ) {
		return;
	}

	wp_localize_script(
		'dream-main',
		'dreamShop',
		array(
			'ajaxUrl' => function_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			'i18n'    => array(
				'added'    => __( 'Added to your cart', 'dream' ),
				'viewCart' => __( 'View cart', 'dream' ),
				'error'    => __( 'Sorry, that could not be added to your cart.', 'dream' ),
				'dismiss'  => __( 'Dismiss', 'dream' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'dream_localize_product_script', 20 );

/**
 * Keep variation attributes out of the variation's title.
 *
 * By default WooCommerce renders a cart line as "Product - Medium" and then
 * suppresses the attribute list to avoid repeating itself. The labelled form
 * ("Size: Medium" under the name) is clearer and, unlike the appended title,
 * both halves of it translate.
 *
 * Applies wherever a variation is named - cart, checkout, order emails and the
 * order screens.
 *
 * @return bool
 */
function dream_variation_title_without_attributes() {
	return false;
}
add_filter( 'woocommerce_product_variation_title_include_attributes', 'dream_variation_title_without_attributes' );

/**
 * Translate attribute labels on Arabic pages.
 *
 * WooCommerce prints the label with a trailing colon - "Size:" - so
 * the rendered text node never matches the plain dictionary entry and
 * TranslatePress leaves it in English. Translating at the source fixes it
 * everywhere the label appears: cart, checkout, the Additional information
 * table and order emails.
 *
 * @param string $label Attribute label.
 * @return string
 */
function dream_translate_attribute_label( $label ) {
	if ( ! is_string( $label ) || '' === $label ) {
		return $label;
	}

	return dream_translate( $label );
}
add_filter( 'woocommerce_attribute_label', 'dream_translate_attribute_label' );

/**
 * Empty state for the shop, a category archive and a product search.
 *
 * @return void
 */
function dream_no_products_found() {
	if ( dream_is_product_search() ) {
		$title = __( 'No products matched your search', 'dream' );
		$text  = __( 'Try a shorter word, or browse the full range below.', 'dream' );
	} else {
		$title = __( 'Nothing here yet', 'dream' );
		$text  = __( 'There are no products here at the moment.', 'dream' );
	}

	// On the unfiltered shop page the link would only point back at itself.
	$show_link = dream_is_product_search() || ! is_shop();
	?>
	<div class="dream-empty">
		<span class="dream-empty__icon" aria-hidden="true">
			<?php echo dream_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG from a fixed list. ?>
		</span>
		<h2 class="dream-empty__title"><?php echo esc_html( $title ); ?></h2>
		<p class="dream-empty__text"><?php echo esc_html( $text ); ?></p>
		<?php if ( $show_link ) : ?>
			<a class="dream-btn dream-btn--accent" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
				<?php esc_html_e( 'View all products', 'dream' ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * The products shown on the home page: featured ones, else the newest.
 *
 * @param int $limit Most products to return.
 * @return int[] Product IDs, empty when the shop has none to show.
 */
function dream_home_product_ids( $limit ) {
	$query = array(
		'status'     => 'publish',
		'visibility' => 'catalog',
		'limit'      => $limit,
		'orderby'    => 'date',
		'order'      => 'DESC',
		'return'     => 'ids',
	);

	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$query['stock_status'] = 'instock';
	}

	$featured = wc_get_products( array_merge( $query, array( 'featured' => true ) ) );

	return $featured ? $featured : wc_get_products( $query );
}
