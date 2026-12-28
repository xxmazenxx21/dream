<?php
/**
 * Shown when a loop returns no results.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="no-results dream-container--prose">
	<h2><?php esc_html_e( 'Nothing found', 'dream' ); ?></h2>
	<p><?php esc_html_e( 'No content matched your request.', 'dream' ); ?></p>
	<?php
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		get_template_part( 'template-parts/products/search' );
	}
	?>
</section>
