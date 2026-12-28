<?php
/**
 * Language, direction, font loading and TranslatePress helpers.
 *
 * The site is bilingual: English (default, served at /) and Arabic (served at
 * /ar/). TranslatePress swaps the locale at runtime, so always ask these
 * helpers for the current language rather than caching it.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current locale, TranslatePress-aware.
 *
 * TranslatePress filters `locale`, so get_locale() is already correct on the
 * front end; the global is read first because TP sets it earlier in the request
 * than the filter applies in some admin/AJAX contexts.
 *
 * @return string Locale code, e.g. "en_US" or "ar".
 */
function dream_current_locale() {
	if ( ! empty( $GLOBALS['TRP_LANGUAGE'] ) ) {
		return (string) $GLOBALS['TRP_LANGUAGE'];
	}

	return get_locale();
}

/**
 * Two-letter language code for the current request.
 *
 * @return string "en" or "ar".
 */
function dream_current_language() {
	return strtolower( substr( dream_current_locale(), 0, 2 ) );
}

/**
 * Whether the current request renders in Arabic.
 *
 * @return bool
 */
function dream_is_arabic() {
	return 'ar' === dream_current_language();
}

/**
 * Whether what is being written now is read in Arabic by a visitor.
 *
 * Never wp-admin itself, but an Arabic customer's email is often sent from there,
 * when somebody changes the state of an order.
 *
 * @return bool
 */
function dream_is_arabic_output() {
	if ( ! is_admin() ) {
		return dream_is_arabic();
	}

	return class_exists( 'TRP_Woocommerce_Emails' ) && TRP_Woocommerce_Emails::is_translating_email() && is_rtl();
}

/**
 * Whether the current request renders right-to-left.
 *
 * Prefer this over hardcoding direction, and prefer CSS logical properties
 * over either - markup should rarely need to branch on direction at all.
 *
 * @return bool
 */
function dream_is_rtl() {
	return is_rtl() || dream_is_arabic();
}

/**
 * Add language and direction classes to <body>.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function dream_body_classes( $classes ) {
	$classes[] = 'lang-' . dream_current_language();
	$classes[] = dream_is_rtl() ? 'is-rtl' : 'is-ltr';

	return $classes;
}
add_filter( 'body_class', 'dream_body_classes' );

/**
 * The languages available on the site, with their URL for the current page.
 *
 * Wraps TranslatePress's own helper so templates do not depend on the plugin
 * directly and degrade to an empty list when it is not active.
 *
 * @return array<int,array{code:string,name:string,slug:string,url:string,current:bool}>
 */
function dream_languages() {
	if ( ! function_exists( 'trp_custom_language_switcher' ) ) {
		return array();
	}

	$current = dream_current_locale();
	$out     = array();

	foreach ( (array) trp_custom_language_switcher() as $code => $language ) {
		$out[] = array(
			'code'    => (string) $code,
			'name'    => isset( $language['language_name'] ) ? (string) $language['language_name'] : (string) $code,
			'slug'    => isset( $language['short_language_name'] ) ? (string) $language['short_language_name'] : (string) $code,
			'url'     => isset( $language['current_page_url'] ) ? (string) $language['current_page_url'] : '',
			'current' => $code === $current,
		);
	}

	return $out;
}

/**
 * Tags allowed when printing the language switcher.
 *
 * Needed because wp_kses_post() strips data-* attributes, which would remove
 * the data-no-translation marker the switcher depends on - see
 * dream_language_switcher() for why that matters.
 *
 * @return array<string,array<string,bool>>
 */
function dream_kses_switcher() {
	return array(
		'nav' => array(
			'class'               => true,
			'aria-label'          => true,
			'data-no-translation' => true,
		),
		'a'   => array(
			'class'        => true,
			'href'         => true,
			'lang'         => true,
			'hreflang'     => true,
			'aria-current' => true,
		),
	);
}

/**
 * Render the language switcher.
 *
 * Built from TranslatePress's data rather than its [language-switcher]
 * shortcode, so the markup is ours: a simple, styleable, keyboard-accessible
 * pair of links with aria-current on the active one. Returns an empty string
 * when TranslatePress is inactive, so templates stay safe.
 *
 * The wrapper carries data-no-translation, which is not optional: TranslatePress
 * rewrites every href on the page to the current language, and without the
 * marker it rewrites the switcher's own links too - so on an Arabic page the
 * "English" link pointed back at the Arabic URL and switching back was
 * impossible. The attribute is inherited by descendants, so it covers both
 * links and keeps the language names from being translated as well.
 *
 * @param array $args Optional. 'wrapper_class' => string, 'label' => string.
 * @return string Switcher HTML.
 */
function dream_language_switcher( $args = array() ) {
	$languages = dream_languages();

	if ( count( $languages ) < 2 ) {
		return '';
	}

	$args = wp_parse_args(
		$args,
		array(
			'wrapper_class' => 'dream-langs',
			'label'         => __( 'Change language', 'dream' ),
		)
	);

	$items = '';
	foreach ( $languages as $language ) {
		if ( '' === $language['url'] ) {
			continue;
		}

		$items .= sprintf(
			'<a class="dream-langs__item%1$s" href="%2$s" lang="%3$s" hreflang="%3$s"%4$s>%5$s</a>',
			$language['current'] ? ' is-active' : '',
			esc_url( $language['url'] ),
			esc_attr( str_replace( '_', '-', $language['code'] ) ),
			$language['current'] ? ' aria-current="true"' : '',
			esc_html( $language['name'] )
		);
	}

	if ( '' === $items ) {
		return '';
	}

	return sprintf(
		'<nav class="%1$s" aria-label="%2$s" data-no-translation>%3$s</nav>',
		esc_attr( $args['wrapper_class'] ),
		esc_attr( $args['label'] ),
		$items
	);
}

/**
 * Translate a string that TranslatePress cannot reach on its own.
 *
 * TranslatePress works on the rendered HTML, so it never sees text inside a
 * <script> tag - JSON-LD schema would stay English on /ar/. This runs such
 * strings through TranslatePress's own API so the structured data matches the
 * page it describes.
 *
 * @param string $text Source text in the default language.
 * @return string Translated text, or the original when unavailable.
 */
function dream_translate( $text ) {
	if ( '' === $text || ! function_exists( 'trp_translate' ) || ! dream_is_arabic() ) {
		return $text;
	}

	$translated = trp_translate( $text, null, false );

	return is_string( $translated ) && '' !== $translated ? $translated : $text;
}

/**
 * Translate a stored name or alt text, and return it as plain text.
 *
 * WordPress may store "&" as "&amp;", and escaping that again would show it.
 *
 * @param string $text Source text in the default language.
 * @return string Unescaped.
 */
function dream_translate_plain( $text ) {
	return wp_specialchars_decode( dream_translate( $text ), ENT_QUOTES );
}

/**
 * Turn Arabic digits into the ones phone links and validation need.
 *
 * @param string $text Text, such as a phone number.
 * @return string
 */
function dream_latin_digits( $text ) {
	return strtr( $text, array_combine( array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ), range( 0, 9 ) ) );
}

/**
 * Stylesheet handle and preload file for the current language's webfont.
 *
 * Both faces are self-hosted (no Google CDN) and built as separate Vite
 * entries, so an English visitor never downloads Tajawal and an Arabic visitor
 * never downloads Montserrat.
 *
 * @return array{entry:string,handle:string,preload:string}
 */
function dream_font_for_language() {
	if ( dream_is_arabic() ) {
		return array(
			'entry'   => 'src/css/fonts-ar.css',
			'handle'  => 'dream-font-ar',
			// Unhashed by vite.config.js so this path is known ahead of the build.
			'preload' => 'tajawal-arabic-400-normal.woff2',
		);
	}

	return array(
		'entry'   => 'src/css/fonts-en.css',
		'handle'  => 'dream-font-en',
		'preload' => 'montserrat-latin-400-normal.woff2',
	);
}

/**
 * Enqueue the webfont for the current language.
 *
 * Runs before dream_enqueue_assets() so the font sheet is ahead of the main
 * stylesheet in the document.
 *
 * @return void
 */
function dream_enqueue_fonts() {
	$font = dream_font_for_language();
	$url  = dream_asset_url( $font['entry'] );

	if ( '' === $url ) {
		return;
	}

	wp_enqueue_style( $font['handle'], $url, array(), dream_asset_version( $font['entry'] ) );
}
add_action( 'wp_enqueue_scripts', 'dream_enqueue_fonts', 5 );

/**
 * Preload the body weight of the current language's font.
 *
 * Only the 400 weight is preloaded; the rest are fetched on demand. Skipped
 * while the Vite dev server is serving assets, where the path does not exist.
 *
 * @return void
 */
function dream_preload_font() {
	if ( dream_dev_server() ) {
		return;
	}

	$font = dream_font_for_language();
	$path = DREAM_DIR . '/dist/fonts/' . $font['preload'];

	if ( ! file_exists( $path ) ) {
		return;
	}

	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( DREAM_URI . '/dist/fonts/' . $font['preload'] )
	);
}
add_action( 'wp_head', 'dream_preload_font', 1 );
