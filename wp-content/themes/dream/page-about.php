<?php
/**
 * Template Name: About
 *
 * The About page. Named page-about.php so it also applies automatically to the
 * page with the slug "about"; the Template Name header means it keeps working
 * if that slug ever changes.
 *
 * A shell: each placeholder marks a section to be built at the design stage.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/page-hero' );
?>

<main id="main" class="site-main dream-about">
	<?php
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Our story', 'dream' ) ) );
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Our values', 'dream' ) ) );
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Call to action', 'dream' ) ) );
	?>
</main>

<?php
get_footer();
