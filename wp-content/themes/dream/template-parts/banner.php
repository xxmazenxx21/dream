<?php
/**
 * Photo banner with live text.
 *
 * Below 48rem the text comes first, on a solid colour, with the mobile image
 * under it. From 48rem up the text lies over the empty side of the desktop
 * image. Layout is in src/css/components/banner.css.
 *
 * @param array $args {
 *     @type string $title    Heading text. Nothing is printed without it.
 *     @type string $accent   Last word or words of the heading, in brand red.
 *     @type string $tag      'h1' or 'h2'. Default 'h2'.
 *     @type string $lead     Paragraph under the heading.
 *     @type array  $buttons  Each with 'label', 'url' and 'style' ('accent' or
 *                            'outline'). A button missing either text is skipped.
 *     @type array  $images   'desktop' and 'mobile' attachment IDs, as from
 *                            dream_content_banner_images().
 *     @type string $variant  'light' for navy text, 'dark' for white text.
 *     @type string $name     Which banner this is: 'hero', 'export', 'products',
 *                            'about' or 'contact'. banner.css keeps the mobile
 *                            crop of each; 'hero' is also the taller format.
 *     @type bool   $priority The page's top banner: its image loads first, and
 *                            it has the entrance. Others appear on scroll.
 * }
 *
 * @package dream
 */

defined( 'ABSPATH' ) || exit;

$dream_banner = wp_parse_args(
	isset( $args ) ? $args : array(),
	array(
		'title'    => '',
		'accent'   => '',
		'tag'      => 'h2',
		'lead'     => '',
		'buttons'  => array(),
		'images'   => array(
			'desktop' => 0,
			'mobile'  => 0,
		),
		'variant'  => 'light',
		'name'     => '',
		'priority' => false,
	)
);

if ( '' === $dream_banner['title'] . $dream_banner['accent'] ) {
	return;
}

$dream_tag     = 'h1' === $dream_banner['tag'] ? 'h1' : 'h2';
$dream_buttons = array_filter(
	$dream_banner['buttons'],
	static function ( $button ) {
		return '' !== $button['label'] && '' !== $button['url'];
	}
);
$dream_classes = 'dream-banner dream-banner--' . ( 'dark' === $dream_banner['variant'] ? 'dark' : 'light' );
if ( '' !== $dream_banner['name'] ) {
	$dream_classes .= ' dream-banner--' . sanitize_html_class( $dream_banner['name'] );
}
if ( $dream_banner['priority'] ) {
	$dream_classes .= ' dream-banner--top';
}
?>
<section class="<?php echo esc_attr( $dream_classes ); ?>">
	<div class="dream-container dream-banner__inner">
		<div class="dream-banner__text"<?php echo $dream_banner['priority'] ? '' : ' data-reveal'; ?>>
			<<?php echo esc_html( $dream_tag ); ?> class="dream-banner__title">
				<?php echo esc_html( $dream_banner['title'] ); ?>
				<?php if ( '' !== $dream_banner['accent'] ) : ?>
					<span class="dream-banner__accent"><?php echo esc_html( $dream_banner['accent'] ); ?></span>
				<?php endif; ?>
			</<?php echo esc_html( $dream_tag ); ?>>

			<?php if ( '' !== $dream_banner['lead'] ) : ?>
				<p class="dream-banner__lead"><?php echo esc_html( $dream_banner['lead'] ); ?></p>
			<?php endif; ?>

			<?php if ( $dream_buttons ) : ?>
				<div class="dream-banner__actions">
					<?php foreach ( $dream_buttons as $dream_button ) : ?>
						<a class="dream-btn dream-btn--<?php echo 'outline' === $dream_button['style'] ? 'outline' : 'accent'; ?>" href="<?php echo esc_url( $dream_button['url'] ); ?>"><?php echo esc_html( $dream_button['label'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( array_filter( $dream_banner['images'] ) ) : ?>
		<div class="dream-banner__media">
			<?php dream_banner_picture( $dream_banner['images'], $dream_banner['priority'] ); ?>
		</div>
	<?php endif; ?>
</section>
