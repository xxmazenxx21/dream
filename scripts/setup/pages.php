<?php
/**
 * Create the page tree, assign templates and build the menus.
 *
 * Idempotent and non-destructive: a page or menu that already exists is left
 * exactly as it is, so re-running never overwrites a title, any page content
 * or a menu the client has edited. Run with: make pages
 *
 * @package dream
 */

/**
 * Create a page unless one with that slug exists.
 *
 * @param string $slug     Page slug.
 * @param string $title    Page title, used on creation only.
 * @param int    $order    Menu order, used on creation only.
 * @param string $template Page template file, or ''.
 * @return int Page ID.
 */
function dream_setup_page( $slug, $title, $order, $template = '' ) {
	$existing = get_page_by_path( $slug );

	if ( $existing ) {
		WP_CLI::log( sprintf( '  %-8s %-10s #%d', 'exists', $slug, $existing->ID ) );
		return (int) $existing->ID;
	}

	$id = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_name'   => $slug,
			'menu_order'  => $order,
		),
		true
	);

	if ( is_wp_error( $id ) ) {
		WP_CLI::error( "page {$slug}: " . $id->get_error_message() );
	}

	// Set explicitly, so renaming the slug later cannot detach the template.
	if ( '' !== $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}

	WP_CLI::log( sprintf( '  %-8s %-10s #%d', 'created', $slug, $id ) );

	return (int) $id;
}

/**
 * Build a menu and assign it to a location, unless the menu already has items.
 *
 * @param string $name     Menu name.
 * @param string $location Theme location slug.
 * @param int[]  $page_ids Page IDs in order.
 * @return void
 */
function dream_setup_menu( $name, $location, array $page_ids ) {
	$menu    = wp_get_nav_menu_object( $name );
	$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );

	if ( is_wp_error( $menu_id ) ) {
		WP_CLI::error( "menu {$name}: " . $menu_id->get_error_message() );
	}

	$items = wp_get_nav_menu_items( $menu_id );

	if ( empty( $items ) ) {
		foreach ( $page_ids as $index => $page_id ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-object-id' => $page_id,
					'menu-item-object'    => 'page',
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => $index + 1,
				)
			);
		}
		WP_CLI::log( sprintf( '  created  menu "%s" (%d items)', $name, count( $page_ids ) ) );
	} else {
		WP_CLI::log( sprintf( '  exists   menu "%s" (%d items)', $name, count( $items ) ) );
	}

	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
	if ( empty( $locations[ $location ] ) ) {
		$locations[ $location ] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}
}

// --- pages -------------------------------------------------------------------

$dream_home     = dream_setup_page( 'home', 'Home', 0 );
$dream_about    = dream_setup_page( 'about', 'About Us', 20, 'page-about.php' );
$dream_contact  = dream_setup_page( 'contact', 'Contact Us', 30, 'page-contact.php' );
$dream_policies = dream_setup_page( 'policies', 'Policies', 40, 'page-policies.php' );

// "Our Products" is WooCommerce's own shop page renamed, never a second page.
$dream_shop = get_post( wc_get_page_id( 'shop' ) );

if ( ! $dream_shop ) {
	WP_CLI::error( 'WooCommerce has no shop page - run make store-setup first' );
}

if ( 'shop' === $dream_shop->post_name ) {
	wp_update_post(
		array(
			'ID'         => $dream_shop->ID,
			'post_title' => 'Our Products',
			'post_name'  => 'products',
			'menu_order' => 10,
		)
	);
	WP_CLI::log( sprintf( '  %-8s %-10s #%d (shop page)', 'renamed', 'products', $dream_shop->ID ) );
} else {
	WP_CLI::log( sprintf( '  %-8s %-10s #%d (shop page)', 'exists', $dream_shop->post_name, $dream_shop->ID ) );
}

// --- options that point at pages -----------------------------------------------

if ( 'page' !== get_option( 'show_on_front' ) ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $dream_home );
}

// The Policies page is both the terms page, which the checkout's checkbox links
// to, and WordPress's privacy page.
foreach ( array( 'woocommerce_terms_page_id', 'wp_page_for_privacy_policy' ) as $dream_option_name ) {
	if ( ! get_option( $dream_option_name ) ) {
		update_option( $dream_option_name, $dream_policies );
	}
}

// --- menus -----------------------------------------------------------------------

$dream_menu_pages = array( $dream_home, $dream_shop->ID, $dream_about, $dream_contact );

dream_setup_menu( 'Primary', 'primary', $dream_menu_pages );
dream_setup_menu( 'Footer - Quick Links', 'footer-quick', array_merge( $dream_menu_pages, array( $dream_policies ) ) );

WP_CLI::success( 'Pages and menus are in place.' );
