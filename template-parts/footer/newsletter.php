<?php
/**
 * Newsletter form: a shortcode from a forms/newsletter plugin, or a simple
 * email form posting to an external provider URL. Hidden when unconfigured.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_f = advercio_np_get_setting( 'footer' );
if ( empty( $advercio_np_f['newsletter_enabled'] ) || ( ! $advercio_np_f['newsletter_shortcode'] && ! $advercio_np_f['newsletter_action'] ) ) {
	return;
}
?>
<div class="anp-footer__block anp-newsletter">
	<h2 class="anp-footer__heading"><?php echo esc_html( $advercio_np_f['newsletter_title'] ); ?></h2>
	<?php if ( $advercio_np_f['newsletter_shortcode'] ) : ?>
		<?php echo do_shortcode( $advercio_np_f['newsletter_shortcode'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output from an admin-configured plugin. ?>
	<?php else : ?>
		<form class="anp-newsletter__form" method="post" action="<?php echo esc_url( $advercio_np_f['newsletter_action'] ); ?>" target="_blank">
			<label class="screen-reader-text" for="anp-newsletter-email"><?php esc_html_e( 'Email address', 'advercio-news-portal-theme' ); ?></label>
			<input id="anp-newsletter-email" type="email" name="email" required placeholder="<?php esc_attr_e( 'अपना ईमेल दर्ज करें', 'advercio-news-portal-theme' ); ?>" autocomplete="email">
			<button type="submit"><?php esc_html_e( 'सब्सक्राइब', 'advercio-news-portal-theme' ); ?></button>
		</form>
	<?php endif; ?>
</div>
