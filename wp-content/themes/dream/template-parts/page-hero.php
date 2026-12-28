<?php
/**
 * Page hero.
 *
 * The standard page header across the site: title, optional eyebrow and lead.
 * WooCommerce archives use it too, via dream_wc_wrapper_start().
 *
 * @param array $args {
 *     @type string $title   Heading text. Defaults to the current post title.
 *     @type string $eyebrow Small label above the heading.
 *     @type string $lead    Short paragraph under the heading.
 *     @type bool   $center  Centre the block. Default true.
 *     @type bool   $crumbs  Show the parent-page breadcrumb. Default false.
 *     @type string $variant '' for the soft tint, 'gradient' for the dark
 *                           primary gradient with inverted text.
 * }
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_hero = wp_parse_args(
	isset( $args ) ? $args : array(),
	array(
		'title'   => get_the_title(),
		'eyebrow' => '',
		'lead'    => '',
		'center'  => true,
		'crumbs'  => false,
		'variant' => '',
	)
);
?>
<section class="dream-hero<?php echo $dream_hero['center'] ? ' dream-hero--center' : ''; ?><?php echo 'gradient' === $dream_hero['variant'] ? ' dream-hero--gradient' : ''; ?>" data-reveal>
	<div class="dream-container">
		<div class="dream-hero__inner">

			<?php if ( $dream_hero['crumbs'] ) : ?>
				<?php
				$dream_parent = wp_get_post_parent_id( get_the_ID() );
				if ( $dream_parent ) :
					?>
					<p class="dream-breadcrumb">
						<a href="<?php echo esc_url( get_permalink( $dream_parent ) ); ?>">
							<?php echo esc_html( get_the_title( $dream_parent ) ); ?>
						</a>
					</p>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( '' !== $dream_hero['eyebrow'] ) : ?>
				<span class="dream-section__eyebrow"><?php echo esc_html( $dream_hero['eyebrow'] ); ?></span>
			<?php endif; ?>

			<?php // Inside the loop TranslatePress wraps the title in a marker tag. Escaped, the marker becomes part of the text and the title is never translated. ?>
			<h1 class="dream-hero__title"><?php echo esc_html( wp_strip_all_tags( $dream_hero['title'] ) ); ?></h1>

			<?php if ( '' !== $dream_hero['lead'] ) : ?>
				<p class="dream-hero__lead"><?php echo esc_html( $dream_hero['lead'] ); ?></p>
			<?php endif; ?>

		</div>
	</div>
</section>
