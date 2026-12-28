<?php
/**
 * About: who the brand is, beside a photo of the range.
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_eyebrow    = dream_content( 'about_story', 'eyebrow' );
$dream_heading    = dream_content( 'about_story', 'heading' );
$dream_paragraphs = array_filter( array( dream_content( 'about_story', 'text_1' ), dream_content( 'about_story', 'text_2' ) ), 'strlen' );
$dream_label      = dream_content( 'about_story', 'button_label' );
$dream_url        = dream_content_page_url( 'about_story', 'button_page' );

if ( '' === $dream_heading && ! $dream_paragraphs ) {
	return;
}
?>
<section class="dream-section dream-section--surface">
	<div class="dream-container dream-story">
		<div class="dream-story__media" data-reveal>
			<?php
			dream_content_image(
				'about_story',
				'image',
				array(
					'size'  => 'full',
					'sizes' => '(min-width: 80rem) 584px, (min-width: 56rem) calc(50vw - 3.5rem), calc(100vw - 2rem)',
				)
			);
			?>
		</div>

		<div class="dream-story__text" data-reveal>
			<?php if ( '' !== $dream_eyebrow ) : ?>
				<span class="dream-section__eyebrow"><?php echo esc_html( $dream_eyebrow ); ?></span>
			<?php endif; ?>

			<?php if ( '' !== $dream_heading ) : ?>
				<h2><?php echo esc_html( $dream_heading ); ?></h2>
			<?php endif; ?>

			<?php foreach ( $dream_paragraphs as $dream_paragraph ) : ?>
				<p><?php echo esc_html( $dream_paragraph ); ?></p>
			<?php endforeach; ?>

			<?php if ( '' !== $dream_label && '' !== $dream_url ) : ?>
				<a class="dream-btn dream-btn--accent dream-btn--lg" href="<?php echo esc_url( $dream_url ); ?>">
					<?php echo esc_html( $dream_label ); ?>
					<?php echo wp_kses( dream_icon( 'arrow' ), dream_kses_svg() ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>
