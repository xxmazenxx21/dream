<?php
/**
 * Home page.
 *
 * Each section is a part in template-parts/home/ and hides itself when it has
 * nothing to show. Its text, images and links are described in
 * dream_content_config() and edited in Appearance > Customize.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main" class="site-main dream-home">
	<?php
	get_template_part( 'template-parts/home/hero' );
	get_template_part( 'template-parts/home/features' );
	get_template_part( 'template-parts/home/categories' );
	get_template_part( 'template-parts/home/featured' );
	get_template_part( 'template-parts/home/spotlight' );
	get_template_part( 'template-parts/home/export' );
	?>
</main>

<?php
get_footer();
