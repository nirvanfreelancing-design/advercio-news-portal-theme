<?php
/**
 * Special content (special reports, editorials, campaigns).
 *
 * Full width: card grid on a band. Partial width (homepage grid, as in the
 * reference): a compact list of thumbnail rows.
 *
 * v1.1.0: when Facebook fetching is on (Appearance → Social Media Feeds),
 * the newest Page post is shown first and links to the original post;
 * otherwise, or until the first successful sync, the section behaves
 * exactly as in v1.0.0.
 *
 * v1.2.0: when Video and Vishesh share a homepage row on their own (the
 * `pair` arg), the Facebook post is a featured card (the complete image
 * across the column, headline, date, source and a “Facebook पर देखें”
 * link). Without a Facebook post the first Vishesh article takes that
 * place as a stacked card. Customizer → Vishesh section → Latest Facebook
 * post can force the featured card or the v1.1.1 small row everywhere.
 * Further Vishesh posts follow as rows.
 *
 * Args: section, index, partial, divider, pair.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_posts = advercio_np_media_posts( 'special' );
$advercio_np_fb    = advercio_np_social_latest( 'facebook' );
$advercio_np_s     = $args['section'];
$advercio_np_title = '' !== $advercio_np_s['title'] ? $advercio_np_s['title'] : advercio_np_get_setting( 'media.special_title' );
$advercio_np_id    = 'anp-sec-' . (int) $args['index'];
$advercio_np_icon  = $advercio_np_s['icon'] ? $advercio_np_s['icon'] : 'image-solid';

if ( ! empty( $args['partial'] ) ) :
	$advercio_np_posts = array_slice( $advercio_np_posts, 0, max( 1, (int) $advercio_np_s['limit'] ) - ( $advercio_np_fb ? 1 : 0 ) );
	?>
	<?php
	$advercio_np_feature = 'feature' === advercio_np_ap( 'special_fb_layout' ) || ( ! empty( $args['pair'] ) && 'row' !== advercio_np_ap( 'special_fb_layout' ) );
	// Without a Facebook post, the first Vishesh article takes the featured place.
	$advercio_np_lead = $advercio_np_feature && ! $advercio_np_fb && $advercio_np_posts ? array_shift( $advercio_np_posts ) : null;
	$advercio_np_feature = $advercio_np_feature && ( $advercio_np_fb || $advercio_np_lead );
	?>
	<section class="anp-block anp-block--special anp-col--<?php echo esc_attr( $advercio_np_s['width'] ); ?><?php echo ! empty( $args['divider'] ) ? ' anp-has-divider' : ''; ?><?php echo ! empty( $args['pair'] ) ? ' anp-pair anp-pair--special' : ''; ?><?php echo $advercio_np_feature ? ' anp-block--has-feature' : ''; ?> anp-special" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'special' ), $advercio_np_s['more_label'], $advercio_np_id ); ?>
		<?php if ( $advercio_np_posts || $advercio_np_fb || $advercio_np_lead ) : ?>
			<div class="anp-block__list anp-block__list--row">
				<?php
				if ( $advercio_np_fb ) {
					get_template_part( 'template-parts/cards/card-social-post', null, array( 'item' => $advercio_np_fb, 'variant' => $advercio_np_feature ? 'feature' : 'row', 'heading' => 'h3' ) );
				}
				if ( $advercio_np_lead ) {
					advercio_np_card(
						$advercio_np_lead,
						'grid',
						array(
							'heading' => 'h3',
							'excerpt' => true,
							'class'   => 'anp-card--feature anp-card--post-feature',
							'sizes'   => '(max-width: 767px) 100vw, (max-width: 1199px) 50vw, 600px',
						)
					);
				}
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

if ( ! $advercio_np_posts && ! $advercio_np_fb ) {
	return;
}
if ( $advercio_np_fb ) {
	$advercio_np_posts = array_slice( $advercio_np_posts, 0, max( 0, (int) advercio_np_get_setting( 'media.special_count' ) - 1 ) );
}
?>
<div class="anp-band anp-bg--<?php echo esc_attr( 'default' === $advercio_np_s['background'] ? 'light' : $advercio_np_s['background'] ); ?>">
	<section class="anp-container anp-special" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
		<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_icon, advercio_np_media_archive_url( 'special' ), $advercio_np_s['more_label'], $advercio_np_id ); ?>
		<div class="anp-special__grid" style="--anp-items:<?php echo (int) count( $advercio_np_posts ) + ( $advercio_np_fb ? 1 : 0 ); ?>">
			<?php
			if ( $advercio_np_fb ) {
				get_template_part( 'template-parts/cards/card-social-post', null, array( 'item' => $advercio_np_fb, 'variant' => 'grid', 'heading' => 'h3', 'badge' => true, 'excerpt' => true ) );
			}
			foreach ( $advercio_np_posts as $advercio_np_post ) {
				advercio_np_card( $advercio_np_post, 'grid', array( 'heading' => 'h3', 'badge' => true, 'excerpt' => true ) );
			}
			?>
		</div>
	</section>
</div>
