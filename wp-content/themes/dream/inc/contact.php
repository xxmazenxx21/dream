<?php
/**
 * Contact form: storage, validation and submission handling.
 *
 * The form posts to admin-post.php so it works with JavaScript switched off
 * (validate, then Post/Redirect/Get back to the page). The same handler answers
 * with JSON when the front-end script asks, so the enhanced path uses exactly
 * the same validation and the same spam checks - there is no second code path
 * that could drift.
 *
 * Every accepted message is stored as a private post BEFORE the email is
 * attempted, so a mail failure can never lose a customer's message.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

const DREAM_CONTACT_ACTION   = 'dream_contact';
const DREAM_CONTACT_CPT      = 'dream_message';
const DREAM_CONTACT_MIN_TIME = 3;    // Seconds a human needs, at minimum.
const DREAM_CONTACT_MAX_HITS = 5;    // Submissions per IP...
const DREAM_CONTACT_WINDOW   = 600;  // ...per this many seconds.

/**
 * Register the private post type that stores submitted messages.
 *
 * Deliberately not public, not queryable and not in REST: these are customer
 * messages, not content. The admin screen is read-only - there is no reason to
 * hand-write a "received" message.
 *
 * @return void
 */
function dream_register_message_cpt() {
	register_post_type(
		DREAM_CONTACT_CPT,
		array(
			'labels'              => array(
				'name'          => __( 'Messages', 'dream' ),
				'singular_name' => __( 'Message', 'dream' ),
				'menu_name'     => __( 'Messages', 'dream' ),
				'all_items'     => __( 'All Messages', 'dream' ),
				'search_items'  => __( 'Search Messages', 'dream' ),
				'not_found'     => __( 'No messages yet.', 'dream' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_rest'        => false,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 26,
			'supports'            => array( 'title', 'editor' ),
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'capabilities'        => array(
				'create_posts' => 'do_not_allow',
			),
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
		)
	);
}
add_action( 'init', 'dream_register_message_cpt' );

/**
 * Columns for the Messages list screen.
 *
 * @param array $columns Default columns.
 * @return array
 */
function dream_message_columns( $columns ) {
	return array(
		'cb'            => isset( $columns['cb'] ) ? $columns['cb'] : '',
		'title'         => __( 'Name', 'dream' ),
		'dream_phone'   => __( 'Phone', 'dream' ),
		'dream_email'   => __( 'Email', 'dream' ),
		'dream_company' => __( 'Company', 'dream' ),
		'dream_country' => __( 'Country', 'dream' ),
		'dream_message' => __( 'Message', 'dream' ),
		'date'          => __( 'Received', 'dream' ),
	);
}
add_filter( 'manage_' . DREAM_CONTACT_CPT . '_posts_columns', 'dream_message_columns' );

/**
 * Render the custom Messages columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Message ID.
 * @return void
 */
function dream_message_column_content( $column, $post_id ) {
	switch ( $column ) {
		case 'dream_phone':
			$phone = (string) get_post_meta( $post_id, '_dream_phone', true );
			if ( '' !== $phone ) {
				printf( '<bdi dir="ltr">%s</bdi>', esc_html( $phone ) );
			}
			break;

		case 'dream_email':
			$email = (string) get_post_meta( $post_id, '_dream_email', true );
			if ( '' !== $email ) {
				printf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $email ) );
			} else {
				echo '&mdash;';
			}
			break;

		case 'dream_company':
		case 'dream_country':
			$value = (string) get_post_meta( $post_id, '_' . $column, true );
			echo '' !== $value ? esc_html( $value ) : '&mdash;';
			break;

		case 'dream_message':
			echo esc_html( wp_trim_words( get_post_field( 'post_content', $post_id ), 18 ) );
			break;
	}
}
add_action( 'manage_' . DREAM_CONTACT_CPT . '_posts_custom_column', 'dream_message_column_content', 10, 2 );

/**
 * The strings the form and its script need.
 *
 * Kept in one place so the markup, the PHP validation and the JavaScript all
 * show the same wording, and so the script never carries English of its own.
 *
 * @return array<string,string>
 */
function dream_contact_strings() {
	return array(
		'name'    => __( 'Please enter your name.', 'dream' ),
		'phone'   => __( 'Please enter a valid phone number.', 'dream' ),
		'email'   => __( 'Please enter a valid email address.', 'dream' ),
		'message' => __( 'Please write your message.', 'dream' ),

		'success' => __( 'Thank you! Your message has been sent.', 'dream' ),
		'error'   => __( 'Something went wrong. Please try again.', 'dream' ),
		'sending' => __( 'Sending...', 'dream' ),
	);
}

/**
 * Validate and clean a raw submission.
 *
 * Pure on purpose: it sends nothing, stores nothing and reads no request
 * state, so the rules can be exercised directly without posting the form.
 *
 * @param array $raw Raw field values keyed name, phone, email, company, country,
 *                   message.
 * @return array{errors:array<string,string>,clean:array<string,string>}
 */
function dream_contact_validate( $raw ) {
	$strings = dream_contact_strings();
	$errors  = array();

	$clean = array(
		'name'    => sanitize_text_field( isset( $raw['name'] ) ? $raw['name'] : '' ),
		'phone'   => dream_latin_digits( sanitize_text_field( isset( $raw['phone'] ) ? $raw['phone'] : '' ) ),
		'email'   => sanitize_email( isset( $raw['email'] ) ? $raw['email'] : '' ),
		'company' => mb_substr( sanitize_text_field( isset( $raw['company'] ) ? $raw['company'] : '' ), 0, 120 ),
		'country' => mb_substr( sanitize_text_field( isset( $raw['country'] ) ? $raw['country'] : '' ), 0, 80 ),
		'message' => sanitize_textarea_field( isset( $raw['message'] ) ? $raw['message'] : '' ),
	);

	if ( '' === $clean['name'] || mb_strlen( $clean['name'] ) < 2 ) {
		$errors['name'] = $strings['name'];
	}

	/*
	 * Lenient on formatting - people write numbers all sorts of ways, and buyers
	 * write from any country - but the digit count has to look like a real phone
	 * number: at most 15 in the world, after a leading 00.
	 */
	$digits = preg_replace( '/^00/', '', preg_replace( '/\D/', '', $clean['phone'] ) );

	if ( '' === $clean['phone']
		|| preg_match( '#[^0-9 +\-()./]#', $clean['phone'] )
		|| strlen( $digits ) < 7
		|| strlen( $digits ) > 15
	) {
		$errors['phone'] = $strings['phone'];
	}

	// Optional, but it has to be valid if they bothered to type one.
	if ( '' !== (string) ( isset( $raw['email'] ) ? trim( $raw['email'] ) : '' ) && ! is_email( $clean['email'] ) ) {
		$errors['email'] = $strings['email'];
	}

	if ( '' === $clean['message'] || mb_strlen( $clean['message'] ) < 2 ) {
		$errors['message'] = $strings['message'];
	}

	if ( mb_strlen( $clean['message'] ) > 2000 ) {
		$clean['message'] = mb_substr( $clean['message'], 0, 2000 );
	}

	return array(
		'errors' => $errors,
		'clean'  => $clean,
	);
}

/**
 * A key identifying this visitor well enough for a short-lived transient.
 *
 * Used for the rate limit and for handing validation errors back across the
 * redirect, which is why the submitted values never travel in the URL.
 *
 * @return string
 */
function dream_contact_visitor_key() {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

	return md5( $ip . '|' . $agent );
}

/**
 * Whether this visitor has submitted too often.
 *
 * @return bool
 */
function dream_contact_rate_limited() {
	$key  = 'dream_contact_rl_' . dream_contact_visitor_key();
	$hits = (int) get_transient( $key );
	++$hits;

	set_transient( $key, $hits, DREAM_CONTACT_WINDOW );

	return $hits > DREAM_CONTACT_MAX_HITS;
}

/**
 * Store a submitted message.
 *
 * Runs before the email so a delivery failure cannot lose the message.
 *
 * @param array $clean Validated field values.
 * @return int Post ID, or 0 on failure.
 */
function dream_contact_store( $clean ) {
	$post_id = wp_insert_post(
		array(
			'post_type'    => DREAM_CONTACT_CPT,
			'post_status'  => 'private',
			'post_title'   => $clean['name'],
			'post_content' => $clean['message'],
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		return 0;
	}

	update_post_meta( $post_id, '_dream_phone', $clean['phone'] );
	update_post_meta( $post_id, '_dream_email', $clean['email'] );
	update_post_meta( $post_id, '_dream_company', $clean['company'] );
	update_post_meta( $post_id, '_dream_country', $clean['country'] );

	return (int) $post_id;
}

/**
 * URL of the page that holds the contact form.
 *
 * @return string
 */
function dream_contact_url() {
	$contact = get_page_by_path( 'contact' );

	return $contact ? (string) get_permalink( $contact ) : home_url( '/' );
}

/**
 * Where contact form messages are sent.
 *
 * @return string The Customizer's recipient, or the WordPress admin email.
 */
function dream_contact_recipient() {
	$to = dream_option( 'form_email' );

	return is_email( $to ) ? $to : (string) get_option( 'admin_email' );
}

/**
 * Email a submitted message to the configured recipient.
 *
 * @param array $clean Validated field values.
 * @return bool Whether wp_mail() accepted it.
 */
function dream_contact_notify( $clean ) {
	$lines = array(
		sprintf( '%s: %s', __( 'Name', 'dream' ), $clean['name'] ),
		sprintf( '%s: %s', __( 'Phone Number', 'dream' ), $clean['phone'] ),
		sprintf( '%s: %s', __( 'Email Address', 'dream' ), '' !== $clean['email'] ? $clean['email'] : '-' ),
		sprintf( '%s: %s', __( 'Company', 'dream' ), '' !== $clean['company'] ? $clean['company'] : '-' ),
		sprintf( '%s: %s', __( 'Country', 'dream' ), '' !== $clean['country'] ? $clean['country'] : '-' ),
		'',
		sprintf( '%s:', __( 'Message', 'dream' ) ),
		$clean['message'],
	);

	$headers = array();

	// Replying to the notification should reach the customer.
	if ( '' !== $clean['email'] ) {
		$headers[] = sprintf( 'Reply-To: %s <%s>', $clean['name'], $clean['email'] );
	}

	return wp_mail(
		dream_contact_recipient(),
		/* translators: %s: site name. */
		sprintf( __( 'New contact message - %s', 'dream' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		implode( "\n", $lines ),
		$headers
	);
}

/**
 * Handle a contact form submission.
 *
 * @return void
 */
function dream_contact_submit() {
	$is_ajax  = isset( $_POST['dream_ajax'] ) && '1' === $_POST['dream_ajax']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked immediately below.
	$redirect = wp_get_referer();

	// Reply in the language of the page the form was on.
	$locale = isset( $_POST['dream_locale'] ) ? sanitize_text_field( wp_unslash( $_POST['dream_locale'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- only picks a language; the nonce is checked below.
	if ( in_array( $locale, get_available_languages(), true ) ) {
		switch_to_locale( $locale );
	}
	$strings = dream_contact_strings();

	if ( ! $redirect ) {
		$redirect = dream_contact_url();
	}

	/**
	 * Finish the request the way the caller expects.
	 *
	 * @param bool   $ok      Whether the submission succeeded.
	 * @param string $message Status message.
	 * @param array  $errors  Field errors.
	 * @param array  $values  Submitted values, echoed back on failure.
	 */
	$respond = static function ( $ok, $message, $errors = array(), $values = array() ) use ( $is_ajax, $redirect ) {
		if ( $is_ajax ) {
			$payload = array(
				'message' => $message,
				'errors'  => $errors,
			);

			if ( $ok ) {
				wp_send_json_success( $payload );
			}

			wp_send_json_error( $payload );
		}

		if ( $ok ) {
			// The quote has been asked for, so the form comes back empty.
			$redirect = remove_query_arg( 'quote', $redirect );
		} else {
			// Values ride in a transient, never in the URL.
			set_transient(
				'dream_contact_err_' . dream_contact_visitor_key(),
				array(
					'errors' => $errors,
					'values' => $values,
					'notice' => $message,
				),
				MINUTE_IN_SECONDS
			);
		}

		wp_safe_redirect(
			add_query_arg( 'dream_contact', $ok ? 'sent' : 'error', $redirect ) . '#contact-form'
		);
		exit;
	};

	if ( ! isset( $_POST['dream_contact_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dream_contact_nonce'] ) ), DREAM_CONTACT_ACTION )
	) {
		$respond( false, $strings['error'] );
	}

	/*
	 * Handed over raw on purpose: dream_contact_validate() is the single
	 * place every field is sanitised, so the two request paths cannot end up
	 * cleaning input differently. It runs before the spam checks so that a person
	 * they stop by mistake gets their text back.
	 */
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitised inside dream_contact_validate().
	$result = dream_contact_validate(
		array(
			'name'    => isset( $_POST['dream_name'] ) ? wp_unslash( $_POST['dream_name'] ) : '',
			'phone'   => isset( $_POST['dream_phone'] ) ? wp_unslash( $_POST['dream_phone'] ) : '',
			'email'   => isset( $_POST['dream_email'] ) ? wp_unslash( $_POST['dream_email'] ) : '',
			'company' => isset( $_POST['dream_company'] ) ? wp_unslash( $_POST['dream_company'] ) : '',
			'country' => isset( $_POST['dream_country'] ) ? wp_unslash( $_POST['dream_country'] ) : '',
			'message' => isset( $_POST['dream_message'] ) ? wp_unslash( $_POST['dream_message'] ) : '',
		)
	);
	// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	// Honeypot: a real visitor never sees this field, so anything in it is a bot.
	$honeypot = isset( $_POST['dream_website'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dream_website'] ) ) ) : '';

	// Signed timestamp: forms filled in implausibly fast are not being typed.
	$stamp = isset( $_POST['dream_ts'] ) ? (int) $_POST['dream_ts'] : 0;
	$sig   = isset( $_POST['dream_tsh'] ) ? sanitize_text_field( wp_unslash( $_POST['dream_tsh'] ) ) : '';
	$fresh = $stamp > 0 && hash_equals( wp_hash( (string) $stamp ), $sig );

	if ( '' !== $honeypot || ! $fresh || ( time() - $stamp ) < DREAM_CONTACT_MIN_TIME ) {
		// Say as little as possible to a bot; a person retrying will succeed.
		$respond( false, $strings['error'], array(), $result['clean'] );
	}

	if ( dream_contact_rate_limited() ) {
		$respond( false, $strings['error'], array(), $result['clean'] );
	}

	if ( ! empty( $result['errors'] ) ) {
		$respond( false, $strings['error'], $result['errors'], $result['clean'] );
	}

	// Store first, notify second.
	$stored = dream_contact_store( $result['clean'] );

	// The notification is for the shop, so it goes out in the site's language.
	restore_previous_locale();
	dream_contact_notify( $result['clean'] );

	if ( ! $stored ) {
		$respond( false, $strings['error'], array(), $result['clean'] );
	}

	$respond( true, $strings['success'] );
}
add_action( 'admin_post_' . DREAM_CONTACT_ACTION, 'dream_contact_submit' );
add_action( 'admin_post_nopriv_' . DREAM_CONTACT_ACTION, 'dream_contact_submit' );

/**
 * Anything handed back from a failed non-JavaScript submission.
 *
 * Read once and discarded, so a refresh does not resurrect an old error.
 *
 * @return array{errors:array,values:array,notice:string}
 */
function dream_contact_feedback() {
	$empty = array(
		'errors' => array(),
		'values' => array(),
		'notice' => '',
	);

	$key   = 'dream_contact_err_' . dream_contact_visitor_key();
	$saved = get_transient( $key );

	if ( ! is_array( $saved ) ) {
		return $empty;
	}

	delete_transient( $key );

	return wp_parse_args( $saved, $empty );
}

/**
 * Give the contact script its endpoint and its wording.
 *
 * The script carries no English of its own, so /ar/contact/ shows Arabic.
 *
 * @return void
 */
function dream_localize_contact_script() {
	if ( ! wp_script_is( 'dream-main', 'enqueued' ) ) {
		return;
	}

	wp_localize_script(
		'dream-main',
		'dreamContact',
		array(
			'endpoint' => admin_url( 'admin-post.php' ),
			'action'   => DREAM_CONTACT_ACTION,
			'i18n'     => dream_contact_strings(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'dream_localize_contact_script', 20 );
