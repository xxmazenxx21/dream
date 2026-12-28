<?php
/**
 * Dream theme bootstrap.
 *
 * Every function, hook and global uses the "dream_" prefix, every constant
 * "DREAM_". The text domain is "dream".
 *
 * This file only defines constants and requires inc/ files - no logic here.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

define( 'DREAM_VERSION', wp_get_theme()->get( 'Version' ) );
define( 'DREAM_DIR', get_template_directory() );
define( 'DREAM_URI', get_template_directory_uri() );
define( 'DREAM_TEXTDOMAIN', 'dream' );

require_once DREAM_DIR . '/inc/setup.php';
require_once DREAM_DIR . '/inc/i18n.php';
require_once DREAM_DIR . '/inc/assets.php';
require_once DREAM_DIR . '/inc/customizer.php';
require_once DREAM_DIR . '/inc/customizer-content.php';
require_once DREAM_DIR . '/inc/template-tags.php';
require_once DREAM_DIR . '/inc/seo.php';
require_once DREAM_DIR . '/inc/contact.php';

if ( class_exists( 'WooCommerce' ) ) {
	require_once DREAM_DIR . '/inc/woocommerce.php';
	require_once DREAM_DIR . '/inc/quotes.php';
	require_once DREAM_DIR . '/inc/checkout.php';
	require_once DREAM_DIR . '/inc/emails.php';
}
