<?php
/**
 * Campaign banner (desktop + optional mobile image, headline, text, link).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_b = advercio_np_get_setting( 'banner' );
if ( empty( $advercio_np_b['enabled'] ) || ( ! $advercio_np_b['image_desktop'] && '' === $advercio_np_b['headline'] ) ) {
	return;
}

$advercio_np_tag   = $advercio_np_b['url'] ? 'a' : 'div';
$advercio_np_attrs = $advercio_np_b['url'] ? ' href="' . esc_url( $advercio_np_b['url'] ) . '"' . ( $advercio_np_b['new_tab'] ? ' target="_blank" rel="noopener"' : '' ) : '';
$advercio_np_alt   = $advercio_np_b['headline'] ? $advercio_np_b['headline'] : __( 'Campaign', 'advercio-news-portal-theme' );
?>
<div class="anp-container">
	<aside class="anp-banner<?php echo $advercio_np_b['image_desktop'] ? ' anp-banner--image' : ''; ?>" aria-label="<?php echo esc_attr( $advercio_np_alt ); ?>">
		<<?php echo esc_html( $advercio_np_tag ); ?> class="anp-banner__link"<?php echo $advercio_np_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
			<?php if ( $advercio_np_b['image_desktop'] ) : ?>
				<picture class="anp-banner__media">
					<?php if ( $advercio_np_b['image_mobile'] ) : ?>
						<source media="(max-width: 767px)" srcset="<?php echo esc_url( wp_get_attachment_image_url( $advercio_np_b['image_mobile'], 'large' ) ); ?>">
					<?php endif; ?>
					<?php echo wp_get_attachment_image( $advercio_np_b['image_desktop'], 'full', false, array( 'class' => 'anp-banner__img', 'alt' => $advercio_np_b['headline'] ? '' : $advercio_np_alt, 'loading' => 'lazy', 'sizes' => '(max-width: 1280px) 100vw, 1240px' ) ); ?>
				</picture>
			<?php endif; ?>
			<?php if ( $advercio_np_b['headline'] || $advercio_np_b['description'] || $advercio_np_b['button'] ) : ?>
				<span class="anp-banner__content">
					<?php if ( $advercio_np_b['headline'] ) : ?>
						<span class="anp-banner__headline"><?php echo esc_html( $advercio_np_b['headline'] ); ?></span>
					<?php endif; ?>
					<?php if ( $advercio_np_b['description'] ) : ?>
						<span class="anp-banner__text"><?php echo esc_html( $advercio_np_b['description'] ); ?></span>
					<?php endif; ?>
					<?php if ( $advercio_np_b['button'] && $advercio_np_b['url'] ) : ?>
						<span class="anp-banner__button"><?php echo esc_html( $advercio_np_b['button'] ); ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</<?php echo esc_html( $advercio_np_tag ); ?>>
	</aside>
</div>
