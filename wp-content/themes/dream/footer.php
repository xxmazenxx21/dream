<?php
/**
 * Site footer.
 *
 * Contact details and social links come from the Customizer
 * (Appearance > Customize > Contact & Social) and hide themselves when empty,
 * so the client can fill them in later without touching code.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;
?>
</div><!-- #content -->

<footer id="colophon" class="dream-footer">
	<div class="dream-container">

		<div class="dream-footer__top">

			<div class="dream-footer__brand-col">
				<?php
				dream_logo(
					array(
						'class'     => 'dream-footer__brand',
						'placement' => 'footer',
					)
				);
				?>
				<?php // Settings > General > Tagline; real text, so it translates. ?>
				<?php if ( '' !== get_bloginfo( 'description' ) ) : ?>
					<p class="dream-footer__tagline"><?php bloginfo( 'description' ); ?></p>
				<?php endif; ?>
				<?php dream_social_links(); ?>
			</div>

			<?php if ( has_nav_menu( 'footer-quick' ) ) : ?>
				<nav aria-label="<?php esc_attr_e( 'Quick links', 'dream' ); ?>">
					<h2 class="dream-footer__title"><?php esc_html_e( 'Quick Links', 'dream' ); ?></h2>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer-quick',
							'container'      => false,
							'menu_class'     => 'menu',
							'depth'          => 1,
							'fallback_cb'    => false,
						)
					);
					?>
				</nav>
			<?php endif; ?>

			<?php if ( dream_has_contact_details() ) : ?>
				<div class="dream-footer__contact-col">
					<h2 class="dream-footer__title"><?php esc_html_e( 'Contact Us', 'dream' ); ?></h2>
					<?php dream_contact_list(); ?>
				</div>
			<?php endif; ?>

		</div>

		<div class="dream-footer__bottom">
			<p>
				<?php
				printf(
					/* translators: 1: current year, 2: site name. */
					esc_html__( '&copy; %1$s %2$s. All rights reserved.', 'dream' ),
					esc_html( wp_date( 'Y' ) ),
					esc_html( get_bloginfo( 'name' ) )
				);
				?>
			</p>
		</div>

	</div>
</footer>

<?php dream_whatsapp_button(); ?>

<?php wp_footer(); ?>
</body>
</html>
