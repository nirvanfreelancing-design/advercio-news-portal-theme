<?php
/**
 * Mobile fixed bottom navigation (five items).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_items = advercio_np_bottom_nav_items();
if ( ! $advercio_np_items ) {
	return;
}
?>
<nav class="anp-bottom-nav" aria-label="<?php esc_attr_e( 'Quick navigation', 'advercio-news-portal-theme' ); ?>">
	<ul class="anp-bottom-nav__list" style="--anp-bn-count:<?php echo (int) count( $advercio_np_items ); ?>">
		<?php foreach ( $advercio_np_items as $advercio_np_item ) : ?>
			<li>
				<a class="anp-bottom-nav__link<?php echo $advercio_np_item['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $advercio_np_item['url'] ); ?>"<?php echo $advercio_np_item['active'] ? ' aria-current="page"' : ''; ?>>
					<?php
					// The active item uses the solid variant of its icon when one exists.
					$advercio_np_icon = $advercio_np_item['icon'];
					if ( $advercio_np_item['active'] && advercio_np_get_icon( $advercio_np_icon . '-solid' ) ) {
						$advercio_np_icon .= '-solid';
					}
					advercio_np_icon( $advercio_np_icon, array( 'size' => 24 ) );
					?>
					<span class="anp-bottom-nav__label"><?php echo esc_html( $advercio_np_item['label'] ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
