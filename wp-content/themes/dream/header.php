<?php
/**
 * Site header.
 *
 * Both lang and dir come from language_attributes(), so Arabic pages get
 * dir="rtl" automatically and the whole header mirrors through logical CSS.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'dream' ); ?></a>

<?php // Scrolls out of view, which is how the header knows to raise its shadow. ?>
<div class="dream-header-sentinel" data-header-sentinel aria-hidden="true"></div>

<header id="masthead" class="dream-header" data-header>
	<div class="dream-container dream-header__inner">

		<?php dream_logo(); ?>

		<nav class="dream-nav" aria-label="<?php esc_attr_e( 'Primary', 'dream' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'depth'          => 2,
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>

		<div class="dream-header__actions">
			<?php
			echo wp_kses( dream_language_switcher(), dream_kses_switcher() );
			dream_cart_button();
			?>

			<button
				type="button"
				class="dream-burger"
				data-offcanvas-open
				aria-controls="dream-offcanvas"
				aria-expanded="false"
			>
				<?php echo wp_kses( dream_icon( 'menu' ), dream_kses_svg() ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Open menu', 'dream' ); ?></span>
			</button>
		</div>

	</div>
</header>

<?php get_template_part( 'template-parts/nav/offcanvas' ); ?>

<div id="content" class="site-content">
