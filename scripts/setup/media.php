<?php
/**
 * Import the site's own images into the Media Library, and set the logos and
 * the site icon.
 *
 * Idempotent: an image is recognised by its attachment slug: its file name, or
 * the one given below. One that exists is never replaced, so to import a new version delete
 * the old attachment first. The logos and the icon are set only while unset.
 *
 * The preview/ folders hold mock-ups with text on them and are never imported.
 * Run with: make media
 *
 * @package dream
 */

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';

$dream_products = ( require __DIR__ . '/products-data.php' )['products'];

// Attachment slug => file. The globs are not recursive, which is what leaves
// preview/ out.
$dream_files = array();
foreach ( array( '/assets/brand/*.png', '/assets/home/*.webp', '/assets/home/icons/*.png', '/assets/products/*.webp' ) as $dream_pattern ) {
	foreach ( (array) glob( $dream_pattern ) as $dream_path ) {
		$dream_files[ pathinfo( $dream_path, PATHINFO_FILENAME ) ] = $dream_path;
	}
}

// These need a slug of their own: the plain name belongs to the product.
$dream_files['cutout-crystal'] = '/assets/products/transparent/crystal.webp';
foreach ( array_keys( $dream_products ) as $dream_name ) {
	$dream_files[ 'product-' . $dream_name ] = "/assets/products/photos/{$dream_name}.webp";
}

// Alt text by slug. The Arabic banners only appear on Arabic pages, so theirs is
// Arabic; the Arabic for the images both languages share is in translations.php.
$dream_alts = array(
	'home-hero-desktop-en'       => 'Dream toothbrush packs for adults and kids',
	'home-hero-mobile-en'        => 'Dream toothbrush packs for adults and kids',
	'home-hero-desktop-ar'       => 'عبوات فرش أسنان Dream للكبار والأطفال',
	'home-hero-mobile-ar'        => 'عبوات فرش أسنان Dream للكبار والأطفال',
	'home-export-desktop-en'     => 'Boxes of Dream toothbrushes',
	'home-export-mobile-en'      => 'Boxes of Dream toothbrushes',
	'home-export-desktop-ar'     => 'علب فرش أسنان Dream',
	'home-export-mobile-ar'      => 'علب فرش أسنان Dream',
	'products-banner-desktop-en' => 'Dream toothbrush packs for adults and kids',
	'products-banner-mobile-en'  => 'Dream toothbrush packs for adults and kids',
	'products-banner-desktop-ar' => 'عبوات فرش أسنان Dream للكبار والأطفال',
	'products-banner-mobile-ar'  => 'عبوات فرش أسنان Dream للكبار والأطفال',
	'category-adults'            => 'Dream toothbrushes for adults',
	'category-kids'              => 'Dream toothbrushes for kids',
	'cutout-crystal'             => 'Box of 12 Dream Crystal toothbrushes',
);
foreach ( $dream_products as $dream_name => $dream_product ) {
	$dream_alts[ 'product-' . $dream_name ] = $dream_product['name'] . ' Toothbrush';
}

/**
 * Attachment ID for a slug, read fresh each time.
 *
 * @param string $slug Attachment slug.
 * @return int 0 when there is none.
 */
function dream_setup_find_attachment( $slug ) {
	$found = get_posts(
		array(
			'name'        => $slug,
			'post_type'   => 'attachment',
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Copy one file into the Media Library.
 *
 * @param string $path Source file.
 * @param string $slug Attachment slug.
 * @param string $alt  Alt text, or ''. Also the attachment's title, which
 *                     WooCommerce prints on product photos.
 * @return int Attachment ID.
 */
function dream_setup_import( $path, $slug, $alt ) {
	// The import moves its file, so give it a copy.
	$copy = wp_tempnam( basename( $path ) );
	if ( ! copy( $path, $copy ) ) {
		WP_CLI::error( "cannot copy {$path}" );
	}

	$id = media_handle_sideload(
		array(
			'name'     => basename( $path ),
			'tmp_name' => $copy,
		),
		0,
		null,
		array(
			'post_title' => '' !== $alt ? $alt : ucwords( str_replace( '-', ' ', $slug ) ),
			'post_name'  => $slug,
		)
	);

	if ( is_wp_error( $id ) ) {
		wp_delete_file( $copy );
		WP_CLI::error( "{$slug}: " . $id->get_error_message() );
	}

	// Everything finds its image by slug, so a renamed one would be imported
	// again on every run.
	$given = get_post_field( 'post_name', $id );
	if ( $given !== $slug ) {
		wp_delete_attachment( $id, true );
		WP_CLI::error( "{$slug}: WordPress changed the slug to {$given}, because something else uses it" );
	}

	if ( '' !== $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}

	return (int) $id;
}

$dream_created = 0;
foreach ( $dream_files as $dream_slug => $dream_path ) {
	if ( ! is_readable( $dream_path ) ) {
		WP_CLI::error( "missing file: {$dream_path}" );
	}
	if ( dream_setup_find_attachment( $dream_slug ) ) {
		continue;
	}

	// The site icon needs its own set of sizes, as the Customizer makes them.
	$dream_icon_sizes = array( new WP_Site_Icon(), 'additional_sizes' );
	if ( 'favicon' === $dream_slug ) {
		add_filter( 'intermediate_image_sizes_advanced', $dream_icon_sizes );
	}

	$dream_id = dream_setup_import( $dream_path, $dream_slug, isset( $dream_alts[ $dream_slug ] ) ? $dream_alts[ $dream_slug ] : '' );
	remove_filter( 'intermediate_image_sizes_advanced', $dream_icon_sizes );

	WP_CLI::log( sprintf( '  %-8s %-32s #%d', 'imported', $dream_slug, $dream_id ) );
	++$dream_created;
}
WP_CLI::log( sprintf( '  %d imported, %d already there', $dream_created, count( $dream_files ) - $dream_created ) );

// --- logos and site icon ---------------------------------------------------------

$dream_logos = array(
	'custom_logo'       => 'dream-logo',
	'dream_footer_logo' => 'dream-logo-for-dark-background',
);
foreach ( $dream_logos as $dream_setting => $dream_slug ) {
	if ( ! get_theme_mod( $dream_setting ) ) {
		set_theme_mod( $dream_setting, dream_setup_find_attachment( $dream_slug ) );
		WP_CLI::log( "  set {$dream_setting} to {$dream_slug}" );
	}
}

if ( ! get_option( 'site_icon' ) ) {
	update_option( 'site_icon', dream_setup_find_attachment( 'favicon' ) );
	WP_CLI::log( '  set the site icon' );
}

WP_CLI::success( 'Media is in place.' );
