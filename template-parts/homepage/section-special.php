<?php
/**
 * Special content (special reports, editorials, campaigns).
 *
 * Full width: card grid on a band. Partial width (homepage grid, as in the
 * reference): a compact list of thumbnail rows.
 *
 * Args: section, index, partial.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_media_posts( 'special' );
$advercio_np_s     = $args['section'];
$advercio_np_title = '' !== $advercio_np_s['title'] ? $advercio_np_s['title'] : advercio_np_get_setting( 'media.special_title' );
$advercio_np_id    = 'anp-sec-' . (int) $args['index'];
$advercio_np_icon  = $advercio_np_s['icon'] ? $advercio_np_s['icon'] : 'image-solid';

if ( ! empty( $args['partial'] ) ) :
	$advercio_np_posts = array_slice( $advercio_np_posts, 0, max( 1, (int) $advercio_np_s['limit'] ) );
	?>
	<section class="anp-block anp-block--special anp-col--<?php echo esc_attr( $advercio_np_s['width'] ); ?><?php echo ! empty( $args['divider'] ) ? ' anp-has-divider' : ''; ?> anp-special" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'special' ), $advercio_np_s['more_label'], $advercio_np_id ); ?>
		<?php if ( $advercio_np_posts ) : ?>
			<div class="anp-block__list anp-block__list--row">
				<?php
				foreach ( $advercio_np_posts as $advercio_np_post ) {
					advercio_np_card( $advercio_np_post, 'row', array( 'heading' => 'h3' ) );
				}
				?>
			</div>
		<?php else : ?>
			<p class="anp-empty"><?php esc_html_e( 'इस श्रेणी में अभी कोई समाचार नहीं है।', 'advercio-news-portal-theme' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
	return;
endif;

if ( ! $advercio_np_posts ) {
	return;
}
?>
<div class="anp-band anp-bg--<?php echo esc_attr( 'default' === $advercio_np_s['background'] ? 'light' : $advercio_np_s['background'] ); ?>">
	<section class="anp-container anp-special" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'special' ), $advercio_np_s['more_label'], $advercio_np_id ); ?>
		<div class="anp-special__grid" style="--anp-items:<?php echo (int) count( $advercio_np_posts ); ?>">
			<?php
			foreach ( $advercio_np_posts as $advercio_np_post ) {
				advercio_np_card( $advercio_np_post, 'grid', array( 'heading' => 'h3', 'badge' => true, 'excerpt' => true ) );
			}
			?>
		</div>
	</section>
</div>
