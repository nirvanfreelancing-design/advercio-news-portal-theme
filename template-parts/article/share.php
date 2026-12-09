<?php
/**
 * Share buttons (plain links; no third-party scripts).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! advercio_np_get_setting( 'social.share_buttons' ) ) {
	return;
}

$advercio_np_url   = rawurlencode( wp_get_shortlink() ? wp_get_shortlink() : get_permalink() );
$advercio_np_title = rawurlencode( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) );
$advercio_np_share = array(
	'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . $advercio_np_title . '%20' . $advercio_np_url ),
	'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $advercio_np_url ),
	'x'        => array( 'X', 'https://x.com/intent/post?text=' . $advercio_np_title . '&url=' . $advercio_np_url ),
	'telegram' => array( 'Telegram', 'https://t.me/share/url?url=' . $advercio_np_url . '&text=' . $advercio_np_title ),
	'linkedin' => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $advercio_np_url ),
);
?>
<div class="anp-share">
	<span class="anp-share__label"><?php esc_html_e( 'शेयर करें:', 'advercio-news-portal-theme' ); ?></span>
	<ul class="anp-share__list">
		<?php foreach ( $advercio_np_share as $advercio_np_net => $advercio_np_item ) : ?>
			<li>
				<a class="anp-share__link anp-share__link--<?php echo esc_attr( $advercio_np_net ); ?>" href="<?php echo esc_url( $advercio_np_item[1] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php advercio_np_icon( $advercio_np_net, array( 'size' => 18 ) ); ?>
					<span class="screen-reader-text">
						<?php
						/* translators: %s: network. */
						echo esc_html( sprintf( __( 'Share on %s', 'advercio-news-portal-theme' ), $advercio_np_item[0] ) );
						?>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
		<li>
			<button type="button" class="anp-share__link anp-share__link--copy" data-anp-copy="<?php echo esc_url( get_permalink() ); ?>">
				<?php advercio_np_icon( 'link', array( 'size' => 18 ) ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Copy link', 'advercio-news-portal-theme' ); ?></span>
			</button>
		</li>
	</ul>
</div>
