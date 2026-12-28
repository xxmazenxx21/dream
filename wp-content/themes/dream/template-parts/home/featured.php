<?php
/**
 * Home: up to four featured products, or the newest when none is featured.
 *
 * Printed by WooCommerce's own loop, so the cards are the shop's cards.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_heading = dream_content( 'featured', 'heading' );

if ( '' === $dream_heading || ! function_exists( 'wc_get_products' ) ) {
	return;
}

$dream_product_ids = dream_home_product_ids( 4 );

if ( ! $dream_product_ids ) {
	// Even an empty section takes up room, so visitors get none at all.
	if ( current_user_can( 'edit_posts' ) ) {
		get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Featured products', 'dream' ) ) );
	}
	return;
}

$dream_link_label = dream_content( 'featured', 'link_label' );
$dream_link_url   = dream_content_page_url( 'featured', 'link_page' );
?>
<section class="dream-section dream-section--surface">
	<div class="dream-container">
		<div class="dream-section__bar">
			<h2><?php echo esc_html( $dream_heading ); ?></h2>
			<?php if ( '' !== $dream_link_label && '' !== $dream_link_url ) : ?>
				<a class="dream-link" href="<?php echo esc_url( $dream_link_url ); ?>">
					<?php echo esc_html( $dream_link_label ); ?>
					<?php echo wp_kses( dream_icon( 'arrow' ), dream_kses_svg() ); ?>
				</a>
			<?php endif; ?>
		</div>

		<?php
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce's own templates; the IDs are integers.
		echo do_shortcode( sprintf( '[products ids="%s" orderby="post__in" columns="4"]', implode( ',', $dream_product_ids ) ) );
		?>
	</div>
</section>
