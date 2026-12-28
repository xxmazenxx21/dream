<?php
/**
 * Category filter pills.
 *
 * Real links to the category archives, so filtering works with JavaScript off
 * and every filtered view has its own URL. The sliding indicator is decorative
 * and added by src/js/modules/shop.js.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_shop_id = (int) wc_get_page_id( 'shop' );

// WooCommerce sorts these by the order set in Products > Categories.
$dream_terms = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		// "Uncategorized" is a fallback, not something to browse by.
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
);

if ( is_wp_error( $dream_terms ) || count( $dream_terms ) < 2 ) {
	return;
}

$dream_current = 0;
if ( is_product_taxonomy() ) {
	$dream_queried = get_queried_object();
	$dream_current = ( $dream_queried && isset( $dream_queried->term_id ) ) ? (int) $dream_queried->term_id : 0;
}
?>
<nav class="dream-pills" aria-label="<?php esc_attr_e( 'Filter by category', 'dream' ); ?>" data-pills>
	<ul class="dream-pills__list">
		<li>
			<a
				class="dream-pills__item<?php echo $dream_current ? '' : ' is-active'; ?>"
				href="<?php echo esc_url( $dream_shop_id ? get_permalink( $dream_shop_id ) : home_url( '/' ) ); ?>"
				<?php echo $dream_current ? '' : 'aria-current="page"'; ?>
			>
				<?php esc_html_e( 'All', 'dream' ); ?>
			</a>
		</li>

		<?php foreach ( $dream_terms as $dream_term ) : ?>
			<?php
			$dream_url = get_term_link( $dream_term );
			if ( is_wp_error( $dream_url ) ) {
				continue;
			}
			$dream_is_active = ( $dream_current === (int) $dream_term->term_id );
			?>
			<li>
				<a
					class="dream-pills__item<?php echo $dream_is_active ? ' is-active' : ''; ?>"
					href="<?php echo esc_url( $dream_url ); ?>"
					<?php echo $dream_is_active ? 'aria-current="page"' : ''; ?>
				>
					<?php echo esc_html( $dream_term->name ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
