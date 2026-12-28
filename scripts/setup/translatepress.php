<?php
/**
 * TranslatePress: the two languages and their database tables.
 *
 * TranslatePress normally creates its tables when the languages are saved
 * through its settings screen. Writing the option directly skips that routine,
 * and every request to /ar/ would then log "table wp_trp_gettext_ar doesn't
 * exist" - so the tables are created here through the plugin's own API.
 *
 * Idempotent. Run with: make translatepress
 *
 * @package dream
 */

// Settings this project does not care about keep whatever value they have.
$dream_trp = array_merge(
	(array) get_option( 'trp_settings', array() ),
	array(
		'default-language'                     => 'en_US',
		'translation-languages'                => array( 'en_US', 'ar' ),
		'publish-languages'                    => array( 'en_US', 'ar' ),
		'url-slugs'                            => array(
			'en_US' => 'en',
			'ar'    => 'ar',
		),
		// English stays at "/", with no /en/ prefix.
		'add-subdirectory-to-default-language' => 'no',
		'force-language-to-custom-links'       => 'yes',
		'native_or_english_name'               => 'native_name',
		'trp-ls-floater'                       => 'no',
	)
);
update_option( 'trp_settings', $dream_trp );

/*
 * The plugin read its settings when it loaded, before the lines above ran.
 * Its query component builds table names from the languages passed in, so the
 * calls below do not depend on that stale copy.
 */
$trp     = TRP_Translate_Press::get_trp_instance();
$query   = $trp->get_component( 'query' );
$gettext = $query->get_query_component( 'gettext_table_creation' );

$query->check_table( 'en_US', 'ar' );
foreach ( array( 'en_US', 'ar' ) as $language_code ) {
	$gettext->check_gettext_table( $language_code );
}

$query->check_original_table();
$query->check_original_meta_table();
$gettext->check_gettext_original_table();
$gettext->check_gettext_original_meta_table();
$query->check_machine_translation_lock_table();

/*
 * TranslatePress ships a floating language switcher with its own option - the
 * older "trp-ls-floater" setting does not control it. The theme prints its own
 * switcher in the header, so this one is turned off.
 */
$switcher = get_option( 'trp_language_switcher_settings', array() );
if ( ! is_array( $switcher ) ) {
	$switcher = array();
}
$switcher['floater']['enabled'] = false;
update_option( 'trp_language_switcher_settings', $switcher );

global $wpdb;
$tables = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'trp_' ) . '%' ) );
WP_CLI::success( count( $tables ) . ' TranslatePress tables present.' );
