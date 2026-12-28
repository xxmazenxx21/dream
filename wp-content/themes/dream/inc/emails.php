<?php
/**
 * Order emails. Their colours, logo and footer are store options, set by
 * scripts/setup/store.php and site-details.php.
 *
 * TranslatePress sends a customer's emails in the language of the order.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Send the shop its own emails in the site's language, as the contact form does.
 *
 * TranslatePress would use the language of each customer.
 *
 * @param string $language          Language code.
 * @param bool   $is_customer_email Whether the email goes to the customer.
 * @return string
 */
function dream_shop_email_language( $language, $is_customer_email ) {
	return $is_customer_email ? $language : 'en_US';
}
add_filter( 'trp_woo_email_language', 'dream_shop_email_language', 10, 2 );

/**
 * Start the logo and the title on the right in Arabic, like the text below them.
 *
 * @param string|false $alignment Alignment from the email settings.
 * @return string|false
 */
function dream_email_header_alignment( $alignment ) {
	return is_rtl() && 'left' === $alignment ? 'right' : $alignment;
}
add_filter( 'option_woocommerce_email_header_alignment', 'dream_email_header_alignment' );
add_filter( 'default_option_woocommerce_email_header_alignment', 'dream_email_header_alignment' );

/**
 * "Contact us at ..." names the address of the contact page, not the sender's:
 * that may be a mailbox nobody reads.
 *
 * @param string $text Email text, after its placeholders are filled in.
 * @return string
 */
function dream_email_contact_address( $text ) {
	$sender  = (string) get_option( 'woocommerce_email_from_address' );
	$contact = dream_option( 'email' );

	return $sender && $contact ? str_replace( $sender, $contact, $text ) : $text;
}
add_filter( 'woocommerce_email_format_string', 'dream_email_contact_address' );
