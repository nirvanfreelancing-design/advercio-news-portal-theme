<?php
/**
 * Navy site footer: branding/about, quick links, important links, contact,
 * newsletter, social and legal links. All content is configurable.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_f    = advercio_np_get_setting( 'footer' );
$advercio_np_logo = advercio_np_logo_img( 'anp-footer__logo-img', (int) $advercio_np_f['logo'] );
$advercio_np_copy = '' !== $advercio_np_f['copyright'] ? $advercio_np_f['copyright'] : '© {year} ' . get_bloginfo( 'name' );
$advercio_np_copy = str_replace( '{year}', wp_date( 'Y' ), $advercio_np_copy );
?>
<footer class="anp-footer">
	<div class="anp-container anp-footer__grid">
		<div class="anp-footer__col anp-footer__col--brand">
			<a class="anp-footer__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo $advercio_np_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image output. ?>
				<span>
					<span class="anp-footer__title"><?php echo esc_html( advercio_np_brand_title() ); ?></span>
					<span class="anp-footer__tagline"><?php echo esc_html( advercio_np_brand_tagline() ); ?></span>
				</span>
			</a>
			<?php if ( $advercio_np_f['about'] ) : ?>
				<p class="anp-footer__about"><?php echo nl2br( esc_html( $advercio_np_f['about'] ) ); ?></p>
			<?php endif; ?>
			<?php advercio_np_social_list( 'anp-social anp-social--footer', 18 ); ?>
		</div>

		<?php if ( has_nav_menu( 'footer' ) ) : ?>
			<nav class="anp-footer__col" aria-labelledby="anp-footer-quick">
				<h2 class="anp-footer__heading" id="anp-footer-quick"><?php echo esc_html( $advercio_np_f['quick_title'] ); ?></h2>
				<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'anp-footer__menu', 'depth' => 1, 'fallback_cb' => false ) ); ?>
			</nav>
		<?php endif; ?>

		<?php if ( has_nav_menu( 'footer-2' ) ) : ?>
			<nav class="anp-footer__col" aria-labelledby="anp-footer-important">
				<h2 class="anp-footer__heading" id="anp-footer-important"><?php echo esc_html( $advercio_np_f['important_title'] ); ?></h2>
				<?php wp_nav_menu( array( 'theme_location' => 'footer-2', 'container' => false, 'menu_class' => 'anp-footer__menu', 'depth' => 1, 'fallback_cb' => false ) ); ?>
			</nav>
		<?php endif; ?>

		<?php if ( $advercio_np_f['address'] || $advercio_np_f['phone'] || $advercio_np_f['email'] || $advercio_np_f['newsletter_enabled'] ) : ?>
			<div class="anp-footer__col">
				<?php if ( $advercio_np_f['address'] || $advercio_np_f['phone'] || $advercio_np_f['email'] ) : ?>
					<h2 class="anp-footer__heading"><?php echo esc_html( $advercio_np_f['contact_title'] ); ?></h2>
					<ul class="anp-footer__contact">
						<?php if ( $advercio_np_f['address'] ) : ?>
							<li><?php advercio_np_icon( 'map', array( 'size' => 16 ) ); ?><span><?php echo nl2br( esc_html( $advercio_np_f['address'] ) ); ?></span></li>
						<?php endif; ?>
						<?php if ( $advercio_np_f['phone'] ) : ?>
							<li><?php advercio_np_icon( 'phone', array( 'size' => 16 ) ); ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $advercio_np_f['phone'] ) ); ?>"><?php echo esc_html( $advercio_np_f['phone'] ); ?></a></li>
						<?php endif; ?>
						<?php if ( $advercio_np_f['email'] ) : ?>
							<li><?php advercio_np_icon( 'mail', array( 'size' => 16 ) ); ?><a href="<?php echo esc_url( 'mailto:' . antispambot( $advercio_np_f['email'] ) ); ?>"><?php echo esc_html( antispambot( $advercio_np_f['email'] ) ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
				<?php get_template_part( 'template-parts/footer/newsletter' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
			<div class="anp-footer__col"><?php dynamic_sidebar( 'footer-1' ); ?></div>
		<?php endif; ?>
	</div>

	<div class="anp-footer__bottom">
		<div class="anp-container anp-footer__bottom-inner">
			<p class="anp-footer__copy"><?php echo esc_html( $advercio_np_copy ); ?></p>
			<?php
			if ( has_nav_menu( 'legal' ) ) {
				wp_nav_menu( array( 'theme_location' => 'legal', 'container' => 'nav', 'container_aria_label' => __( 'Legal', 'advercio-news-portal-theme' ), 'menu_class' => 'anp-footer__legal', 'depth' => 1, 'fallback_cb' => false ) );
			} elseif ( get_privacy_policy_url() ) {
				echo '<nav aria-label="' . esc_attr__( 'Legal', 'advercio-news-portal-theme' ) . '"><ul class="anp-footer__legal"><li>' . get_the_privacy_policy_link() . '</li></ul></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core escapes.
			}
			?>
			<?php if ( $advercio_np_f['powered_by'] ) : ?>
				<p class="anp-footer__powered"><?php esc_html_e( 'Advercio News Portal Theme — Powered by Advercio', 'advercio-news-portal-theme' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</footer>
