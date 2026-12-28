<?php
/**
 * Home: hero.
 *
 * Holds the page's only h1 and its largest image, so it has no reveal
 * animation and loads its image first.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_template_part(
	'template-parts/banner',
	null,
	array(
		'title'    => dream_content( 'hero', 'heading' ),
		'accent'   => dream_content( 'hero', 'heading_accent' ),
		'tag'      => 'h1',
		'lead'     => dream_content( 'hero', 'text' ),
		'buttons'  => array(
			array(
				'label' => dream_content( 'hero', 'primary_label' ),
				'url'   => dream_content_page_url( 'hero', 'primary_page' ),
				'style' => 'accent',
			),
			array(
				'label' => dream_content( 'hero', 'secondary_label' ),
				'url'   => dream_content_page_url( 'hero', 'secondary_page' ),
				'style' => 'outline',
			),
		),
		'images'   => dream_content_banner_images( 'hero' ),
		'name'     => 'hero',
		'priority' => true,
	)
);
