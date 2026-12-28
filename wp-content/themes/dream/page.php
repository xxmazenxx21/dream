<?php
/**
 * Single page template.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Cart, checkout and account are tables and forms, not reading text.
$dream_is_store = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );

while ( have_posts() ) :
	the_post();

	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'title'  => get_the_title(),
			'crumbs' => true,
		)
	);
	?>

	<main id="main" class="site-main">
		<div class="dream-container<?php echo $dream_is_store ? '' : ' dream-container--prose'; ?> dream-section">
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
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
