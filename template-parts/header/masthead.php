<?php
/**
 * Masthead: logo / text wordmark + branding, skyline, header ad, search,
 * hamburger (mobile, right-hand side as in the mobile reference).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_logo    = advercio_np_logo_img();
$advercio_np_mark    = $advercio_np_logo ? '' : advercio_np_wordmark();
$advercio_np_skyline = advercio_np_get_setting( 'general.skyline_enabled' );
$advercio_np_sky_img = (int) advercio_np_get_setting( 'general.skyline_image' );
$advercio_np_tag     = is_front_page() ? 'h1' : 'p';
?>
<div class="anp-masthead">
	<div class="anp-container anp-masthead__inner">
		<a class="anp-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( $advercio_np_logo ) : ?>
				<span class="anp-brand__logo"><?php echo $advercio_np_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image output. ?></span>
			<?php elseif ( $advercio_np_mark ) : ?>
				<span class="anp-brand__logo anp-brand__logo--text"><?php echo $advercio_np_mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in advercio_np_wordmark(). ?></span>
			<?php endif; ?>
			<span class="anp-brand__text">
				<<?php echo esc_html( $advercio_np_tag ); ?> class="anp-brand__title"><?php echo esc_html( advercio_np_brand_title() ); ?></<?php echo esc_html( $advercio_np_tag ); ?>>
				<?php if ( advercio_np_brand_tagline() ) : ?>
					<span class="anp-brand__tagline">
						<?php
						// "राष्ट्र | समाज | संस्कृति": separators are styled in the accent colour.
						$advercio_np_parts = array_map( 'trim', explode( '|', advercio_np_brand_tagline() ) );
						foreach ( $advercio_np_parts as $advercio_np_i => $advercio_np_part ) {
							if ( $advercio_np_i ) {
								echo ' <span class="anp-brand__tagline-sep" aria-hidden="true">|</span> ';
							}
							echo esc_html( $advercio_np_part );
						}
						?>
					</span>
				<?php endif; ?>
			</span>
		</a>

		<?php if ( $advercio_np_skyline ) : ?>
			<div class="anp-skyline" aria-hidden="true">
				<?php
				if ( $advercio_np_sky_img ) {
					echo wp_get_attachment_image( $advercio_np_sky_img, 'full', false, array( 'class' => 'anp-skyline__img', 'alt' => '', 'loading' => 'eager' ) );
				} else {
					printf( '<img class="anp-skyline__img" src="%s" alt="" width="580" height="120" decoding="async">', esc_url( ADVERCIO_NP_URI . '/assets/images/skyline.svg' ) );
				}
				?>
			</div>
		<?php endif; ?>

		<?php advercio_np_ad( 'header' ); ?>

		<?php if ( advercio_np_get_setting( 'general.search_enabled' ) ) : ?>
			<button class="anp-icon-btn anp-masthead__search" type="button" aria-controls="anp-search-panel" aria-expanded="false" data-anp-search-toggle>
				<?php advercio_np_icon( 'search', array( 'size' => 20 ) ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Search', 'advercio-news-portal-theme' ); ?></span>
			</button>
		<?php endif; ?>
		<button class="anp-icon-btn anp-masthead__menu" type="button" aria-controls="anp-drawer" aria-expanded="false" data-anp-drawer-open>
			<?php advercio_np_icon( 'menu', array( 'size' => 'menu-boxed' === advercio_np_ap( 'mobile_menu_icon' ) ? 22 : 28 ) ); ?>
			<?php if ( 'menu-text' === advercio_np_ap( 'mobile_menu_icon' ) ) : ?>
				<span class="anp-masthead__menu-text" aria-hidden="true"><?php echo esc_html_x( 'मेनू', 'mobile menu button text', 'advercio-news-portal-theme' ); ?></span>
			<?php endif; ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Open menu', 'advercio-news-portal-theme' ); ?></span>
		</button>

	</div>

	<?php if ( advercio_np_get_setting( 'general.search_enabled' ) ) : ?>
		<div class="anp-search-panel" id="anp-search-panel" hidden>
			<div class="anp-container">
				<?php get_search_form(); ?>
			</div>
		</div>
	<?php endif; ?>
</div>
