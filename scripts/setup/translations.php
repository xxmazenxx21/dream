<?php
/**
 * Seed the Arabic translations TranslatePress serves on the front end.
 *
 * Two separate stores are involved and both need filling:
 *
 *  1. Gettext strings (theme strings with the "dream" text domain).
 *     TranslatePress intercepts every gettext call, caches the English source
 *     in wp_trp_gettext_ar and renders whatever that row holds - which means a
 *     .mo file alone is not enough once a string has been captured. The
 *     translations are read out of languages/ar.po so the .po stays the
 *     single place a translator edits.
 *
 *  2. Dynamic strings (page titles and menu labels) go in the regular
 *     dictionary table, through TranslatePress's own TRP_Query API.
 *
 * Idempotent - safe to re-run after editing the .po. Run with:
 *
 *     make translations
 *
 * @package dream
 */

$language = 'ar';
$domain   = 'dream';
$po_file  = get_template_directory() . '/languages/ar.po';

// --- 1. gettext strings, sourced from the .po ------------------------------

/**
 * Minimal .po reader: returns one row per translated singular entry.
 *
 * The context (msgctxt) is part of a string's identity: "Dream" is both the
 * site name and, with a context, the last word of the home heading, and the two
 * have different translations.
 *
 * Plural entries are skipped - WordPress resolves those from the .mo, and
 * TranslatePress stores each plural form as its own row keyed by plural_form.
 *
 * @param string $path Path to the .po file.
 * @return array<int,array{context:string,original:string,translation:string}>
 */
function dream_read_po( $path ) {
	if ( ! is_readable( $path ) ) {
		WP_CLI::error( "cannot read {$path}" );
	}

	$entries = array();
	$context = '';
	$msgid   = null;
	$msgstr  = null;
	$mode    = null;
	$plural  = false;

	$flush = static function () use ( &$entries, &$context, &$msgid, &$msgstr, &$plural ) {
		if ( null !== $msgid && '' !== $msgid && ! $plural && null !== $msgstr && '' !== $msgstr ) {
			$entries[] = array(
				'context'     => $context,
				'original'    => $msgid,
				'translation' => $msgstr,
			);
		}
		$context = '';
		$msgid   = null;
		$msgstr  = null;
		$plural  = false;
	};

	$unquote = static function ( $line ) {
		$line = trim( $line );
		$line = preg_replace( '/^[a-z_\[\]0-9]+\s+/', '', $line );
		$line = trim( $line );
		if ( '"' === substr( $line, 0, 1 ) ) {
			$line = substr( $line, 1, -1 );
		}
		return stripcslashes( $line );
	};

	foreach ( file( $path ) as $line ) {
		$trimmed = trim( $line );

		if ( '' === $trimmed ) {
			$flush();
			$mode = null;
			continue;
		}
		if ( '#' === substr( $trimmed, 0, 1 ) ) {
			continue;
		}

		if ( 0 === strpos( $trimmed, 'msgctxt' ) ) {
			$flush();
			$context = $unquote( $trimmed );
			$mode    = 'context';
		} elseif ( 0 === strpos( $trimmed, 'msgid_plural' ) ) {
			$plural = true;
			$mode   = null;
		} elseif ( 0 === strpos( $trimmed, 'msgid' ) ) {
			// Not after a msgctxt line: that belongs to this entry.
			if ( null !== $msgid ) {
				$flush();
			}
			$msgid = $unquote( $trimmed );
			$mode  = 'id';
		} elseif ( 0 === strpos( $trimmed, 'msgstr[' ) ) {
			$plural = true;
			$mode   = null;
		} elseif ( 0 === strpos( $trimmed, 'msgstr' ) ) {
			$msgstr = $unquote( $trimmed );
			$mode   = 'str';
		} elseif ( '"' === substr( $trimmed, 0, 1 ) ) {
			// Continuation line.
			if ( 'context' === $mode ) {
				$context .= $unquote( $trimmed );
			} elseif ( 'id' === $mode ) {
				$msgid .= $unquote( $trimmed );
			} elseif ( 'str' === $mode ) {
				$msgstr .= $unquote( $trimmed );
			}
		}
	}
	$flush();

	return $entries;
}

global $wpdb;

$strings = dream_read_po( $po_file );
WP_CLI::log( sprintf( 'gettext: %d translations read from %s', count( $strings ), basename( $po_file ) ) );

$table     = $wpdb->prefix . 'trp_gettext_' . strtolower( $language );
$originals = $wpdb->prefix . 'trp_gettext_original_strings';
$updated   = 0;
$missing   = 0;

// TranslatePress keeps the context in its table of originals, and writes
// "trp_context" for a string that has none. BINARY, because the column ignores
// case and "Quick links" is not "Quick Links".
foreach ( $strings as $entry ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- TranslatePress owns this table; there is no API for bulk-filling captured gettext rows.
	$rows = $wpdb->query(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are built from $wpdb->prefix.
			"UPDATE `{$table}` AS t LEFT JOIN `{$originals}` AS o ON o.id = t.original_id SET t.translated = %s, t.status = %d WHERE t.original = BINARY %s AND t.domain = %s AND COALESCE( NULLIF( o.context, '' ), 'trp_context' ) = %s",
			$entry['translation'],
			2, // TRP_Query::HUMAN_REVIEWED.
			$entry['original'],
			$domain,
			'' !== $entry['context'] ? $entry['context'] : 'trp_context'
		)
	);

	if ( $rows ) {
		$updated += (int) $rows;
	} else {
		// Either the row already held this translation (MySQL reports zero
		// affected rows when nothing changes) or TranslatePress has not
		// rendered that string yet. Neither is a problem.
		$missing++;
	}
}

WP_CLI::log( "gettext: {$updated} cached row(s) repaired, {$missing} already correct or not yet rendered" );

// --- 2. page titles, menu labels, policies, the catalogue and alt texts -----

$dynamic = array(
	'Home'         => 'الرئيسية',
	'Our Products' => 'منتجاتنا',
	'About Us'     => 'من نحن',
	'Contact Us'   => 'تواصل معنا',
	'Policies'     => 'السياسات',
	'Cart'         => 'سلة التسوق',
	'Checkout'     => 'إتمام الطلب',
	'My account'   => 'حسابي',
	'Adults'       => 'للكبار',
	'Kids'         => 'للأطفال',

	// Alt text set by media.php. Never add "Dream" alone here: it is the site
	// name and the logo's alt text, which stay in English.
	'Box of 12 Dream Crystal toothbrushes' => 'علبة 12 فرشاة أسنان Dream Crystal',
	'Dream toothbrushes for adults and kids' => 'فرش أسنان Dream للكبار والأطفال',

	// Payment and delivery, from store.php.
	'Cash on delivery'                 => 'الدفع عند الاستلام',
	'Pay when you receive your order.' => 'ادفع عند استلام طلبك.',
	'Delivery'                         => 'التوصيل',
);

$details                                    = require __DIR__ . '/site-details-data.php';
$dynamic[ $details['contact']['address'] ] = $details['address_ar'];
$dynamic[ $details['tagline'][0] ]         = $details['tagline'][1];

$policies                             = require __DIR__ . '/policies-data.php';
$dynamic[ $policies['intro'][0] ]     = $policies['intro'][1];
foreach ( $policies['sections'] as $section ) {
	$texts    = array_merge( array( $section['title'] ), isset( $section['items'] ) ? $section['items'] : array( $section['link'] ) );
	$dynamic += array_column( $texts, 1, 0 );
}

// Products, attributes and category descriptions. The product name itself stays
// in Latin letters.
$catalogue = require __DIR__ . '/products-data.php';
$pairs     = array_values( $catalogue['categories'] );

foreach ( $catalogue['attributes'] as $attribute ) {
	$pairs[] = $attribute['label'];
	$pairs   = array_merge( $pairs, array_values( $attribute['terms'] ) );
}
foreach ( $catalogue['products'] as $product ) {
	$pairs[] = array( $product['name'] . ' Toothbrush', 'فرشاة أسنان ' . $product['name'] );
	$pairs[] = $product['short'];
	$pairs   = array_merge( $pairs, isset( $product['points'] ) ? $product['points'] : array() );
}
$dynamic += array_column( $pairs, 1, 0 );

require_once __DIR__ . '/lib-trp.php';

$written = dream_seed_dictionary( $dynamic, $language );
WP_CLI::log( "dictionary: {$written} titles, products and alt texts translated" );

// Let the Arabic search find the products. Only texts still in use are linked.
foreach ( $catalogue['products'] as $slug => $product ) {
	$found = get_page_by_path( $slug, OBJECT, 'product' );

	if ( ! $found ) {
		continue;
	}

	$texts = array( $product['name'] . ' Toothbrush', $product['short'][0] );
	$texts = array_merge( $texts, array_column( isset( $product['points'] ) ? $product['points'] : array(), 0 ) );
	$copy  = $found->post_title . "\n" . $found->post_excerpt . "\n" . $found->post_content;
	$texts = array_filter(
		$texts,
		static function ( $text ) use ( $copy ) {
			return false !== strpos( $copy, $text ) || false !== strpos( $copy, esc_html( $text ) );
		}
	);

	if ( $texts ) {
		dream_link_strings( $texts, $found->ID );
	}
}

WP_CLI::success( 'Arabic translations seeded.' );
