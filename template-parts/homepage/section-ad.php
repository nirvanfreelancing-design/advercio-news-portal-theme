<?php
/**
 * Advertisement placed between homepage sections (slot: home_between).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_ad = advercio_np_get_ad( 'home_between' );
if ( '' === $advercio_np_ad ) {
	return;
}
echo '<div class="anp-container">' . $advercio_np_ad . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see advercio_np_get_ad().
