<?php
/**
 * Template Name: About
 *
 * The About page. Named page-about.php so it also applies automatically to the
 * page with the slug "about"; the Template Name header means it keeps working
 * if that slug ever changes.
 *
 * Its text, images and links are described in dream_content_config() and edited
 * in Appearance > Customize. Each section hides itself when it is empty.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main" class="site-main dream-about">
	<?php
	dream_page_banner( 'about_banner', 'about', 'light' );
	get_template_part( 'template-parts/about/story' );
	get_template_part( 'template-parts/about/values' );
	get_template_part( 'template-parts/home/export' );
	?>
</main>

<?php
get_footer();
