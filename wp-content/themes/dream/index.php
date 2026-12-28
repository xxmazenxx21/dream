<?php
/**
 * Main template - fallback for every query without a more specific template.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();

$dream_title = '';
if ( is_home() && ! is_front_page() ) {
	$dream_title = single_post_title( '', false );
} elseif ( is_archive() ) {
	$dream_title = wp_strip_all_tags( get_the_archive_title() );
} elseif ( is_search() ) {
	$dream_title = sprintf(
		/* translators: %s: search query. */
		__( 'Search results for: %s', 'dream' ),
		get_search_query()
	);
}

if ( '' !== $dream_title ) {
	get_template_part( 'template-parts/page-hero', null, array( 'title' => $dream_title ) );
}
?>

<main id="main" class="site-main">
	<div class="dream-container dream-section">

		<?php if ( have_posts() ) : ?>

			<div class="dream-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', get_post_type() );
				endwhile;
				?>
			</div>

			<?php
			the_posts_pagination(
				array(
					'prev_text' => esc_html__( 'Previous', 'dream' ),
					'next_text' => esc_html__( 'Next', 'dream' ),
				)
			);
			?>

		<?php else : ?>

			<?php get_template_part( 'template-parts/content', 'none' ); ?>

		<?php endif; ?>

	</div>
</main>

<?php
get_footer();
