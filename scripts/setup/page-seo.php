<?php
/**
 * SEO titles and descriptions in both languages, for the pages and product
 * categories that have them.
 *
 * Idempotent: a field is only written while it is empty, so text the client
 * has entered is kept. Rank Math reads its own two fields; inc/seo.php prints
 * the Arabic pair on /ar/. Run with: make page-seo
 *
 * @package dream
 */

$dream_catalogue = require __DIR__ . '/products-data.php';

$dream_page_id = static function ( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? (int) $page->ID : 0;
};

// Page ID => post meta. Add a page here when its copy is ready.
$dream_seo = array(
	(int) get_option( 'page_on_front' ) => array(
		'rank_math_title'          => 'Dream Oral Care | Toothbrushes Made in Egypt',
		'rank_math_description'    => 'Dream toothbrushes for adults and kids, made in Egypt. Shop online or request a quote for wholesale and export orders.',
		'dream_seo_title_ar'       => 'Dream Oral Care | فرش أسنان صناعة مصرية',
		'dream_seo_description_ar' => 'فرش أسنان Dream للكبار والأطفال، صناعة مصرية. تسوق أونلاين أو اطلب عرض سعر للجملة والتصدير.',
	),
	(int) wc_get_page_id( 'shop' )      => array(
		'rank_math_title'          => 'Toothbrushes for Adults and Kids | Dream Oral Care',
		'rank_math_description'    => 'Browse Dream toothbrushes for adults and kids, made in Egypt. Order online or request a quote for wholesale and export.',
		'dream_seo_title_ar'       => 'فرش أسنان للكبار والأطفال | Dream Oral Care',
		'dream_seo_description_ar' => 'تصفح فرش أسنان Dream للكبار والأطفال، صناعة مصرية. اطلب أونلاين أو اطلب عرض سعر للجملة والتصدير.',
	),
	$dream_page_id( 'about' )           => array(
		'rank_math_title'          => 'About Us | Dream Oral Care',
		'rank_math_description'    => 'Dream is an oral care brand with toothbrushes for adults and kids, made in Egypt.',
		'dream_seo_title_ar'       => 'من نحن | Dream Oral Care',
		'dream_seo_description_ar' => 'Dream علامة تجارية للعناية بالأسنان، بفرش للكبار والأطفال صناعة مصرية.',
	),
	$dream_page_id( 'contact' )         => array(
		'rank_math_title'          => 'Contact Us | Dream Oral Care',
		'rank_math_description'    => 'Ask a question or request a quote for wholesale and export orders of Dream toothbrushes.',
		'dream_seo_title_ar'       => 'تواصل معنا | Dream Oral Care',
		'dream_seo_description_ar' => 'أرسل سؤالك أو اطلب عرض سعر لطلبات الجملة والتصدير من فرش أسنان Dream.',
	),
	$dream_page_id( 'policies' )        => array(
		'rank_math_title'          => 'Policies | Dream Oral Care',
		'rank_math_description'    => 'Orders, payment, delivery, returns and privacy on the Dream website.',
		'dream_seo_title_ar'       => 'السياسات | Dream Oral Care',
		'dream_seo_description_ar' => 'الطلبات والدفع والتوصيل والاسترجاع والخصوصية على موقع Dream.',
	),
);

// Category slug => term meta. The descriptions are the ones on the pages.
$dream_term_seo = array(
	'adults' => array(
		'rank_math_title'    => 'Toothbrushes for Adults | Dream Oral Care',
		'dream_seo_title_ar' => 'فرش أسنان للكبار | Dream Oral Care',
	),
	'kids'   => array(
		'rank_math_title'    => 'Toothbrushes for Kids | Dream Oral Care',
		'dream_seo_title_ar' => 'فرش أسنان للأطفال | Dream Oral Care',
	),
);

$dream_written = 0;
foreach ( $dream_seo as $dream_page_id => $dream_fields ) {
	if ( ! $dream_page_id ) {
		WP_CLI::error( 'a page is missing - run make pages first' );
	}

	foreach ( $dream_fields as $dream_key => $dream_value ) {
		if ( '' === (string) get_post_meta( $dream_page_id, $dream_key, true ) ) {
			update_post_meta( $dream_page_id, $dream_key, $dream_value );
			++$dream_written;
		}
	}
}

foreach ( $dream_term_seo as $dream_slug => $dream_fields ) {
	$dream_term = get_term_by( 'slug', $dream_slug, 'product_cat' );
	if ( ! $dream_term ) {
		WP_CLI::error( "there is no category {$dream_slug} - run make categories first" );
	}

	$dream_fields += array(
		'rank_math_description'    => $dream_catalogue['categories'][ $dream_slug ][0],
		'dream_seo_description_ar' => $dream_catalogue['categories'][ $dream_slug ][1],
	);

	foreach ( $dream_fields as $dream_key => $dream_value ) {
		if ( '' === (string) get_term_meta( $dream_term->term_id, $dream_key, true ) ) {
			update_term_meta( $dream_term->term_id, $dream_key, $dream_value );
			++$dream_written;
		}
	}
}

WP_CLI::success( "{$dream_written} SEO field(s) written." );
