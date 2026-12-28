<?php
/**
 * Write the Policies page from policies-data.php, as normal editor blocks.
 *
 * Idempotent: the page is only written while it is empty, so the client's edits
 * are safe. Run with: make policies (after make pages)
 *
 * @package dream
 */

$dream_page = get_page_by_path( 'policies' );

if ( ! $dream_page ) {
	WP_CLI::error( 'there is no Policies page - run make pages first' );
}
if ( '' !== trim( $dream_page->post_content ) ) {
	WP_CLI::success( 'The Policies page already has content.' );
	return;
}

$dream_data = require __DIR__ . '/policies-data.php';

/**
 * A list block.
 *
 * @param string[] $items     Inner HTML of each item.
 * @param string   $css_class Extra class, or ''.
 * @return string
 */
$dream_list = static function ( array $items, $css_class = '' ) {
	$html = '<!-- wp:list' . ( $css_class ? ' {"className":"' . $css_class . '"}' : '' ) . " -->\n";
	$html .= '<ul class="wp-block-list' . ( $css_class ? ' ' . $css_class : '' ) . '">';
	foreach ( $items as $item ) {
		$html .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n\n";
	}

	return rtrim( $html ) . "</ul>\n<!-- /wp:list -->\n\n";
};

$dream_links   = array();
$dream_content = '';
foreach ( $dream_data['sections'] as $dream_anchor => $dream_section ) {
	$dream_title    = esc_html( $dream_section['title'][0] );
	$dream_links[]  = "<a href=\"#{$dream_anchor}\">{$dream_title}</a>";
	$dream_content .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\" id=\"{$dream_anchor}\">{$dream_title}</h2>\n<!-- /wp:heading -->\n\n";

	if ( isset( $dream_section['link'] ) ) {
		$dream_content .= sprintf(
			"<!-- wp:paragraph -->\n<p><a href=\"%s\">%s</a></p>\n<!-- /wp:paragraph -->\n\n",
			esc_url( get_permalink( get_page_by_path( 'contact' ) ) ),
			esc_html( $dream_section['link'][0] )
		);
		continue;
	}

	$dream_content .= $dream_list( array_map( 'esc_html', array_column( $dream_section['items'], 0 ) ) );
}

$dream_intro = '<!-- wp:paragraph {"className":"dream-policy-intro"} -->' . "\n<p class=\"dream-policy-intro\">" . esc_html( $dream_data['intro'][0] ) . "</p>\n<!-- /wp:paragraph -->\n\n";

$dream_result = wp_update_post(
	wp_slash(
		array(
			'ID'           => $dream_page->ID,
			'post_content' => trim( $dream_intro . $dream_list( $dream_links, 'dream-policy-nav' ) . $dream_content ),
		)
	),
	true
);

if ( is_wp_error( $dream_result ) ) {
	WP_CLI::error( $dream_result->get_error_message() );
}

WP_CLI::success( 'The Policies page is written.' );
