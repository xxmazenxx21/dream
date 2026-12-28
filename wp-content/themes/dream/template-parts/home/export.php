<?php
/**
 * Home: export banner for wholesale buyers.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_template_part(
	'template-parts/banner',
	null,
	array(
		'title'   => dream_content( 'export', 'heading' ),
		'lead'    => dream_content( 'export', 'text' ),
		'buttons' => array(
			array(
				'label' => dream_content( 'export', 'primary_label' ),
				'url'   => dream_content_page_url( 'export', 'primary_page' ),
				'style' => 'accent',
			),
		),
		'images'  => dream_content_banner_images( 'export' ),
		'variant' => 'dark',
		'name'    => 'export',
	)
);
