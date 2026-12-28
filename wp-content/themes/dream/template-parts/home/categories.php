<?php
/**
 * Home: two category cards. Each card is one link.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_heading = dream_content( 'categories', 'heading' );
$dream_cards   = array_filter(
	array( 'card_1', 'card_2' ),
	static function ( $card ) {
		return '' !== dream_content( 'categories', $card . '_title' ) && '' !== dream_content_category_url( 'categories', $card . '_category' );
	}
);

if ( ! $dream_cards ) {
	return;
}
?>
<section class="dream-section">
	<div class="dream-container">
		<?php if ( '' !== $dream_heading ) : ?>
			<div class="dream-section__head">
				<h2><?php echo esc_html( $dream_heading ); ?></h2>
			</div>
		<?php endif; ?>

		<div class="dream-cats" data-reveal="items">
			<?php foreach ( array_values( $dream_cards ) as $dream_index => $dream_card ) : ?>
				<a class="dream-cat" href="<?php echo esc_url( dream_content_category_url( 'categories', $dream_card . '_category' ) ); ?>" data-reveal-item style="--reveal-delay:<?php echo (int) ( $dream_index * 80 ); ?>ms">
					<span class="dream-cat__media">
						<?php
						// The title below names the card, so the image stays silent.
						dream_content_image(
							'categories',
							$dream_card . '_image',
							array(
								'size'  => 'full',
								'sizes' => '(min-width: 90rem) 672px, (min-width: 48rem) calc(50vw - 3rem), calc(100vw - 2rem)',
								'alt'   => '',
							)
						);
						?>
					</span>
					<div class="dream-cat__body">
						<h3 class="dream-cat__title">
							<?php echo esc_html( dream_content( 'categories', $dream_card . '_title' ) ); ?>
							<?php echo wp_kses( dream_icon( 'arrow' ), dream_kses_svg() ); ?>
						</h3>
						<?php if ( '' !== dream_content( 'categories', $dream_card . '_text' ) ) : ?>
							<p class="dream-cat__text"><?php echo esc_html( dream_content( 'categories', $dream_card . '_text' ) ); ?></p>
						<?php endif; ?>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
