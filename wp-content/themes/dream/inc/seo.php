<?php
/**
 * Arabic SEO metadata and structured data.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/*
 * Arabic SEO title and description.
 *
 * TranslatePress's free tier does not translate <title> or
 * <meta name="description"> - that is its premium SEO Pack. Its "title"
 * node accessor matches the HTML title="" attribute, not the document title,
 * so Arabic pages would otherwise ship the English metadata.
 *
 * Rather than depend on a paid add-on, the Arabic pair is stored as post meta
 * beside Rank Math's own fields (dream_seo_title_ar, dream_seo_description_ar)
 * and swapped in on Arabic requests. Works for any post, page or product
 * category that has it; a category keeps it as term meta.
 */

/**
 * Arabic SEO value for the current queried object.
 *
 * @param string $which Either 'title' or 'description'.
 * @return string Empty string when there is nothing to swap in.
 */
function dream_arabic_seo( $which ) {
	if ( ! dream_is_arabic() || is_admin() ) {
		return '';
	}

	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		return (string) get_term_meta( get_queried_object_id(), 'dream_seo_' . $which . '_ar', true );
	}

	$object_id = 0;

	// A product search is the shop's archive too, but not its page.
	if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		$object_id = (int) wc_get_page_id( 'shop' );
	} elseif ( is_front_page() ) {
		$object_id = (int) get_option( 'page_on_front' );
	} elseif ( is_singular() ) {
		$object_id = get_queried_object_id();
	}

	if ( ! $object_id ) {
		return '';
	}

	return (string) get_post_meta( $object_id, 'dream_seo_' . $which . '_ar', true );
}

/**
 * Swap the document title on Arabic pages.
 *
 * @param string $title Title from Rank Math.
 * @return string
 */
function dream_filter_seo_title( $title ) {
	$arabic = dream_arabic_seo( 'title' );

	return '' !== $arabic ? $arabic : $title;
}
add_filter( 'rank_math/frontend/title', 'dream_filter_seo_title' );
add_filter( 'rank_math/opengraph/facebook/og_title', 'dream_filter_seo_title' );
add_filter( 'rank_math/opengraph/twitter/twitter_title', 'dream_filter_seo_title' );

/**
 * Swap the meta description on Arabic pages.
 *
 * @param string $description Description from Rank Math.
 * @return string
 */
function dream_filter_seo_description( $description ) {
	$arabic = dream_arabic_seo( 'description' );

	if ( '' !== $arabic ) {
		return $arabic;
	}

	// A product without one of its own shows its short description.
	return is_string( $description ) && is_singular( 'product' ) ? dream_translate( $description ) : $description;
}
add_filter( 'rank_math/frontend/description', 'dream_filter_seo_description' );
add_filter( 'rank_math/opengraph/facebook/og_description', 'dream_filter_seo_description' );
add_filter( 'rank_math/opengraph/twitter/twitter_description', 'dream_filter_seo_description' );

/*
 * Arabic product metadata.
 *
 * TranslatePress swaps text nodes, which covers the visible product copy. Three
 * things escape it, all handled here:
 *
 *   - the WooCommerce breadcrumb, whose last crumb shares a text node with the
 *     separator, so it never matches a dictionary entry;
 *   - og:title and twitter:title, which Rank Math writes into attributes;
 *   - the Product JSON-LD, which lives inside a <script>.
 */

/**
 * Translate the final WooCommerce breadcrumb crumb.
 *
 * @param array $crumbs Breadcrumb trail, each entry [ label, url ].
 * @return array
 */
function dream_translate_breadcrumb( $crumbs ) {
	if ( ! dream_is_arabic() || ! is_array( $crumbs ) ) {
		return $crumbs;
	}

	foreach ( $crumbs as $index => $crumb ) {
		if ( isset( $crumb[0] ) && is_string( $crumb[0] ) ) {
			$crumbs[ $index ][0] = dream_translate( $crumb[0] );
		}
	}

	return $crumbs;
}
add_filter( 'woocommerce_get_breadcrumb', 'dream_translate_breadcrumb' );

/**
 * The current singular object's title, translated when one exists.
 *
 * @return array{original:string,translated:string} Empty strings when not applicable.
 */
function dream_arabic_post_title() {
	$empty = array(
		'original'   => '',
		'translated' => '',
	);

	if ( ! dream_is_arabic() || is_admin() || ! is_singular() ) {
		return $empty;
	}

	$original = get_the_title( get_queried_object_id() );

	if ( '' === $original ) {
		return $empty;
	}

	$translated = dream_translate( $original );

	return $translated === $original ? $empty : array(
		'original'   => $original,
		'translated' => $translated,
	);
}

/**
 * Swap the product name inside Rank Math's composed titles.
 *
 * Rank Math builds "%title% %sep% %sitename%", so the whole string never
 * matches a dictionary entry - only the title portion is replaced.
 *
 * @param string $title Composed title.
 * @return string
 */
function dream_translate_composed_title( $title ) {
	$name = dream_arabic_post_title();

	if ( '' === $name['original'] || ! is_string( $title ) ) {
		return $title;
	}

	return str_replace( $name['original'], $name['translated'], $title );
}
add_filter( 'rank_math/frontend/title', 'dream_translate_composed_title', 20 );
add_filter( 'rank_math/opengraph/facebook/og_title', 'dream_translate_composed_title', 20 );
add_filter( 'rank_math/opengraph/twitter/twitter_title', 'dream_translate_composed_title', 20 );

/**
 * Translate the Product entity in Rank Math's JSON-LD.
 *
 * @param array $data Rank Math JSON-LD entities.
 * @return array
 */
function dream_translate_product_schema( $data ) {
	if ( ! dream_is_arabic() || ! is_array( $data ) ) {
		return $data;
	}

	foreach ( $data as $key => $entity ) {
		if ( ! is_array( $entity ) || ! isset( $entity['@type'] ) || 'Product' !== $entity['@type'] ) {
			continue;
		}

		foreach ( array( 'name', 'description' ) as $field ) {
			if ( ! empty( $entity[ $field ] ) && is_string( $entity[ $field ] ) ) {
				// Rank Math composes these from templates, so translate the
				// product name inside them rather than the whole string.
				$data[ $key ][ $field ] = dream_translate_composed_title(
					dream_translate( $entity[ $field ] )
				);
			}
		}
	}

	return $data;
}
add_filter( 'rank_math/json_ld', 'dream_translate_product_schema', 20 );

/**
 * Add the real contact details to Rank Math's Organization entity.
 *
 * Rank Math already emits an Organization carrying only a name, so the details
 * are merged into it rather than published as a second block - two
 * Organization entities on one page would just make a search engine choose.
 *
 * The values come from the same Customizer settings the footer and the contact
 * page read, so there is one source for them.
 *
 * @param array $data Rank Math JSON-LD entities.
 * @return array
 */
function dream_contact_schema( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}

	$phone   = dream_option( 'phone' );
	$email   = dream_option( 'email' );
	$address = dream_translate( dream_option( 'address' ) );

	foreach ( $data as $key => $entity ) {
		if ( ! is_array( $entity ) || ! isset( $entity['@type'] ) || 'Organization' !== $entity['@type'] ) {
			continue;
		}

		if ( '' !== $phone && empty( $entity['telephone'] ) ) {
			$data[ $key ]['telephone'] = $phone;
		}

		if ( '' !== $email && empty( $entity['email'] ) ) {
			$data[ $key ]['email'] = $email;
		}

		if ( '' !== $address && empty( $entity['address'] ) ) {
			$data[ $key ]['address'] = array(
				'@type'          => 'PostalAddress',
				'streetAddress'  => $address,
				'addressCountry' => 'EG',
			);
		}
	}

	return $data;
}
add_filter( 'rank_math/json_ld', 'dream_contact_schema', 25 );

/**
 * Leave the cart, the checkout and the account out of the sitemap: they are
 * noindex.
 *
 * @param array|false $url    Sitemap entry.
 * @param string      $type   Object type.
 * @param object      $record The page, product or category.
 * @return array|false
 */
function dream_sitemap_entry( $url, $type, $record ) {
	if ( 'post' !== $type || ! function_exists( 'wc_get_page_id' ) || ! isset( $record->ID ) ) {
		return $url;
	}

	$private = array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) );

	return in_array( (int) $record->ID, $private, true ) ? false : $url;
}
add_filter( 'rank_math/sitemap/entry', 'dream_sitemap_entry', 10, 3 );

/**
 * List the Arabic address of every page after the English one.
 *
 * TranslatePress only does this in its paid version.
 *
 * @param string $output XML of the entry.
 * @param array  $url    The entry.
 * @return string
 */
function dream_sitemap_arabic( $output, $url ) {
	if ( ! class_exists( 'TRP_Translate_Press' ) || empty( $url['loc'] ) ) {
		return $output;
	}

	$converter = TRP_Translate_Press::get_trp_instance()->get_component( 'url_converter' );
	$arabic    = $converter->get_url_for_language( 'ar', $url['loc'], '' );

	return $arabic && $arabic !== $url['loc']
		? $output . str_replace( '<loc>' . esc_url( $url['loc'] ) . '</loc>', '<loc>' . esc_url( $arabic ) . '</loc>', $output )
		: $output;
}
add_filter( 'rank_math/sitemap/url', 'dream_sitemap_arabic', 10, 2 );
