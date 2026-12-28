<?php
/**
 * Customizer settings.
 *
 * Contact details and social profiles live here rather than in templates, so
 * the client can fill them in from Appearance > Customize without touching
 * code. Every field is optional - the footer hides whatever is empty.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * The editable contact and social fields.
 *
 * One definition drives the Customizer controls, the sanitisers and the footer
 * output, so the three cannot drift apart.
 *
 * @return array<string,array{label:string,type:string,sanitize:string,description?:string}>
 */
function dream_option_fields() {
	return array(
		'phone'      => array(
			'label'       => __( 'Phone number', 'dream' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
			'description' => __( 'Shown in the footer and on the contact page, and used for the call link.', 'dream' ),
		),
		'email'      => array(
			'label'    => __( 'Email address', 'dream' ),
			'type'     => 'email',
			'sanitize' => 'sanitize_email',
		),
		'address'    => array(
			'label'       => __( 'Address', 'dream' ),
			'type'        => 'textarea',
			'sanitize'    => 'sanitize_textarea_field',
			// Kept to a single line on purpose: a line break would split this
			// into several text nodes, each needing its own translation entry.
			'description' => __( 'One line, so it stays a single translatable string.', 'dream' ),
		),
		'form_email' => array(
			'label'       => __( 'Contact form recipient', 'dream' ),
			'type'        => 'email',
			'sanitize'    => 'sanitize_email',
			'description' => __( 'Where messages from the contact form are sent. Leave empty to use the site admin email.', 'dream' ),
		),
		'whatsapp'   => array(
			'label'       => __( 'WhatsApp number', 'dream' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
			'description' => __( 'International format without spaces, e.g. 201234567890.', 'dream' ),
		),
		'facebook'   => array(
			'label'    => __( 'Facebook URL', 'dream' ),
			'type'     => 'url',
			'sanitize' => 'esc_url_raw',
		),
		'instagram'  => array(
			'label'    => __( 'Instagram URL', 'dream' ),
			'type'     => 'url',
			'sanitize' => 'esc_url_raw',
		),
		'tiktok'     => array(
			'label'    => __( 'TikTok URL', 'dream' ),
			'type'     => 'url',
			'sanitize' => 'esc_url_raw',
		),
	);
}

/**
 * Read one theme option.
 *
 * @param string $key     Field key, as returned by dream_option_fields().
 * @param string $default_value Value to fall back to.
 * @return string
 */
function dream_option( $key, $default_value = '' ) {
	return (string) get_theme_mod( 'dream_' . $key, $default_value );
}

/**
 * Add the footer logo beside WordPress's own logo setting.
 *
 * The footer is navy, so it needs the version of the logo made for dark
 * backgrounds. Read it through dream_logo().
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function dream_customize_register_footer_logo( $wp_customize ) {
	$wp_customize->add_setting(
		'dream_footer_logo',
		array(
			'default'           => 0,
			'transport'         => 'refresh',
			'sanitize_callback' => 'absint',
		)
	);

	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'dream_footer_logo',
			array(
				'label'       => __( 'Footer logo', 'dream' ),
				'description' => __( 'The version for dark backgrounds. Leave empty to use the logo above.', 'dream' ),
				'section'     => 'title_tagline',
				'mime_type'   => 'image',
				'priority'    => 9,
			)
		)
	);
}
add_action( 'customize_register', 'dream_customize_register_footer_logo' );

/**
 * Register the Customizer section and its controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 * @return void
 */
function dream_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'dream_contact',
		array(
			'title'       => __( 'Contact & Social', 'dream' ),
			'description' => __( 'Used in the site footer and on the contact page. Leave a field empty to hide it.', 'dream' ),
			'priority'    => 40,
		)
	);

	foreach ( dream_option_fields() as $key => $field ) {
		$wp_customize->add_setting(
			'dream_' . $key,
			array(
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => $field['sanitize'],
			)
		);

		$wp_customize->add_control(
			'dream_' . $key,
			array(
				'label'       => $field['label'],
				'description' => isset( $field['description'] ) ? $field['description'] : '',
				'section'     => 'dream_contact',
				'type'        => $field['type'],
			)
		);
	}
}
add_action( 'customize_register', 'dream_customize_register' );
