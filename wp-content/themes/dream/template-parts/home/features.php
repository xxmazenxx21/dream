<?php
/**
 * Home: feature row, three icons with a short label each.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_items = array_filter(
	array( 'item_1', 'item_2', 'item_3' ),
	static function ( $item ) {
		return '' !== dream_content( 'features', $item . '_text' );
	}
);

if ( ! $dream_items ) {
	return;
}
?>
<section class="dream-features">
	<div class="dream-container">
		<ul class="dream-features__list" data-reveal="items">
			<?php foreach ( array_values( $dream_items ) as $dream_index => $dream_item ) : ?>
				<li class="dream-features__item">
					<?php if ( dream_content( 'features', $dream_item . '_image' ) ) : ?>
						<span class="dream-features__icon" data-reveal-item style="--reveal-delay:<?php echo (int) ( $dream_index * 80 ); ?>ms">
							<?php
							dream_content_image(
								'features',
								$dream_item . '_image',
								array(
									'size'  => 'thumbnail',
									'sizes' => '(min-width: 48rem) 64px, 48px',
									'alt'   => '',
								)
							);
							?>
						</span>
					<?php endif; ?>
					<span><?php echo esc_html( dream_content( 'features', $dream_item . '_text' ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
