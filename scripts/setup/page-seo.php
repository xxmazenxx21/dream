<?php
/**
 * SEO titles and descriptions in both languages, for the pages that have them.
 *
 * Idempotent: a field is only written while it is empty, so text the client
 * has entered is kept. Rank Math reads its own two fields; inc/seo.php prints
 * the Arabic pair on /ar/. Run with: make page-seo
 *
 * @package dream
 */

// Page ID => post meta. Add a page here when its copy is ready.
$dream_seo = array(
	(int) get_option( 'page_on_front' ) => array(
		'rank_math_title'          => 'Dream Oral Care | Toothbrushes Made in Egypt',
		'rank_math_description'    => 'Dream toothbrushes for adults and kids, made in Egypt. Shop online or request a quote for wholesale and export orders.',
		'dream_seo_title_ar'       => 'Dream Oral Care | فرش أسنان صناعة مصرية',
		'dream_seo_description_ar' => 'فرش أسنان Dream للكبار والأطفال، صناعة مصرية. تسوق أونلاين أو اطلب عرض سعر للجملة والتصدير.',
	),
);

$dream_written = 0;
foreach ( $dream_seo as $dream_page_id => $dream_fields ) {
	if ( ! $dream_page_id ) {
		WP_CLI::error( 'there is no front page - run make pages first' );
	}

	foreach ( $dream_fields as $dream_key => $dream_value ) {
		if ( '' === (string) get_post_meta( $dream_page_id, $dream_key, true ) ) {
			update_post_meta( $dream_page_id, $dream_key, $dream_value );
			++$dream_written;
		}
	}
}

WP_CLI::success( "{$dream_written} SEO field(s) written." );
