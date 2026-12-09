<?php
/**
 * Campaign banner.
 *
 * With an image: the image is the banner (optional mobile image). Without an
 * image: a text campaign box (headline, sub-heading, tagline, button) with an
 * optional decorative flag, as in the reference. Every word comes from the
 * Campaign Banner settings; nothing renders when they are empty.
 *
 * Args: section, partial.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! advercio_np_banner_has_content() ) {
	return;
}
$advercio_np_b       = advercio_np_get_setting( 'banner' );
$advercio_np_partial = ! empty( $args['partial'] );
$advercio_np_width   = isset( $args['section']['width'] ) ? $args['section']['width'] : 'full';

$advercio_np_tag   = $advercio_np_b['url'] ? 'a' : 'div';
$advercio_np_attrs = $advercio_np_b['url'] ? ' href="' . esc_url( $advercio_np_b['url'] ) . '"' . ( $advercio_np_b['new_tab'] ? ' target="_blank" rel="noopener"' : '' ) : '';
$advercio_np_alt   = $advercio_np_b['headline'] ? $advercio_np_b['headline'] : __( 'Campaign', 'advercio-news-portal-theme' );
$advercio_np_class = 'anp-banner' . ( $advercio_np_b['image_desktop'] ? ' anp-banner--image' : ' anp-banner--text' ) . ( $advercio_np_partial ? ' anp-col--' . $advercio_np_width : '' );

if ( ! $advercio_np_partial ) {
	echo '<div class="anp-container">';
}
?>
<aside class="<?php echo esc_attr( $advercio_np_class ); ?>" aria-label="<?php echo esc_attr( $advercio_np_alt ); ?>">
	<<?php echo esc_html( $advercio_np_tag ); ?> class="anp-banner__link"<?php echo $advercio_np_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
		<?php if ( $advercio_np_b['image_desktop'] ) : ?>
			<picture class="anp-banner__media">
				<?php if ( $advercio_np_b['image_mobile'] ) : ?>
					<source media="(max-width: 767px)" srcset="<?php echo esc_url( wp_get_attachment_image_url( $advercio_np_b['image_mobile'], 'large' ) ); ?>">
				<?php endif; ?>
				<?php echo wp_get_attachment_image( $advercio_np_b['image_desktop'], 'full', false, array( 'class' => 'anp-banner__img', 'alt' => $advercio_np_b['headline'] ? '' : $advercio_np_alt, 'loading' => 'lazy', 'sizes' => $advercio_np_partial ? '(max-width: 767px) 100vw, 400px' : '(max-width: 1280px) 100vw, 1240px' ) ); ?>
			</picture>
		<?php elseif ( ! empty( $advercio_np_b['decoration'] ) ) : ?>
			<span class="anp-banner__decor" aria-hidden="true">
				<svg viewBox="0 0 120 150" width="120" height="150" focusable="false"><path d="M18 8h4v142h-4z" fill="#8A5A2B"/><path d="M22 12c22-8 40 10 64 2 8-3 18-3 26 0-10 12-14 24-12 38-9 5-20 6-30 3-17-5-31-10-48-2z" fill="currentColor"/><circle cx="20" cy="7" r="4" fill="#C9A227"/></svg>
			</span>
		<?php endif; ?>
		<?php if ( $advercio_np_b['headline'] || $advercio_np_b['description'] || $advercio_np_b['tagline'] || $advercio_np_b['button'] ) : ?>
			<span class="anp-banner__content">
				<?php if ( $advercio_np_b['headline'] ) : ?>
					<span class="anp-banner__headline"><?php echo esc_html( $advercio_np_b['headline'] ); ?></span>
				<?php endif; ?>
				<?php if ( $advercio_np_b['description'] ) : ?>
					<span class="anp-banner__text"><?php echo esc_html( $advercio_np_b['description'] ); ?></span>
				<?php endif; ?>
				<?php if ( $advercio_np_b['tagline'] ) : ?>
					<span class="anp-banner__tagline"><?php echo esc_html( $advercio_np_b['tagline'] ); ?></span>
				<?php endif; ?>
				<?php if ( $advercio_np_b['button'] && $advercio_np_b['url'] ) : ?>
					<span class="anp-banner__button"><?php echo esc_html( $advercio_np_b['button'] ); ?> <?php advercio_np_icon( 'arrow-right', array( 'size' => 14 ) ); ?></span>
				<?php endif; ?>
			</span>
		<?php endif; ?>
	</<?php echo esc_html( $advercio_np_tag ); ?>>
</aside>
<?php
if ( ! $advercio_np_partial ) {
	echo '</div>';
}
