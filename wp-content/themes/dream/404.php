<?php
/**
 * 404 template.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/page-hero',
	null,
	array(
		'title' => __( 'Page not found', 'dream' ),
		'lead'  => __( 'The page you are looking for does not exist or has moved.', 'dream' ),
	)
);
?>

<main id="main" class="site-main">
	<div class="dream-container dream-container--prose dream-section">
		<?php
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			get_template_part( 'template-parts/products/search' );
		}
		?>

		<p class="dream-404__actions">
			<a class="dream-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back to home', 'dream' ); ?></a>
			<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
				<a class="dream-btn dream-btn--accent" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">
					<?php esc_html_e( 'View Products', 'dream' ); ?>
					<?php echo wp_kses( dream_icon( 'arrow' ), dream_kses_svg() ); ?>
				</a>
			<?php endif; ?>
		</p>
	</div>
</main>

<?php
get_footer();
