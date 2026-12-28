<?php
/**
 * Theme setup: supports, menus, image sizes, text domain.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports, menus and image sizes.
 *
 * @return void
 */
function dream_setup() {
	// Loads languages/{locale}.mo, i.e. ar.mo - a theme's file carries no domain prefix.
	load_theme_textdomain( DREAM_TEXTDOMAIN, DREAM_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );

	// Until a logo is uploaded, dream_logo() prints the site name as text.
	add_theme_support(
		'custom-logo',
		array(
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	// Between WordPress's 300 and 768: a logo or a small card at 2x or 3x.
	add_image_size( 'dream-small', 400 );

	register_nav_menus(
		array(
			'primary'      => __( 'Primary Menu', 'dream' ),
			'footer-quick' => __( 'Footer - Quick Links', 'dream' ),
		)
	);
}
add_action( 'after_setup_theme', 'dream_setup' );

/*
 * No widget areas, on purpose.
 *
 * The design has no sidebar on any page, and a registered-but-empty area is
 * not harmless: when a theme registers its first sidebar, WordPress moves the
 * widgets left over from installation - Search, Recent Posts, Recent Comments
 * - into it, and they then render on every shop and category page.
 *
 * Registering none is the fix: retrieve_widgets() has nowhere to put those
 * orphans, so they stay inactive however often the theme is switched.
 * `make bootstrap` clears the rows a fresh install wrote, and sidebar.php stays
 * as a no-op stub because WordPress still calls it.
 */

/**
 * Mark the current menu item for assistive technology.
 *
 * WordPress adds current-menu-item classes but not aria-current, which is what
 * screen readers actually announce.
 *
 * @param array   $atts Anchor attributes.
 * @param WP_Post $item Menu item.
 * @return array
 */
function dream_nav_aria_current( $atts, $item ) {
	if ( ! empty( $item->current ) || ! empty( $item->current_item_ancestor ) ) {
		$atts['aria-current'] = 'page';
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'dream_nav_aria_current', 10, 2 );

/**
 * Reveal the empty section placeholders to editors only.
 *
 * The site is a structural shell at this stage; signed-in editors should see
 * where content will go, visitors should see nothing.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function dream_placeholder_body_class( $classes ) {
	if ( current_user_can( 'edit_posts' ) ) {
		$classes[] = 'dream-show-placeholders';
	}

	return $classes;
}
add_filter( 'body_class', 'dream_placeholder_body_class' );
