<?php
/**
 * About: what matters to the brand, in three cards.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_heading = dream_content( 'about_values', 'heading' );
$dream_items   = array_filter(
	array(
		'item_1' => 'toothbrush',
		'item_2' => 'family',
		'item_3' => 'pyramids',
	),
	static function ( $item ) {
		return '' !== dream_content( 'about_values', $item . '_title' );
	},
	ARRAY_FILTER_USE_KEY
);

if ( ! $dream_items ) {
	return;
}
?>
<section class="dream-section dream-section--alt">
	<div class="dream-container">
		<?php if ( '' !== $dream_heading ) : ?>
			<div class="dream-section__head">
				<h2><?php echo esc_html( $dream_heading ); ?></h2>
			</div>
		<?php endif; ?>

		<ul class="dream-values">
			<?php foreach ( $dream_items as $dream_item => $dream_icon_name ) : ?>
				<li class="dream-value" data-reveal>
					<span class="dream-value__icon"><?php echo wp_kses( dream_icon( $dream_icon_name ), dream_kses_svg() ); ?></span>
					<h3 class="dream-value__title"><?php echo esc_html( dream_content( 'about_values', $dream_item . '_title' ) ); ?></h3>
					<?php if ( '' !== dream_content( 'about_values', $dream_item . '_text' ) ) : ?>
						<p class="dream-value__text"><?php echo esc_html( dream_content( 'about_values', $dream_item . '_text' ) ); ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
