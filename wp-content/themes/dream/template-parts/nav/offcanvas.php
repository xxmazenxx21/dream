<?php
/**
 * Mobile off-canvas menu.
 *
 * Behaviour (focus trap, Esc, scroll lock, inert) lives in
 * src/js/modules/offcanvas.js. The panel slides in from the start edge, which
 * CSS flips for Arabic.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="dream-offcanvas__backdrop" data-offcanvas-backdrop></div>

<div
	id="dream-offcanvas"
	class="dream-offcanvas"
	data-offcanvas
	role="dialog"
	aria-modal="true"
	aria-label="<?php esc_attr_e( 'Site menu', 'dream' ); ?>"
	tabindex="-1"
>
	<div class="dream-offcanvas__head">
		<?php
		dream_logo(
			array(
				'class'     => 'dream-offcanvas__brand',
				'placement' => 'offcanvas',
			)
		);
		?>

		<button type="button" class="dream-offcanvas__close" data-offcanvas-close>
			<?php echo wp_kses( dream_icon( 'close' ), dream_kses_svg() ); ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Close menu', 'dream' ); ?></span>
		</button>
	</div>

	<div class="dream-offcanvas__body">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'menu',
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);
		?>
	</div>

	<div class="dream-offcanvas__foot">
		<?php echo wp_kses( dream_language_switcher(), dream_kses_switcher() ); ?>
	</div>
</div>
