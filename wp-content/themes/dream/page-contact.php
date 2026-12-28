<?php
/**
 * Template Name: Contact
 *
 * The banner, then the form beside the contact details and the quote card. The
 * address, email and phone come from the same Contact & Social settings the
 * footer uses, so there is one source for them.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main" class="site-main dream-contact">
	<?php dream_page_banner( 'contact_banner', 'contact', 'light' ); ?>

	<div class="dream-container dream-section">
		<div class="dream-contact__grid">
			<?php get_template_part( 'template-parts/contact/form' ); ?>

			<div class="dream-contact__side">
				<?php
				get_template_part( 'template-parts/contact/info' );
				get_template_part( 'template-parts/contact/quote' );
				?>
			</div>
		</div>
	</div>
</main>

<?php
get_footer();
