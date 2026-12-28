<?php
/**
 * Shared helper for writing translations into TranslatePress's dictionary.
 *
 * Included by translations.php; not a standalone script.
 *
 * @package dream
 */

/**
 * List every spelling a string can have in the rendered HTML, itself first.
 *
 * TranslatePress keys on the string exactly as it appears there, and WordPress
 * escapes the same character differently depending on the path it took:
 *
 *   esc_html()                  '  ->  &#039;      &  ->  &amp;
 *   the_title() (convert_chars) &  ->  &#038;
 *
 * Seeding only the raw string leaves "Children's" and "Terms & Conditions"
 * permanently untranslated.
 *
 * @param string $original Original string.
 * @return string[]
 */
function dream_string_spellings( $original ) {
	$escaped = esc_html( $original );

	return array_values(
		array_unique(
			array(
				$original,
				$escaped,
				str_replace( '&amp;', '&#038;', $escaped ),
				wptexturize( $original ),
				str_replace( '&amp;', '&#038;', esc_html( wptexturize( $original ) ) ),
			)
		)
	);
}

/**
 * Tell TranslatePress which strings belong to a post.
 *
 * Its Arabic search finds posts only through these links. It records them while
 * it translates a page, but not for strings that were seeded, so a seeded
 * product would be missing from the results.
 *
 * @param string[] $originals Original strings.
 * @param int      $post_id   Post ID.
 * @return void
 */
function dream_link_strings( array $originals, $post_id ) {
	$query     = TRP_Translate_Press::get_trp_instance()->get_component( 'query' );
	$originals = array_merge( ...array_map( 'dream_string_spellings', array_values( $originals ) ) );
	$ids       = array_values( array_filter( $query->get_original_string_ids( $originals ) ) );

	if ( $ids ) {
		$query->set_original_string_meta_post_id( $ids, array_fill( 0, count( $ids ), $post_id ) );
	}
}

/**
 * Write English => Arabic pairs into the TranslatePress dictionary.
 *
 * Uses TranslatePress's own TRP_Query API rather than touching its tables, and
 * marks every row human-reviewed so the plugin treats them as final.
 *
 * @param array  $pairs    Map of original string => translation.
 * @param string $language Target language code. Default 'ar'.
 * @return int Number of strings written.
 */
function dream_seed_dictionary( array $pairs, $language = 'ar' ) {
	$pairs = array_filter(
		$pairs,
		static function ( $translation, $original ) {
			return '' !== trim( (string) $original ) && '' !== trim( (string) $translation );
		},
		ARRAY_FILTER_USE_BOTH
	);

	if ( empty( $pairs ) ) {
		return 0;
	}

	// Whichever spelling the page produces must find a match.
	foreach ( $pairs as $original => $translation ) {
		foreach ( dream_string_spellings( $original ) as $variant ) {
			if ( ! isset( $pairs[ $variant ] ) ) {
				$pairs[ $variant ] = $translation;
			}
		}
	}

	$trp   = TRP_Translate_Press::get_trp_instance();
	$query = $trp->get_component( 'query' );

	$originals = array_keys( $pairs );
	$existing  = $query->get_string_ids( $originals, $language );

	$new = array();
	foreach ( $originals as $original ) {
		if ( ! isset( $existing[ $original ] ) ) {
			$new[] = $original;
		}
	}

	if ( $new ) {
		$query->insert_strings( $new, $language );
	}

	$ids     = $query->get_string_ids( $originals, $language );
	$updates = array();

	foreach ( $pairs as $original => $translation ) {
		if ( ! isset( $ids[ $original ] ) ) {
			WP_CLI::warning( 'no dictionary row for: ' . substr( $original, 0, 60 ) );
			continue;
		}

		$updates[] = array(
			'id'         => (int) $ids[ $original ]->id,
			'original'   => $original,
			'translated' => $translation,
			'status'     => $query->get_constant_human_reviewed(),
			'block_type' => $query->get_constant_block_type_regular_string(),
		);
	}

	if ( $updates ) {
		$query->update_strings(
			$updates,
			$language,
			array( 'id', 'original', 'translated', 'status', 'block_type' )
		);
	}

	return count( $updates );
}
