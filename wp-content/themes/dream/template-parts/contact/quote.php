<?php
/**
 * Contact: what to write for a quick answer to a quote request.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_heading = dream_content( 'contact_quote', 'heading' );
$dream_points  = array_filter(
	array(
		dream_content( 'contact_quote', 'point_1' ),
		dream_content( 'contact_quote', 'point_2' ),
		dream_content( 'contact_quote', 'point_3' ),
		dream_content( 'contact_quote', 'point_4' ),
	),
	'strlen'
);

if ( '' === $dream_heading || ! $dream_points ) {
	return;
}
?>
<section class="dream-info-card dream-quote-card" data-reveal>
	<?php
	// The heading below says what the card is for, so the image stays silent.
	dream_content_image(
		'contact_quote',
		'image',
		array(
			'size'  => 'full',
			'sizes' => '(min-width: 80rem) 487px, (min-width: 64rem) calc(42vw - 3rem), calc(100vw - 2rem)',
			'class' => 'dream-quote-card__img',
			'alt'   => '',
		)
	);
	?>
	<div class="dream-quote-card__body">
		<h2 class="dream-info-card__title"><?php echo esc_html( $dream_heading ); ?></h2>
		<ul class="dream-checks">
			<?php foreach ( $dream_points as $dream_point ) : ?>
				<li>
					<?php echo wp_kses( dream_icon( 'check' ), dream_kses_svg() ); ?>
					<span><?php echo esc_html( $dream_point ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
