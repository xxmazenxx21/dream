<?php
/**
 * Contact information card.
 *
 * Reads the same Customizer settings the footer does, so each detail has one
 * source. Rows with nothing in them are skipped.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_phone  = dream_option( 'phone' );
$dream_email  = dream_option( 'email' );
$dream_social = dream_social_networks();
$dream_rows   = array_filter(
	array(
		array(
			'icon'  => 'pin',
			'label' => __( 'Address', 'dream' ),
			'value' => dream_option( 'address' ),
			'url'   => '',
		),
		array(
			'icon'  => 'mail',
			'label' => __( 'Email', 'dream' ),
			'value' => $dream_email,
			'url'   => 'mailto:' . $dream_email,
		),
		array(
			'icon'  => 'phone',
			'label' => __( 'Phone', 'dream' ),
			'value' => $dream_phone,
			'url'   => 'tel:' . preg_replace( '/[^0-9+]/', '', $dream_phone ),
		),
		array(
			'icon'  => 'whatsapp',
			'label' => __( 'WhatsApp', 'dream' ),
			'value' => '' !== dream_whatsapp_url() ? dream_whatsapp_number() : '',
			'url'   => dream_whatsapp_url(),
		),
	),
	static function ( $row ) {
		return '' !== $row['value'];
	}
);

if ( ! $dream_rows && ! $dream_social ) {
	return;
}
?>
<section class="dream-info-card" data-reveal>
	<?php if ( '' !== dream_content( 'contact_form', 'info_heading' ) ) : ?>
		<h2 class="dream-info-card__title"><?php echo esc_html( dream_content( 'contact_form', 'info_heading' ) ); ?></h2>
	<?php endif; ?>

	<ul class="dream-info-card__list">
		<?php foreach ( $dream_rows as $dream_row ) : ?>
			<li class="dream-info-row">
				<span class="dream-info-row__icon"><?php echo wp_kses( dream_icon( $dream_row['icon'] ), dream_kses_svg() ); ?></span>
				<span class="dream-info-row__body">
					<span class="dream-info-row__label"><?php echo esc_html( $dream_row['label'] ); ?></span>
					<?php if ( '' !== $dream_row['url'] ) : ?>
						<?php // <bdi> keeps the "+" in front of the number on Arabic pages. ?>
						<a class="dream-info-row__value" href="<?php echo esc_url( $dream_row['url'] ); ?>" rel="noopener"><bdi dir="ltr"><?php echo esc_html( $dream_row['value'] ); ?></bdi></a>
					<?php else : ?>
						<span class="dream-info-row__value"><?php echo esc_html( $dream_row['value'] ); ?></span>
					<?php endif; ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( $dream_social ) : ?>
		<div class="dream-info-card__social">
			<span class="dream-info-row__label"><?php esc_html_e( 'Follow us', 'dream' ); ?></span>
			<?php dream_social_links( 'dream-social dream-social--contact' ); ?>
		</div>
	<?php endif; ?>
</section>
