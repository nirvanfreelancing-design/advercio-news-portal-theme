<?php
/**
 * Related articles: same primary category, excluding the current post.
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
$advercio_np_count   = (int) apply_filters( 'advercio_np_related_count', 4 );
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
?>
<section class="anp-related" aria-labelledby="anp-related-title">
	<?php advercio_np_section_heading( __( 'संबंधित ख़बरें', 'advercio-news-portal-theme' ), 'news', get_category_link( $advercio_np_term ), '', 'anp-related-title' ); ?>
	<div class="anp-related__grid">
		<?php
		foreach ( $advercio_np_related as $advercio_np_post ) {
			advercio_np_card( $advercio_np_post, 'grid', array( 'heading' => 'h3' ) );
		}
		?>
	</div>
</section>
