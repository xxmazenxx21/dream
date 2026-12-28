<?php
/**
 * Plugin Name:  Dream Local Mail
 * Description:  Routes all outgoing WordPress mail to Mailpit. Runs ONLY when
 *               WP_ENVIRONMENT_TYPE is "local", so it is inert in production.
 * Author:       Dream
 * Version:      1.0.0
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hard guard: anything below this line must never execute outside local dev.
 * wp_get_environment_type() reads WP_ENVIRONMENT_TYPE, which docker-compose.yml
 * defines as "local". On Hostinger the constant is absent and defaults to
 * "production", so this file short-circuits here.
 */
if ( 'local' !== wp_get_environment_type() ) {
	return;
}

defined( 'DREAM_MAIL_HOST' ) || define( 'DREAM_MAIL_HOST', 'mailpit' );
defined( 'DREAM_MAIL_PORT' ) || define( 'DREAM_MAIL_PORT', 1025 );
defined( 'DREAM_MAIL_FROM' ) || define( 'DREAM_MAIL_FROM', 'no-reply@dream.test' );
defined( 'DREAM_MAIL_FROM_NAME' ) || define( 'DREAM_MAIL_FROM_NAME', 'Dream (local)' );

/**
 * Point PHPMailer at the Mailpit SMTP service.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer instance, by reference.
 * @return void
 */
function dream_local_mail_phpmailer( $phpmailer ) {
	$phpmailer->isSMTP();
	$phpmailer->Host       = DREAM_MAIL_HOST;
	$phpmailer->Port       = DREAM_MAIL_PORT;
	$phpmailer->SMTPAuth   = false;
	$phpmailer->SMTPSecure = '';
	$phpmailer->SMTPAutoTLS = false;
}
add_action( 'phpmailer_init', 'dream_local_mail_phpmailer' );

/**
 * Use a consistent local sender so Mailpit groups messages predictably.
 *
 * @return string
 */
function dream_local_mail_from() {
	return DREAM_MAIL_FROM;
}
add_filter( 'wp_mail_from', 'dream_local_mail_from', 99 );

/**
 * Sender name for local mail.
 *
 * @return string
 */
function dream_local_mail_from_name() {
	return DREAM_MAIL_FROM_NAME;
}
add_filter( 'wp_mail_from_name', 'dream_local_mail_from_name', 99 );
