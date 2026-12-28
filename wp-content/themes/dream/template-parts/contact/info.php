<?php
/**
 * Contact information card.
 *
 * Reads the same Customizer settings the footer does, so the address, email
 * and phone have one source. Rows with nothing in them are skipped.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_address = dream_option( 'address' );
$dream_email   = dream_option( 'email' );
$dream_phone   = dream_option( 'phone' );
$dream_social  = dream_social_networks();

if ( '' === $dream_address . $dream_email . $dream_phone && empty( $dream_social ) ) {
	return;
}

$dream_index = 0;
?>
<aside class="dream-contact__info" data-reveal>
	<div class="dream-info-card">
		<h2 class="dream-info-card__title"><?php esc_html_e( 'Contact information', 'dream' ); ?></h2>

		<ul class="dream-info-card__list">
			<?php if ( '' !== $dream_address ) : ?>
				<li class="dream-info-row" data-reveal data-reveal-index="<?php echo esc_attr( (string) $dream_index++ ); ?>">
					<span class="dream-info-row__icon"><?php echo wp_kses( dream_icon( 'pin' ), dream_kses_svg() ); ?></span>
					<span class="dream-info-row__body">
						<span class="dream-info-row__label"><?php esc_html_e( 'Address', 'dream' ); ?></span>
						<span class="dream-info-row__value"><?php echo esc_html( $dream_address ); ?></span>
					</span>
				</li>
			<?php endif; ?>

			<?php if ( '' !== $dream_email ) : ?>
				<li class="dream-info-row" data-reveal data-reveal-index="<?php echo esc_attr( (string) $dream_index++ ); ?>">
					<span class="dream-info-row__icon"><?php echo wp_kses( dream_icon( 'mail' ), dream_kses_svg() ); ?></span>
					<span class="dream-info-row__body">
						<span class="dream-info-row__label"><?php esc_html_e( 'Email', 'dream' ); ?></span>
						<a class="dream-info-row__value" href="mailto:<?php echo esc_attr( $dream_email ); ?>" dir="ltr">
							<?php echo esc_html( $dream_email ); ?>
						</a>
					</span>
				</li>
			<?php endif; ?>

			<?php if ( '' !== $dream_phone ) : ?>
				<li class="dream-info-row" data-reveal data-reveal-index="<?php echo esc_attr( (string) $dream_index++ ); ?>">
					<span class="dream-info-row__icon"><?php echo wp_kses( dream_icon( 'phone' ), dream_kses_svg() ); ?></span>
					<span class="dream-info-row__body">
						<span class="dream-info-row__label"><?php esc_html_e( 'Phone', 'dream' ); ?></span>
						<?php
						/*
						 * <bdi dir="ltr"> keeps the leading "+" at the front of
						 * the number on Arabic pages, where the surrounding
						 * paragraph direction would otherwise move it.
						 */
						?>
						<a class="dream-info-row__value" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $dream_phone ) ); ?>">
							<bdi dir="ltr"><?php echo esc_html( $dream_phone ); ?></bdi>
						</a>
					</span>
				</li>
			<?php endif; ?>
		</ul>

		<?php if ( ! empty( $dream_social ) ) : ?>
			<div class="dream-info-card__social" data-reveal data-reveal-index="<?php echo esc_attr( (string) $dream_index++ ); ?>">
				<span class="dream-info-row__label"><?php esc_html_e( 'Follow us', 'dream' ); ?></span>
				<?php dream_social_links( 'dream-social dream-social--contact' ); ?>
			</div>
		<?php endif; ?>
	</div>
</aside>
