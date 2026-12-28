<?php
/**
 * Template tags: logo, icons, cart button, contact and social output.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tags allowed when printing an inline SVG icon.
 *
 * @return array<string,array<string,bool>>
 */
function dream_kses_svg() {
	return array(
		'svg'      => array(
			'class'           => true,
			'xmlns'           => true,
			'viewbox'         => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'aria-hidden'     => true,
			'focusable'       => true,
			'role'            => true,
			'width'           => true,
			'height'          => true,
		),
		'path'     => array(
			'd'               => true,
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
		),
		'circle'   => array(
			'cx'           => true,
			'cy'           => true,
			'r'            => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
		),
		'rect'     => array(
			'x'            => true,
			'y'            => true,
			'width'        => true,
			'height'       => true,
			'rx'           => true,
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
		),
		'line'     => array(
			'x1'             => true,
			'y1'             => true,
			'x2'             => true,
			'y2'             => true,
			'stroke'         => true,
			'stroke-width'   => true,
			'stroke-linecap' => true,
		),
		'polyline' => array(
			'points' => true,
			'fill'   => true,
			'stroke' => true,
		),
	);
}

/**
 * Return an inline SVG icon.
 *
 * Icons are inline rather than a sprite sheet so they inherit currentColor and
 * cost no extra request. Decorative by default - pass a label when the icon is
 * the only content of a control.
 *
 * @param string $name Icon name.
 * @return string SVG markup, or an empty string for an unknown icon.
 */
function dream_icon( $name ) {
	$stroke = 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';
	$solid  = 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"';

	switch ( $name ) {
		case 'cart':
			return '<svg ' . $stroke . '><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2.5 3h2.2l2.1 11.2a2 2 0 0 0 2 1.6h7.9a2 2 0 0 0 2-1.6L20.5 7H6"/></svg>';

		case 'menu':
			return '<svg ' . $stroke . '><line x1="3.5" y1="7" x2="20.5" y2="7"/><line x1="3.5" y1="12" x2="20.5" y2="12"/><line x1="3.5" y1="17" x2="20.5" y2="17"/></svg>';

		case 'close':
			return '<svg ' . $stroke . '><line x1="5.5" y1="5.5" x2="18.5" y2="18.5"/><line x1="18.5" y1="5.5" x2="5.5" y2="18.5"/></svg>';

		case 'phone':
			return '<svg ' . $stroke . '><path d="M21 16.5v2.6a1.9 1.9 0 0 1-2.1 1.9 18.6 18.6 0 0 1-8.1-2.9 18.3 18.3 0 0 1-5.6-5.6A18.6 18.6 0 0 1 2.3 4.3 1.9 1.9 0 0 1 4.2 2.2h2.6a1.9 1.9 0 0 1 1.9 1.6c.1 1 .3 1.9.7 2.8a1.9 1.9 0 0 1-.4 2L7.9 9.7a15 15 0 0 0 5.6 5.6l1.1-1.1a1.9 1.9 0 0 1 2-.4c.9.3 1.8.6 2.8.7a1.9 1.9 0 0 1 1.6 2z"/></svg>';

		case 'mail':
			return '<svg ' . $stroke . '><rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="m3 7 8.1 5.6a1.6 1.6 0 0 0 1.8 0L21 7"/></svg>';

		case 'pin':
			return '<svg ' . $stroke . '><path d="M20 10.5c0 5.4-8 11.3-8 11.3s-8-5.9-8-11.3a8 8 0 1 1 16 0z"/><circle cx="12" cy="10.3" r="2.8"/></svg>';

		case 'whatsapp':
			return '<svg ' . $solid . '><path d="M12.04 2a9.9 9.9 0 0 0-8.5 14.9L2 22l5.25-1.37A9.9 9.9 0 1 0 12.04 2zm0 1.8a8.1 8.1 0 1 1-4.1 15.08l-.3-.17-3.12.81.83-3.04-.19-.31A8.1 8.1 0 0 1 12.04 3.8zm4.66 10.3c-.25-.13-1.47-.73-1.7-.81-.23-.09-.4-.13-.56.12s-.64.8-.79.97c-.14.17-.29.19-.54.06a6.6 6.6 0 0 1-3.3-2.88c-.25-.43.25-.4.71-1.32.08-.17.04-.31-.02-.44s-.56-1.35-.77-1.84c-.2-.48-.4-.42-.56-.43h-.48a.92.92 0 0 0-.67.31 2.8 2.8 0 0 0-.87 2.08 4.86 4.86 0 0 0 1.02 2.58 11.1 11.1 0 0 0 4.265 3.76c1.6.69 2.22.75 3.02.63.49-.07 1.47-.6 1.68-1.19.2-.58.2-1.08.14-1.18-.06-.11-.23-.17-.48-.29z"/></svg>';

		case 'facebook':
			return '<svg ' . $solid . '><path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06C2 17.08 5.66 21.25 10.44 22v-7.03H7.9v-2.91h2.54V9.85c0-2.52 1.49-3.91 3.77-3.91 1.1 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.78l-.45 2.91h-2.33V22C18.34 21.25 22 17.08 22 12.06z"/></svg>';

		case 'instagram':
			return '<svg ' . $stroke . '><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none"/></svg>';

		case 'tiktok':
			return '<svg ' . $solid . '><path d="M16.6 2h-2.9v14.1a2.5 2.5 0 1 1-2.5-2.5c.26 0 .5.04.74.11v-2.96a5.5 5.5 0 1 0 4.66 5.43V8.9a6.5 6.5 0 0 0 3.9 1.28V7.23A3.6 3.6 0 0 1 16.6 2z"/></svg>';

		case 'search':
			return '<svg ' . $stroke . '><circle cx="11" cy="11" r="6.5"/><line x1="15.8" y1="15.8" x2="20.5" y2="20.5"/></svg>';

		case 'check':
			return '<svg ' . $stroke . '><polyline points="4.5,12.5 10,18 19.5,6.5"/></svg>';

		case 'toothbrush':
			return '<svg ' . $stroke . '><path d="M3.6 20.4a1.7 1.7 0 0 1 0-2.4L15.3 6.3l2.4 2.4L6 20.4a1.7 1.7 0 0 1-2.4 0z"/><path d="m15.3 6.3 2.9-2.9a1.7 1.7 0 0 1 2.4 2.4l-2.9 2.9"/><path d="m13.6 4.6 2.9-2.9M11.9 6.3l1.7-1.7 1.7 1.7"/></svg>';

		case 'family':
			return '<svg ' . $stroke . '><circle cx="8.5" cy="6.5" r="3.2"/><path d="M2.5 20.5v-2.8a5 5 0 0 1 5-5h2a5 5 0 0 1 3.4 1.3"/><circle cx="17" cy="13" r="2.3"/><path d="M12.8 20.5v-.7a3.3 3.3 0 0 1 3.3-3.3h1.8a3.3 3.3 0 0 1 3.3 3.3v.7"/></svg>';

		case 'pyramids':
			return '<svg ' . $stroke . '><path d="M1.8 19.5 9 7.5l7.2 12z"/><path d="M9 7.5l2.2 12"/><path d="m13.8 15.4 2.9-4.9 5.5 9h-6"/><circle cx="18.6" cy="5.4" r="1.7"/></svg>';

		case 'arrow':
			return '<svg class="dream-btn__arrow" ' . $stroke . '><line x1="4" y1="12" x2="19" y2="12"/><polyline points="13,6 19,12 13,18"/></svg>';

		default:
			return '';
	}
}

/**
 * Print the site logo, linked to the home page.
 *
 * Uses the logo set in Appearance > Customize. Until there is one, the site
 * name is printed as text.
 *
 * @param array $args Optional. Keys: 'class' (link class) and 'placement'
 *                    ('header', 'footer' or 'offcanvas'), which picks the
 *                    display size and, for the footer, the dark-background logo.
 * @return void
 */
function dream_logo( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'class'     => 'dream-brand',
			'placement' => 'header',
		)
	);
	$name = get_bloginfo( 'name' );

	printf( '<a class="%s" href="%s" rel="home">', esc_attr( $args['class'] ), esc_url( home_url( '/' ) ) );

	$logo_id = 'footer' === $args['placement'] ? (int) get_theme_mod( 'dream_footer_logo' ) : 0;

	if ( ! $logo_id || ! wp_attachment_is_image( $logo_id ) ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
	}

	if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
		echo wp_get_attachment_image(
			$logo_id,
			'dream-small',
			false,
			array(
				'class'         => 'custom-logo',
				'alt'           => $name,
				'sizes'         => dream_logo_sizes( $logo_id, $args['placement'] ),
				'loading'       => 'header' === $args['placement'] ? 'eager' : 'lazy',
				// Without this WordPress may hand the logo the high priority that
				// belongs to the hero image.
				'fetchpriority' => 'auto',
			)
		);
	} else {
		printf( '<span class="dream-brand__text">%s</span>', esc_html( $name ) );
	}

	echo '</a>';
}

/**
 * The sizes attribute for a logo, from its proportions and its display height.
 *
 * CSS sets the height and leaves the width automatic, so the width the browser
 * needs to know follows from the image. The heights repeat --dream-logo-height*
 * in src/css/tokens.css, in pixels.
 *
 * @param int    $logo_id   Attachment ID.
 * @param string $placement 'header', 'footer' or 'offcanvas'.
 * @return string
 */
function dream_logo_sizes( $logo_id, $placement ) {
	$image = wp_get_attachment_image_src( $logo_id, 'full' );
	$ratio = $image && $image[2] ? $image[1] / $image[2] : 1;
	$width = static function ( $height ) use ( $ratio ) {
		return (int) ceil( $height * $ratio ) . 'px';
	};

	switch ( $placement ) {
		case 'footer':
			return $width( 80 );
		case 'offcanvas':
			return $width( 48 );
		default:
			return '(min-width: 48rem) ' . $width( 64 ) . ', ' . $width( 52 );
	}
}

/**
 * Current number of items in the cart.
 *
 * @return int
 */
function dream_cart_count() {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return 0;
	}

	return (int) WC()->cart->get_cart_contents_count();
}

/**
 * The cart count badge.
 *
 * Rendered on its own because WooCommerce's cart-fragments script swaps this
 * exact element after an AJAX add-to-cart - see dream_cart_fragment().
 *
 * @return string
 */
function dream_cart_badge() {
	$count = dream_cart_count();

	return sprintf(
		'<span class="dream-cart__count%1$s" aria-hidden="true">%2$s</span>',
		$count ? '' : ' is-empty',
		esc_html( number_format_i18n( $count ) )
	);
}

/**
 * Print the header cart button.
 *
 * @return void
 */
function dream_cart_button() {
	if ( ! function_exists( 'wc_get_cart_url' ) ) {
		return;
	}

	$count = dream_cart_count();

	printf(
		'<a class="dream-cart" href="%1$s">%2$s%3$s<span class="screen-reader-text" data-cart-label>%4$s</span></a>',
		esc_url( wc_get_cart_url() ),
		wp_kses( dream_icon( 'cart' ), dream_kses_svg() ),
		wp_kses_post( dream_cart_badge() ),
		esc_html(
			sprintf(
				/* translators: %s: number of items in the cart. */
				_n( '%s item in cart', '%s items in cart', $count, 'dream' ),
				number_format_i18n( $count )
			)
		)
	);
}

/**
 * Link that opens a WhatsApp chat with the shop.
 *
 * @return string Empty string while no number is set.
 */
function dream_whatsapp_url() {
	$digits = preg_replace( '/\D/', '', dream_option( 'whatsapp' ) );

	return '' !== $digits ? 'https://wa.me/' . $digits : '';
}

/**
 * The WhatsApp number as people read it: +20 111 156 1011.
 *
 * The setting holds the bare digits the link needs.
 *
 * @return string
 */
function dream_whatsapp_number() {
	$digits = preg_replace( '/\D/', '', dream_option( 'whatsapp' ) );
	$phone  = dream_option( 'phone' );

	// The same number as the phone is written the same way.
	if ( preg_replace( '/\D/', '', $phone ) === $digits ) {
		return $phone;
	}

	// Egyptian mobile numbers; any other country keeps its digits together.
	return '+' . preg_replace( '/^(20)(1\d{2})(\d{3})(\d{4})$/', '$1 $2 $3 $4', $digits );
}

/**
 * Print the floating WhatsApp button.
 *
 * Not on the cart and the checkout, where nothing should compete with the order.
 * src/js/modules/whatsapp.js hides it while it would cover a control.
 *
 * @return void
 */
function dream_whatsapp_button() {
	$url = dream_whatsapp_url();

	if ( '' === $url || ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ) {
		return;
	}

	printf(
		'<a class="dream-whatsapp" href="%1$s" target="_blank" rel="noopener" data-whatsapp>%2$s<span class="screen-reader-text">%3$s</span></a>',
		esc_url( $url ),
		wp_kses( dream_icon( 'whatsapp' ), dream_kses_svg() ),
		esc_html__( 'Chat on WhatsApp', 'dream' )
	);
}

/**
 * Whether any contact detail has been filled in.
 *
 * @return bool
 */
function dream_has_contact_details() {
	return '' !== dream_option( 'phone' ) . dream_option( 'email' ) . dream_option( 'address' ) . dream_option( 'whatsapp' );
}

/**
 * Print the footer contact list, skipping anything the client has not filled.
 *
 * @return void
 */
function dream_contact_list() {
	$phone    = dream_option( 'phone' );
	$email    = dream_option( 'email' );
	$address  = dream_option( 'address' );
	$whatsapp = dream_whatsapp_url();

	echo '<ul class="dream-footer__contact">';

	if ( '' !== $phone ) {
		printf(
			'<li>%1$s<a href="tel:%2$s" dir="ltr">%3$s</a></li>',
			wp_kses( dream_icon( 'phone' ), dream_kses_svg() ),
			esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ),
			esc_html( $phone )
		);
	}

	if ( '' !== $whatsapp ) {
		printf(
			'<li>%1$s<a href="%2$s" dir="ltr" rel="noopener">%3$s</a></li>',
			wp_kses( dream_icon( 'whatsapp' ), dream_kses_svg() ),
			esc_url( dream_whatsapp_url() ),
			esc_html( dream_whatsapp_number() )
		);
	}

	if ( '' !== $email ) {
		printf(
			'<li>%1$s<a href="mailto:%2$s" dir="ltr">%2$s</a></li>',
			wp_kses( dream_icon( 'mail' ), dream_kses_svg() ),
			esc_attr( $email )
		);
	}

	if ( '' !== $address ) {
		printf(
			'<li>%1$s<span>%2$s</span></li>',
			wp_kses( dream_icon( 'pin' ), dream_kses_svg() ),
			nl2br( esc_html( $address ) )
		);
	}

	echo '</ul>';
}

/**
 * The social profiles that have a URL set.
 *
 * @return array<string,array{label:string,url:string}> Keyed by icon name.
 */
function dream_social_networks() {
	// WhatsApp is a contact detail with its own row, not a profile to follow.
	$networks = array(
		'facebook'  => array(
			'label' => __( 'Facebook', 'dream' ),
			'url'   => dream_option( 'facebook' ),
		),
		'instagram' => array(
			'label' => __( 'Instagram', 'dream' ),
			'url'   => dream_option( 'instagram' ),
		),
		'tiktok'    => array(
			'label' => __( 'TikTok', 'dream' ),
			'url'   => dream_option( 'tiktok' ),
		),
	);

	return array_filter(
		$networks,
		static function ( $network ) {
			return '' !== $network['url'];
		}
	);
}

/**
 * Print the social icon row, or nothing when no profile is set.
 *
 * @param string $css_class Wrapper class.
 * @return void
 */
function dream_social_links( $css_class = 'dream-social' ) {
	$networks = dream_social_networks();

	if ( empty( $networks ) ) {
		return;
	}

	printf( '<div class="%s">', esc_attr( $css_class ) );

	foreach ( $networks as $key => $network ) {
		printf(
			'<a href="%1$s" rel="noopener" target="_blank">%2$s<span class="screen-reader-text">%3$s</span></a>',
			esc_url( $network['url'] ),
			wp_kses( dream_icon( $key ), dream_kses_svg() ),
			esc_html( $network['label'] )
		);
	}

	echo '</div>';
}

/**
 * Print an image from a Customizer content field.
 *
 * The hero is the Largest Contentful Paint element, so it opts out of
 * lazy-loading and asks the browser to fetch it first. Everything else is
 * below the fold and lazy-loads. Both go through wp_get_attachment_image(), so
 * srcset and sizes come from WordPress.
 *
 * @param string $section Config section key.
 * @param string $field   Config field key.
 * @param array  $args    Optional. Keys: 'size' (registered image size,
 *                        default 'large'), 'class' (extra class names),
 *                        'priority' (true for the LCP image, default false),
 *                        'sizes' (explicit sizes attribute) and 'alt', which
 *                        replaces the image's own; '' marks it decorative.
 * @return bool Whether an image was printed.
 */
function dream_content_image( $section, $field, $args = array() ) {
	$attachment_id = (int) dream_content( $section, $field );

	if ( ! $attachment_id ) {
		return false;
	}

	$args = wp_parse_args(
		$args,
		array(
			'size'     => 'large',
			'class'    => '',
			'priority' => false,
			'sizes'    => '',
		)
	);

	$attr = array(
		'class'    => trim( 'dream-img ' . $args['class'] ),
		'decoding' => 'async',
	);

	if ( $args['priority'] ) {
		$attr['loading']       = 'eager';
		$attr['fetchpriority'] = 'high';
	} else {
		$attr['loading'] = 'lazy';
	}

	if ( '' !== $args['sizes'] ) {
		$attr['sizes'] = $args['sizes'];
	}

	// TranslatePress does not reach attributes, so the alt text is translated here.
	$attr['alt'] = isset( $args['alt'] )
		? $args['alt']
		: dream_translate( trim( wp_strip_all_tags( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) ) ) );

	echo wp_get_attachment_image( $attachment_id, $args['size'], false, $attr );

	return true;
}

/**
 * The two banner images of a content section, in the current language.
 *
 * Each language has its own pair: the Arabic photos are already mirrored, so
 * the text side is empty in both directions. The fields come from
 * dream_content_banner_fields().
 *
 * @param string $section Config section key.
 * @return array{desktop:int,mobile:int} Attachment IDs, 0 when unset.
 */
function dream_content_banner_images( $section ) {
	$language = dream_is_arabic() ? 'ar' : 'en';

	return array(
		'desktop' => (int) dream_content( $section, 'desktop_' . $language ),
		'mobile'  => (int) dream_content( $section, 'mobile_' . $language ),
	);
}

/**
 * Print a page's top banner, with the page's h1.
 *
 * Without a heading the banner would hide itself, and the page still needs its
 * h1, so the plain page hero takes its place.
 *
 * @param string $section Config section with 'heading', 'text', the banner images
 *                        and, optionally, 'heading_accent'.
 * @param string $name    Banner name, see template-parts/banner.php.
 * @param string $variant 'light' or 'dark'.
 * @return void
 */
function dream_page_banner( $section, $name, $variant ) {
	$title  = dream_content( $section, 'heading' );
	$accent = dream_content( $section, 'heading_accent' );

	if ( '' === $title . $accent ) {
		$page = get_queried_object();

		get_template_part(
			'template-parts/page-hero',
			null,
			array( 'title' => $page instanceof WP_Post ? get_the_title( $page ) : woocommerce_page_title( false ) )
		);
		return;
	}

	get_template_part(
		'template-parts/banner',
		null,
		array(
			'title'    => $title,
			'accent'   => $accent,
			'tag'      => 'h1',
			'lead'     => dream_content( $section, 'text' ),
			'images'   => dream_content_banner_images( $section ),
			'variant'  => $variant,
			'name'     => $name,
			'priority' => true,
		)
	);
}

/**
 * Print a banner's <picture>: the mobile image, and the desktop one from 48rem.
 *
 * The browser picks one source per viewport and downloads only that one. When
 * just one image is set, it serves both.
 *
 * @param array $images   Attachment IDs, as from dream_content_banner_images().
 * @param bool  $priority Whether this is the Largest Contentful Paint image.
 * @return void
 */
function dream_banner_picture( $images, $priority = false ) {
	$mobile  = $images['mobile'] ? $images['mobile'] : $images['desktop'];
	$desktop = $images['desktop'] ? $images['desktop'] : $images['mobile'];
	$source  = $desktop ? wp_get_attachment_image_src( $desktop, 'full' ) : false;

	if ( ! $source ) {
		return;
	}

	$srcset = wp_get_attachment_image_srcset( $desktop, 'full' );

	echo '<picture>';

	printf(
		'<source media="(min-width: 48rem)" srcset="%1$s" sizes="100vw" width="%2$d" height="%3$d">',
		esc_attr( $srcset ? $srcset : $source[0] ),
		(int) $source[1],
		(int) $source[2]
	);

	echo wp_get_attachment_image(
		$mobile,
		'full',
		false,
		array(
			'class'         => 'dream-banner__img',
			'sizes'         => '100vw',
			'decoding'      => 'async',
			'loading'       => $priority ? 'eager' : 'lazy',
			'fetchpriority' => $priority ? 'high' : 'auto',
		)
	);

	echo '</picture>';
}
