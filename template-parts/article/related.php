<?php
/**
 * Related articles: same primary category, excluding the current post.
 *
 * v1.2.2: a balanced grid. The number of columns follows the number of
 * posts (advercio_np_related_layout()), so no row ends with a lone card.
 * Count and layout: Customizer → News Cards → Related news.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_term = advercio_np_primary_category( get_post() );
if ( ! $advercio_np_term ) {
	return;
}

/**
 * Filter the number of related posts.
 *
 * @param int $count Count.
 */
$advercio_np_count   = (int) apply_filters( 'advercio_np_related_count', max( 1, (int) ( advercio_np_ap( 'related_count' ) ? advercio_np_ap( 'related_count' ) : 4 ) ) );
$advercio_np_related = get_posts(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'cat'                 => (int) $advercio_np_term->term_id,
		'post__not_in'        => array( get_the_ID() ),
		'posts_per_page'      => $advercio_np_count,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
if ( ! $advercio_np_related ) {
	return;
}
$advercio_np_layout  = advercio_np_related_layout( count( $advercio_np_related ), advercio_np_ap( 'related_layout' ) );
$advercio_np_related = array_slice( $advercio_np_related, 0, max( 1, (int) $advercio_np_layout['count'] ) );
$advercio_np_cols    = max( 1, min( 4, (int) $advercio_np_layout['columns'] ) );
?>
<section class="anp-related anp-related--c<?php echo (int) $advercio_np_cols; ?><?php echo count( $advercio_np_related ) % 2 ? ' anp-related--odd' : ''; ?>" aria-labelledby="anp-related-title">
	<?php advercio_np_section_heading( __( 'संबंधित ख़बरें', 'advercio-news-portal-theme' ), 'news', get_category_link( $advercio_np_term ), '', 'anp-related-title' ); ?>
	<div class="anp-related__grid">
		<?php
		foreach ( $advercio_np_related as $advercio_np_post ) {
			advercio_np_card( $advercio_np_post, 'grid', array( 'heading' => 'h3' ) );
		}
		?>
	</div>
</section>
