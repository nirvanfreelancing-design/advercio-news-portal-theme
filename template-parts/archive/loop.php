<?php
/**
 * Archive/search loop: first post as a lead card on page 1, rest as rows.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! have_posts() ) {
	get_template_part( 'template-parts/archive/none' );
	return;
}

$advercio_np_first = ! is_paged() && ! is_search();
echo '<div class="anp-archive__list">';
while ( have_posts() ) {
	the_post();
	if ( $advercio_np_first ) {
		advercio_np_card( get_post(), 'lead', array( 'excerpt' => true, 'heading' => 'h2', 'badge' => ! is_category() ) );
		$advercio_np_first = false;
		continue;
	}
	advercio_np_card( get_post(), 'archive', array( 'badge' => ! is_category() ) );
}
echo '</div>';

advercio_np_pagination();
