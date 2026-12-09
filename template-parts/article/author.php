<?php
/**
 * Author box.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_author_id = (int) get_the_author_meta( 'ID' );
$advercio_np_bio       = get_the_author_meta( 'description', $advercio_np_author_id );
if ( ! $advercio_np_bio ) {
	return;
}
?>
<section class="anp-author-box" aria-label="<?php esc_attr_e( 'लेखक के बारे में', 'advercio-news-portal-theme' ); ?>">
	<?php echo get_avatar( $advercio_np_author_id, 72, '', '', array( 'class' => 'anp-author-box__avatar' ) ); ?>
	<div>
		<h2 class="anp-author-box__name"><a href="<?php echo esc_url( get_author_posts_url( $advercio_np_author_id ) ); ?>"><?php echo esc_html( get_the_author_meta( 'display_name', $advercio_np_author_id ) ); ?></a></h2>
		<p class="anp-author-box__bio"><?php echo esc_html( $advercio_np_bio ); ?></p>
	</div>
</section>
