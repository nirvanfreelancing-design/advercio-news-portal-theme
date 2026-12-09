<?php
/**
 * Category shortcut row.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_items = advercio_np_shortcut_items();
if ( ! $advercio_np_items ) {
	return;
}
?>
<nav class="anp-shortcuts" aria-label="<?php esc_attr_e( 'श्रेणियाँ', 'advercio-news-portal-theme' ); ?>">
	<div class="anp-container">
		<ul class="anp-shortcuts__list" style="--anp-sc-count:<?php echo (int) count( $advercio_np_items ); ?>">
			<?php foreach ( $advercio_np_items as $advercio_np_item ) : ?>
				<li>
					<a class="anp-shortcut<?php echo $advercio_np_item['term_id'] && is_category( $advercio_np_item['term_id'] ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( $advercio_np_item['url'] ); ?>">
						<span class="anp-shortcut__icon"><?php advercio_np_icon( $advercio_np_item['icon'] ? $advercio_np_item['icon'] : 'news', array( 'size' => 26 ) ); ?></span>
						<span class="anp-shortcut__label"><?php echo esc_html( $advercio_np_item['label'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</nav>
