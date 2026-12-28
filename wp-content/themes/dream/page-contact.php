<?php
/**
 * Template Name: Contact
 *
 * A compact hero, then the form beside the contact details. The address, email
 * and phone come from the same Contact & Social settings the footer uses, so
 * there is one source for them.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/page-hero',
	null,
	array(
		'title'   => get_the_title(),
		'variant' => 'gradient',
	)
);
?>

<main id="main" class="site-main dream-contact">
	<div class="dream-container dream-section">
		<div class="dream-contact__grid">
			<?php
			get_template_part( 'template-parts/contact/form' );
			get_template_part( 'template-parts/contact/info' );
			?>
		</div>
	</div>
</main>

<?php
get_footer();
