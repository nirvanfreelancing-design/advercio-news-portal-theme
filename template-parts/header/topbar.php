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
					<?php
					/*
					 * Full-page caches can serve this markup after midnight. The next
					 * days' formatted dates and the site's UTC offset let theme.js show
					 * the correct date without re-implementing the date format.
					 */
					$advercio_np_upcoming = array();
					for ( $advercio_np_d = 1; $advercio_np_d <= 7; $advercio_np_d++ ) {
						$advercio_np_ts = time() + $advercio_np_d * DAY_IN_SECONDS;
						$advercio_np_upcoming[ wp_date( 'Y-m-d', $advercio_np_ts ) ] = advercio_np_format_date( $advercio_np_ts, true );
					}
					?>
					<time datetime="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" data-anp-offset="<?php echo esc_attr( (string) wp_timezone()->getOffset( new DateTime( 'now' ) ) ); ?>" data-anp-upcoming="<?php echo esc_attr( wp_json_encode( $advercio_np_upcoming, JSON_UNESCAPED_UNICODE ) ); ?>"><?php echo esc_html( advercio_np_format_date( time(), true ) ); ?></time>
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
			advercio_np_social_list( 'anp-social anp-social--topbar', 20, true );
			?>
		</div>
	</div>
</div>
