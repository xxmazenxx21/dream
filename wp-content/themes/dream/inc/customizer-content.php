<?php
/**
 * Editable page content, driven from the Customizer.
 *
 * Every editable string, button, link and image is defined once in
 * dream_content_config(). That single array drives the Customizer panels,
 * controls, sanitisers, defaults and the front-end output, so they cannot
 * drift apart.
 *
 * The English text is the default, and its Arabic comes from languages/ar.po.
 * Text the client edits is no longer a theme string: TranslatePress keys its
 * Arabic on the new English, so it stays untranslated until it is translated
 * in the TranslatePress editor.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Section and field definitions.
 *
 * Each section names its panel ('home', 'products', 'about' or 'contact') and
 * its fields. Field types: text, textarea, image (attachment ID), page (page
 * ID), category (product_cat term ID), number. For example:
 *
 *     'hero' => array(
 *         'title'  => __( 'Home - Hero', 'dream' ),
 *         'panel'  => 'home',
 *         'fields' => array(
 *             'heading' => array(
 *                 'type'    => 'text',
 *                 'label'   => __( 'Heading', 'dream' ),
 *                 'default' => '',
 *             ),
 *             'button'  => array(
 *                 'type'         => 'page',
 *                 'label'        => __( 'Button links to', 'dream' ),
 *                 'default_slug' => 'products',
 *             ),
 *         ),
 *     ),
 *
 * Then read it with dream_content( 'hero', 'heading' ).
 *
 * @return array<string,array{title:string,panel:string,fields:array<string,array>}>
 */
function dream_content_config() {
	return array(
		'hero'           => array(
			'title'  => __( 'Hero', 'dream' ),
			'panel'  => 'home',
			'fields' => array_merge(
				array(
					'heading'         => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Every smile starts with a', 'dream' ) ),
					// The context is essential. Without it this is the same string as the
					// site name, and the Arabic for one would replace the other.
					'heading_accent'  => dream_content_field(
						'text',
						__( 'Heading, last word in red', 'dream' ),
						_x( 'Dream', 'last word of the home heading', 'dream' )
					),
					'text'            => dream_content_field( 'textarea', __( 'Text', 'dream' ), __( 'Soft, medium and hard toothbrushes for adults, soft ones for kids. Made in Egypt, ready for export.', 'dream' ) ),
					'primary_label'   => dream_content_field( 'text', __( 'Red button', 'dream' ), __( 'Request a Quote', 'dream' ) ),
					'primary_page'    => dream_content_link( 'page', __( 'Red button links to', 'dream' ), 'contact' ),
					'secondary_label' => dream_content_field( 'text', __( 'Outline button', 'dream' ), __( 'View Products', 'dream' ) ),
					'secondary_page'  => dream_content_link( 'page', __( 'Outline button links to', 'dream' ), 'products' ),
				),
				dream_content_banner_fields( 'home-hero' )
			),
		),
		'features'       => array(
			'title'  => __( 'Features', 'dream' ),
			'panel'  => 'home',
			'fields' => array(
				'item_1_text'  => dream_content_field( 'text', __( 'First feature', 'dream' ), __( 'Fresh Breath', 'dream' ) ),
				'item_1_image' => dream_content_link( 'image', __( 'First icon', 'dream' ), 'fresh-breath' ),
				'item_2_text'  => dream_content_field( 'text', __( 'Second feature', 'dream' ), __( 'Cleans Deep', 'dream' ) ),
				'item_2_image' => dream_content_link( 'image', __( 'Second icon', 'dream' ), 'cleans-deep' ),
				'item_3_text'  => dream_content_field( 'text', __( 'Third feature', 'dream' ), __( 'Healthier Gums', 'dream' ) ),
				'item_3_image' => dream_content_link( 'image', __( 'Third icon', 'dream' ), 'healthier-gums' ),
			),
		),
		'categories'     => array(
			'title'  => __( 'Categories', 'dream' ),
			'panel'  => 'home',
			'fields' => array(
				'heading'         => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Find your brush', 'dream' ) ),
				'card_1_title'    => dream_content_field( 'text', __( 'First card title', 'dream' ), __( 'Adults', 'dream' ) ),
				'card_1_text'     => dream_content_field( 'text', __( 'First card text', 'dream' ), __( 'Soft, medium and hard bristles', 'dream' ) ),
				'card_1_image'    => dream_content_link( 'image', __( 'First card image', 'dream' ), 'category-adults' ),
				'card_1_category' => dream_content_link( 'category', __( 'First card links to', 'dream' ), 'adults' ),
				'card_2_title'    => dream_content_field( 'text', __( 'Second card title', 'dream' ), __( 'Kids', 'dream' ) ),
				'card_2_text'     => dream_content_field( 'text', __( 'Second card text', 'dream' ), __( 'Small heads and soft bristles', 'dream' ) ),
				'card_2_image'    => dream_content_link( 'image', __( 'Second card image', 'dream' ), 'category-kids' ),
				'card_2_category' => dream_content_link( 'category', __( 'Second card links to', 'dream' ), 'kids' ),
			),
		),
		'featured'       => array(
			'title'  => __( 'Featured products', 'dream' ),
			'panel'  => 'home',
			'fields' => array(
				'heading'    => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'From our range', 'dream' ) ),
				'link_label' => dream_content_field( 'text', __( 'Link', 'dream' ), __( 'View all products', 'dream' ) ),
				'link_page'  => dream_content_link( 'page', __( 'Link goes to', 'dream' ), 'products' ),
			),
		),
		'spotlight'      => array(
			'title'  => __( 'Spotlight', 'dream' ),
			'panel'  => 'home',
			'fields' => array(
				'eyebrow' => dream_content_field( 'text', __( 'Small heading above', 'dream' ), __( 'Made for comfort', 'dream' ) ),
				'heading' => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Gentle on enamel, easy in the hand', 'dream' ) ),
				'point_1' => dream_content_field( 'text', __( 'First point', 'dream' ), __( 'End-rounded bristles that brush without scratching enamel', 'dream' ) ),
				'point_2' => dream_content_field( 'text', __( 'Second point', 'dream' ), __( 'Curved bristles that follow the line of your teeth', 'dream' ) ),
				'point_3' => dream_content_field( 'text', __( 'Third point', 'dream' ), __( 'A flexible handle for better control and balanced pressure', 'dream' ) ),
				'image'   => dream_content_link( 'image', __( 'Image', 'dream' ), 'cutout-crystal' ),
			),
		),
		'export'         => array(
			'title'  => __( 'Export banner', 'dream' ),
			'panel'  => 'home',
			'fields' => array_merge(
				array(
					'heading'       => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Bring Dream to your market', 'dream' ) ),
					'text'          => dream_content_field( 'textarea', __( 'Text', 'dream' ), __( 'Message us for wholesale prices and export orders.', 'dream' ) ),
					'primary_label' => dream_content_field( 'text', __( 'Red button', 'dream' ), __( 'Request a Quote', 'dream' ) ),
					'primary_page'  => dream_content_link( 'page', __( 'Red button links to', 'dream' ), 'contact' ),
				),
				dream_content_banner_fields( 'home-export' )
			),
		),
		'shop'           => array(
			'title'  => __( 'Banner', 'dream' ),
			'panel'  => 'products',
			'fields' => array_merge(
				array(
					'heading' => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Our Products', 'dream' ) ),
					'text'    => dream_content_field( 'textarea', __( 'Text', 'dream' ), __( 'Toothbrushes for adults and kids, in packs ready for the shelf.', 'dream' ) ),
				),
				dream_content_banner_fields( 'products-banner' )
			),
		),

		// The contexts keep these apart from the menu labels, which are the same
		// English words with other Arabic ones.
		'about_banner'   => array(
			'title'  => __( 'Banner', 'dream' ),
			'panel'  => 'about',
			'fields' => array_merge(
				array(
					'heading'        => dream_content_field( 'text', __( 'Heading', 'dream' ), _x( 'About', 'first word of the About page heading', 'dream' ) ),
					'heading_accent' => dream_content_field(
						'text',
						__( 'Heading, last word in red', 'dream' ),
						_x( 'Dream', 'last word of the About page heading', 'dream' )
					),
					'text'           => dream_content_field( 'textarea', __( 'Text', 'dream' ), __( 'Comfortable toothbrushes for the whole family, made in Egypt.', 'dream' ) ),
				),
				dream_content_banner_fields( 'about-banner' )
			),
		),
		'about_story'    => array(
			'title'  => __( 'Our story', 'dream' ),
			'panel'  => 'about',
			'fields' => array(
				'eyebrow'      => dream_content_field( 'text', __( 'Small heading above', 'dream' ), __( 'Who we are', 'dream' ) ),
				'heading'      => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Toothbrushes for the whole family', 'dream' ) ),
				'text_1'       => dream_content_field( 'textarea', __( 'First paragraph', 'dream' ), __( 'Dream is an oral care brand with toothbrushes made in Egypt. Our range covers soft, medium and hard bristles for adults, and small heads with soft bristles for kids.', 'dream' ) ),
				'text_2'       => dream_content_field( 'textarea', __( 'Second paragraph', 'dream' ), __( 'Our packs are ready for the shelf, so the same range suits families at home, shops and export buyers.', 'dream' ) ),
				'button_label' => dream_content_field( 'text', __( 'Button', 'dream' ), __( 'View Products', 'dream' ) ),
				'button_page'  => dream_content_link( 'page', __( 'Button links to', 'dream' ), 'products' ),
				'image'        => dream_content_link( 'image', __( 'Image', 'dream' ), 'about-range' ),
			),
		),
		'about_values'   => array(
			'title'  => __( 'Our values', 'dream' ),
			'panel'  => 'about',
			'fields' => array(
				'heading'      => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'What matters to us', 'dream' ) ),
				'item_1_title' => dream_content_field( 'text', __( 'First card title', 'dream' ), __( 'Easy to hold', 'dream' ) ),
				'item_1_text'  => dream_content_field( 'textarea', __( 'First card text', 'dream' ), __( 'Comfortable handles for better control while brushing.', 'dream' ) ),
				'item_2_title' => dream_content_field( 'text', __( 'Second card title', 'dream' ), __( 'A brush for every age', 'dream' ) ),
				'item_2_text'  => dream_content_field( 'textarea', __( 'Second card text', 'dream' ), __( 'Soft brushes for kids, and a choice of bristles for adults.', 'dream' ) ),
				'item_3_title' => dream_content_field( 'text', __( 'Third card title', 'dream' ), __( 'Made in Egypt', 'dream' ) ),
				'item_3_text'  => dream_content_field( 'textarea', __( 'Third card text', 'dream' ), __( 'Made here, for homes in Egypt and for export.', 'dream' ) ),
			),
		),
		'contact_banner' => array(
			'title'  => __( 'Banner', 'dream' ),
			'panel'  => 'contact',
			'fields' => array_merge(
				array(
					'heading'        => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'Let’s work', 'dream' ) ),
					'heading_accent' => dream_content_field( 'text', __( 'Heading, last word in red', 'dream' ), __( 'together', 'dream' ) ),
					'text'           => dream_content_field( 'textarea', __( 'Text', 'dream' ), __( 'Tell us your market and the quantities you need, and we will send you a quote.', 'dream' ) ),
				),
				dream_content_banner_fields( 'contact-banner' )
			),
		),
		'contact_form'   => array(
			'title'  => __( 'Form and details', 'dream' ),
			'panel'  => 'contact',
			'fields' => array(
				'heading'      => dream_content_field( 'text', __( 'Heading above the form', 'dream' ), __( 'Send us a message', 'dream' ) ),
				'info_heading' => dream_content_field( 'text', __( 'Heading above the contact details', 'dream' ), __( 'Contact information', 'dream' ) ),
			),
		),
		'contact_quote'  => array(
			'title'  => __( 'Quote card', 'dream' ),
			'panel'  => 'contact',
			'fields' => array(
				'heading' => dream_content_field( 'text', __( 'Heading', 'dream' ), __( 'For a faster quote', 'dream' ) ),
				'point_1' => dream_content_field( 'text', __( 'First point', 'dream' ), __( 'The products you want', 'dream' ) ),
				'point_2' => dream_content_field( 'text', __( 'Second point', 'dream' ), __( 'The quantity of each one', 'dream' ) ),
				'point_3' => dream_content_field( 'text', __( 'Third point', 'dream' ), __( 'Your country and city', 'dream' ) ),
				'point_4' => dream_content_field( 'text', __( 'Fourth point', 'dream' ), __( 'Your phone or WhatsApp number', 'dream' ) ),
				'image'   => dream_content_link( 'image', __( 'Image', 'dream' ), 'contact-quote' ),
			),
		),
	);
}

/**
 * Describe a text field.
 *
 * @param string $type    'text' or 'textarea'.
 * @param string $label   Control label.
 * @param string $initial Text shown until the client edits it.
 * @return array
 */
function dream_content_field( $type, $label, $initial ) {
	return array(
		'type'    => $type,
		'label'   => $label,
		'default' => $initial,
	);
}

/**
 * Describe a field that points at an image, a page or a product category.
 *
 * @param string $type  'image', 'page' or 'category'.
 * @param string $label Control label.
 * @param string $slug  Slug of the item used until the client picks another.
 * @return array
 */
function dream_content_link( $type, $label, $slug ) {
	return array(
		'type'         => $type,
		'label'        => $label,
		'default_slug' => $slug,
	);
}

/**
 * The four image fields of a banner: desktop and mobile, per language.
 *
 * Read them with dream_content_banner_images().
 *
 * @param string $slug Start of the attachment slugs, e.g. 'home-hero' for
 *                     home-hero-desktop-en, home-hero-mobile-en and so on.
 * @return array<string,array>
 */
function dream_content_banner_fields( $slug ) {
	return array(
		'desktop_en' => dream_content_link( 'image', __( 'Desktop image, English', 'dream' ), $slug . '-desktop-en' ),
		'mobile_en'  => dream_content_link( 'image', __( 'Mobile image, English', 'dream' ), $slug . '-mobile-en' ),
		'desktop_ar' => dream_content_link( 'image', __( 'Desktop image, Arabic (mirrored)', 'dream' ), $slug . '-desktop-ar' ),
		'mobile_ar'  => dream_content_link( 'image', __( 'Mobile image, Arabic', 'dream' ), $slug . '-mobile-ar' ),
	);
}

/**
 * Sanitiser callback for a field type.
 *
 * @param string $type Field type.
 * @return string
 */
function dream_content_sanitiser( $type ) {
	switch ( $type ) {
		case 'textarea':
			return 'sanitize_textarea_field';
		case 'image':
		case 'page':
		case 'category':
		case 'number':
			return 'absint';
		default:
			return 'sanitize_text_field';
	}
}

/**
 * The setting key for a content field.
 *
 * @param string $section Section key.
 * @param string $field   Field key.
 * @return string
 */
function dream_content_key( $section, $field ) {
	return 'dream_content_' . $section . '_' . $field;
}

/**
 * Raw value of a content field, falling back to the configured default.
 *
 * Image, page and category fields resolve their default by slug rather than a
 * hardcoded ID, so the defaults survive a fresh install or a re-import.
 *
 * @param string $section Section key.
 * @param string $field   Field key.
 * @return string|int Empty string or 0 when unset and undefaulted.
 */
function dream_content( $section, $field ) {
	static $config = null;
	if ( null === $config ) {
		$config = dream_content_config();
	}

	if ( ! isset( $config[ $section ]['fields'][ $field ] ) ) {
		return '';
	}

	$spec = $config[ $section ]['fields'][ $field ];
	$type = $spec['type'];
	$key  = dream_content_key( $section, $field );

	$stored = get_theme_mod( $key, null );

	if ( null !== $stored && '' !== $stored ) {
		return in_array( $type, array( 'image', 'page', 'category', 'number' ), true ) ? (int) $stored : (string) $stored;
	}

	// An explicitly emptied text field must stay empty so the section can hide.
	if ( '' === $stored && ! in_array( $type, array( 'image', 'page', 'category', 'number' ), true ) ) {
		return '';
	}

	if ( isset( $spec['default'] ) ) {
		return $spec['default'];
	}

	if ( isset( $spec['default_slug'] ) ) {
		switch ( $type ) {
			case 'image':
				return dream_attachment_id_by_slug( $spec['default_slug'] );
			case 'page':
				$page = get_page_by_path( $spec['default_slug'] );
				return $page ? (int) $page->ID : 0;
			case 'category':
				$term = get_term_by( 'slug', $spec['default_slug'], 'product_cat' );
				return $term ? (int) $term->term_id : 0;
		}
	}

	return in_array( $type, array( 'image', 'page', 'category', 'number' ), true ) ? 0 : '';
}

/**
 * Attachment ID for a media slug, memoised per request.
 *
 * @param string $slug Attachment slug.
 * @return int
 */
function dream_attachment_id_by_slug( $slug ) {
	static $cache = array();

	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}

	$found = get_posts(
		array(
			'name'                   => $slug,
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'numberposts'            => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	$cache[ $slug ] = $found ? (int) $found[0] : 0;

	return $cache[ $slug ];
}

/**
 * Permalink for a page field.
 *
 * @param string $section Section key.
 * @param string $field   Field key.
 * @return string Empty string when the page is unset or gone.
 */
function dream_content_page_url( $section, $field ) {
	$page_id = (int) dream_content( $section, $field );

	if ( ! $page_id ) {
		return '';
	}

	$url = get_permalink( $page_id );

	return $url ? $url : '';
}

/**
 * Archive URL for a product category field.
 *
 * @param string $section Section key.
 * @param string $field   Field key.
 * @return string
 */
function dream_content_category_url( $section, $field ) {
	$term_id = (int) dream_content( $section, $field );

	if ( ! $term_id ) {
		return '';
	}

	$url = get_term_link( $term_id, 'product_cat' );

	return is_wp_error( $url ) ? '' : $url;
}

/**
 * Register the content panels, their sections and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function dream_customize_register_content( $wp_customize ) {
	$config = dream_content_config();

	if ( empty( $config ) ) {
		return;
	}

	$panels   = array(
		'home'     => __( 'Dream - Home Page', 'dream' ),
		'products' => __( 'Dream - Products Page', 'dream' ),
		'about'    => __( 'Dream - About Page', 'dream' ),
		'contact'  => __( 'Dream - Contact Page', 'dream' ),
	);
	$priority = 30;

	foreach ( $panels as $panel_key => $panel_title ) {
		$wp_customize->add_panel(
			'dream_' . $panel_key,
			array(
				'title'       => $panel_title,
				'description' => __( 'Clear a section\'s text to hide that section entirely.', 'dream' ),
				'priority'    => $priority++,
			)
		);
	}

	$categories = array( 0 => __( '- none -', 'dream' ) );
	foreach ( get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	) as $term ) {
		if ( ! is_wp_error( $term ) && isset( $term->term_id ) ) {
			$categories[ $term->term_id ] = $term->name;
		}
	}

	foreach ( $config as $section => $spec ) {
		$section_id = 'dream_content_' . $section;
		$panel      = isset( $spec['panel'] ) ? $spec['panel'] : 'home';

		$wp_customize->add_section(
			$section_id,
			array(
				'title' => $spec['title'],
				'panel' => 'dream_' . $panel,
			)
		);

		foreach ( $spec['fields'] as $field => $field_spec ) {
			$key     = dream_content_key( $section, $field );
			$default = dream_content( $section, $field );

			$wp_customize->add_setting(
				$key,
				array(
					'default'           => $default,
					'transport'         => 'refresh',
					'sanitize_callback' => dream_content_sanitiser( $field_spec['type'] ),
				)
			);

			$args = array(
				'label'       => $field_spec['label'],
				'description' => isset( $field_spec['description'] ) ? $field_spec['description'] : '',
				'section'     => $section_id,
			);

			switch ( $field_spec['type'] ) {
				case 'image':
					$wp_customize->add_control(
						new WP_Customize_Media_Control(
							$wp_customize,
							$key,
							array_merge( $args, array( 'mime_type' => 'image' ) )
						)
					);
					break;

				case 'page':
					$wp_customize->add_control( $key, array_merge( $args, array( 'type' => 'dropdown-pages' ) ) );
					break;

				case 'category':
					$wp_customize->add_control(
						$key,
						array_merge(
							$args,
							array(
								'type'    => 'select',
								'choices' => $categories,
							)
						)
					);
					break;

				case 'number':
					$wp_customize->add_control(
						$key,
						array_merge(
							$args,
							array(
								'type'        => 'number',
								'input_attrs' => array(
									'min' => 1,
									'max' => 12,
								),
							)
						)
					);
					break;

				case 'textarea':
					$wp_customize->add_control( $key, array_merge( $args, array( 'type' => 'textarea' ) ) );
					break;

				default:
					$wp_customize->add_control( $key, array_merge( $args, array( 'type' => 'text' ) ) );
			}
		}
	}
}
add_action( 'customize_register', 'dream_customize_register_content' );
