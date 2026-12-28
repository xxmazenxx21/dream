<?php
/**
 * Home: spotlight, one product image beside three selling points.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_eyebrow = dream_content( 'spotlight', 'eyebrow' );
$dream_heading = dream_content( 'spotlight', 'heading' );
$dream_points  = array_filter(
	array(
		dream_content( 'spotlight', 'point_1' ),
		dream_content( 'spotlight', 'point_2' ),
		dream_content( 'spotlight', 'point_3' ),
	),
	'strlen'
);

if ( '' === $dream_heading && ! $dream_points ) {
	return;
}
?>
<section class="dream-section dream-spotlight">
	<div class="dream-container dream-spotlight__grid" data-reveal="items">
		<div class="dream-spotlight__media" data-reveal-item>
			<?php
			dream_content_image(
				'spotlight',
				'image',
				array(
					'size'  => 'full',
					'sizes' => '(min-width: 48rem) 240px, 176px',
				)
			);
			?>
		</div>

		<div class="dream-spotlight__text">
			<?php if ( '' !== $dream_eyebrow ) : ?>
				<span class="dream-section__eyebrow"><?php echo esc_html( $dream_eyebrow ); ?></span>
			<?php endif; ?>

			<?php if ( '' !== $dream_heading ) : ?>
				<h2><?php echo esc_html( $dream_heading ); ?></h2>
			<?php endif; ?>

			<?php if ( $dream_points ) : ?>
				<ul class="dream-spotlight__list">
					<?php foreach ( array_values( $dream_points ) as $dream_index => $dream_point ) : ?>
						<li data-reveal-item style="--reveal-delay:<?php echo (int) ( 180 + $dream_index * 80 ); ?>ms">
							<?php echo wp_kses( dream_icon( 'check' ), dream_kses_svg() ); ?>
							<span><?php echo esc_html( $dream_point ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</section>
