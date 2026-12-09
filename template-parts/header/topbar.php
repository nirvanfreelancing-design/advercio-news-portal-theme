<?php
/**
 * Top information bar: date, Panchang (if configured), utility links, social.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_panchang = advercio_np_panchang_text();
?>
<div class="anp-topbar">
	<div class="anp-container anp-topbar__inner">
		<div class="anp-topbar__info">
			<?php if ( advercio_np_get_setting( 'general.topbar_date' ) ) : ?>
				<span class="anp-topbar__date">
					<?php advercio_np_icon( 'calendar', array( 'size' => 14 ) ); ?>
					<time datetime="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( advercio_np_format_date( time(), true ) ); ?></time>
				</span>
			<?php endif; ?>
			<?php if ( $advercio_np_panchang ) : ?>
				<span class="anp-topbar__panchang"><?php echo esc_html( $advercio_np_panchang ); ?></span>
			<?php endif; ?>
		</div>
		<div class="anp-topbar__end">
			<?php
			if ( has_nav_menu( 'topbar' ) ) {
				wp_nav_menu(
					array(
						'theme_location'  => 'topbar',
						'container'       => 'nav',
						'container_class' => 'anp-topbar__nav',
						'container_aria_label' => __( 'Utility', 'advercio-news-portal-theme' ),
						'menu_class'      => 'anp-topbar__menu',
						'depth'           => 1,
						'fallback_cb'     => false,
					)
				);
			}
			advercio_np_social_list( 'anp-social anp-social--topbar', 14 );
			?>
		</div>
	</div>
</div>
