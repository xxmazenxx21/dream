<?php
/**
 * Template Name: Policies
 *
 * One long-form document: the page's own content, written in the editor as core
 * blocks and set at a comfortable reading measure.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'title'   => get_the_title(),
			'variant' => 'gradient',
		)
	);
	?>

	<main id="main" class="site-main dream-policy">
		<div class="dream-container dream-section">
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'dream-policy__body' ); ?>>
				<div class="entry-content">
					<?php
					the_content();

					wp_link_pages(
						array(
							'before' => '<nav class="page-links">',
							'after'  => '</nav>',
						)
					);
					?>
				</div>
			</article>
		</div>
	</main>

	<?php
endwhile;

get_footer();
