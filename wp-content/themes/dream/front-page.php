<?php
/**
 * Home page.
 *
 * A shell: each call below marks a section to be built at the design stage.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main" class="site-main dream-home">
	<?php
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Hero', 'dream' ) ) );
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Categories', 'dream' ) ) );
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Featured products', 'dream' ) ) );
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Spotlight', 'dream' ) ) );
	get_template_part( 'template-parts/section-placeholder', null, array( 'label' => __( 'Call to action', 'dream' ) ) );
	?>
</main>

<?php
get_footer();
