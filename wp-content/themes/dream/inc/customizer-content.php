<?php
/**
 * Editable page content, driven from the Customizer.
 *
 * Every editable string, button, link and image is defined once in
 * dream_content_config(). That single array drives the Customizer panels,
 * controls, sanitisers, defaults and the front-end output, so they cannot
 * drift apart. It is empty for now: sections are added at the design stage.
 *
 * The English text is the default. The Arabic lives in TranslatePress's
 * dictionary, keyed by the English string - editing the English leaves that
 * string untranslated until it is translated again.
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
	return array();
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
