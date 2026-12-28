<?php
/**
 * Contact form.
 *
 * Posts to admin-post.php so it works with JavaScript off; the front-end
 * script intercepts the same form and posts it with fetch. Both paths run the
 * identical handler, so validation and spam checks cannot diverge.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

// Anything handed back from a failed submission without JavaScript.
$dream_feedback = dream_contact_feedback();
$dream_errors   = $dream_feedback['errors'];
$dream_values   = $dream_feedback['values'];

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag; it changes nothing.
$dream_status = isset( $_GET['dream_contact'] ) ? sanitize_key( wp_unslash( $_GET['dream_contact'] ) ) : '';

$dream_notice = '';
$dream_tone   = '';

if ( 'sent' === $dream_status ) {
	$dream_notice = dream_contact_strings()['success'];
	$dream_tone   = 'success';
} elseif ( 'error' === $dream_status ) {
	$dream_notice = '' !== $dream_feedback['notice'] ? $dream_feedback['notice'] : dream_contact_strings()['error'];
	$dream_tone   = 'error';
}

// Opened from a product's quote button. Anything the visitor has already
// submitted wins, even an emptied message.
if ( ! isset( $dream_values['message'] ) && 'sent' !== $dream_status && function_exists( 'dream_quote_message' ) ) {
	$dream_values['message'] = dream_quote_message();
}

/**
 * The value a field starts with: what was submitted before, or the quote.
 *
 * @param string $key Field key.
 * @return string
 */
$dream_value = static function ( $key ) use ( $dream_values ) {
	return isset( $dream_values[ $key ] ) ? (string) $dream_values[ $key ] : '';
};

$dream_stamp = time();
?>
<section class="dream-contact__form-col" data-reveal>
	<?php if ( '' !== dream_content( 'contact_form', 'heading' ) ) : ?>
		<h2 class="dream-contact__heading"><?php echo esc_html( dream_content( 'contact_form', 'heading' ) ); ?></h2>
	<?php endif; ?>

	<div
		class="dream-contact__status<?php echo '' !== $dream_tone ? ' is-' . esc_attr( $dream_tone ) : ''; ?>"
		data-contact-status
		role="status"
		aria-live="polite"
		tabindex="-1"
	><?php echo esc_html( $dream_notice ); ?></div>

	<form
		class="dream-form"
		id="contact-form"
		method="post"
		action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
		data-contact-form
		novalidate
	>
		<input type="hidden" name="action" value="<?php echo esc_attr( DREAM_CONTACT_ACTION ); ?>">
		<?php wp_nonce_field( DREAM_CONTACT_ACTION, 'dream_contact_nonce' ); ?>

		<?php // admin-post.php has no language in its URL, so the page's own is sent along. ?>
		<input type="hidden" name="dream_locale" value="<?php echo esc_attr( dream_current_locale() ); ?>">

		<?php // Signed so the minimum-time check cannot simply be back-dated. ?>
		<input type="hidden" name="dream_ts" value="<?php echo esc_attr( (string) $dream_stamp ); ?>">
		<input type="hidden" name="dream_tsh" value="<?php echo esc_attr( wp_hash( (string) $dream_stamp ) ); ?>">

		<?php // Honeypot: hidden from people, irresistible to bots. ?>
		<div class="dream-form__trap" aria-hidden="true">
			<label for="dream-website"><?php esc_html_e( 'Website', 'dream' ); ?></label>
			<input type="text" id="dream-website" name="dream_website" tabindex="-1" autocomplete="off" value="">
		</div>

		<div class="dream-field">
			<label class="dream-label" for="dream-name">
				<?php esc_html_e( 'Name', 'dream' ); ?>
				<span class="dream-field__required" aria-hidden="true">*</span>
			</label>
			<input
				type="text"
				id="dream-name"
				name="dream_name"
				autocomplete="name"
				required
				value="<?php echo esc_attr( $dream_value( 'name' ) ); ?>"
				<?php echo isset( $dream_errors['name'] ) ? 'aria-invalid="true"' : ''; ?>
				aria-describedby="dream-name-error"
			>
			<p class="dream-field__error" id="dream-name-error" data-error-for="name">
				<?php echo isset( $dream_errors['name'] ) ? esc_html( $dream_errors['name'] ) : ''; ?>
			</p>
		</div>

		<div class="dream-field">
			<label class="dream-label" for="dream-phone">
				<?php esc_html_e( 'Phone Number', 'dream' ); ?>
				<span class="dream-field__required" aria-hidden="true">*</span>
			</label>
			<?php // Always left-to-right: a phone number is not mirrored text. ?>
			<input
				type="tel"
				id="dream-phone"
				name="dream_phone"
				inputmode="tel"
				autocomplete="tel"
				dir="ltr"
				required
				value="<?php echo esc_attr( $dream_value( 'phone' ) ); ?>"
				<?php echo isset( $dream_errors['phone'] ) ? 'aria-invalid="true"' : ''; ?>
				aria-describedby="dream-phone-error"
			>
			<p class="dream-field__error" id="dream-phone-error" data-error-for="phone">
				<?php echo isset( $dream_errors['phone'] ) ? esc_html( $dream_errors['phone'] ) : ''; ?>
			</p>
		</div>

		<div class="dream-field">
			<label class="dream-label" for="dream-email">
				<?php esc_html_e( 'Email Address', 'dream' ); ?>
			</label>
			<input
				type="email"
				id="dream-email"
				name="dream_email"
				inputmode="email"
				autocomplete="email"
				dir="ltr"
				value="<?php echo esc_attr( $dream_value( 'email' ) ); ?>"
				<?php echo isset( $dream_errors['email'] ) ? 'aria-invalid="true"' : ''; ?>
				aria-describedby="dream-email-error"
			>
			<p class="dream-field__error" id="dream-email-error" data-error-for="email">
				<?php echo isset( $dream_errors['email'] ) ? esc_html( $dream_errors['email'] ) : ''; ?>
			</p>
		</div>

		<div class="dream-field">
			<label class="dream-label" for="dream-company"><?php esc_html_e( 'Company', 'dream' ); ?></label>
			<input
				type="text"
				id="dream-company"
				name="dream_company"
				autocomplete="organization"
				maxlength="120"
				value="<?php echo esc_attr( $dream_value( 'company' ) ); ?>"
			>
		</div>

		<div class="dream-field">
			<label class="dream-label" for="dream-country"><?php esc_html_e( 'Country', 'dream' ); ?></label>
			<input
				type="text"
				id="dream-country"
				name="dream_country"
				autocomplete="country-name"
				maxlength="80"
				value="<?php echo esc_attr( $dream_value( 'country' ) ); ?>"
			>
		</div>

		<div class="dream-field">
			<label class="dream-label" for="dream-message">
				<?php esc_html_e( 'Message', 'dream' ); ?>
				<span class="dream-field__required" aria-hidden="true">*</span>
			</label>
			<textarea
				id="dream-message"
				name="dream_message"
				rows="6"
				maxlength="2000"
				required
				<?php echo isset( $dream_errors['message'] ) ? 'aria-invalid="true"' : ''; ?>
				aria-describedby="dream-message-error"
			><?php echo esc_textarea( $dream_value( 'message' ) ); ?></textarea>
			<p class="dream-field__error" id="dream-message-error" data-error-for="message">
				<?php echo isset( $dream_errors['message'] ) ? esc_html( $dream_errors['message'] ) : ''; ?>
			</p>
		</div>

		<button type="submit" class="dream-btn dream-btn--lg dream-form__submit">
			<?php esc_html_e( 'Send message', 'dream' ); ?>
		</button>
	</form>
</section>
