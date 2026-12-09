<?php
/**
 * Article header: breadcrumbs, category, title, subtitle, byline, image.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_subtitle = advercio_np_subtitle( get_post() );
$advercio_np_updated  = get_the_modified_time( 'U' ) > get_the_time( 'U' ) + HOUR_IN_SECONDS;
?>
<header class="anp-article__header">
	<?php advercio_np_breadcrumbs(); ?>
	<?php advercio_np_category_badge( get_post(), 'anp-badge--solid' ); ?>
	<h1 class="anp-article__title"><?php the_title(); ?></h1>
	<?php if ( $advercio_np_subtitle ) : ?>
		<p class="anp-article__subtitle"><?php echo esc_html( $advercio_np_subtitle ); ?></p>
	<?php endif; ?>

	<div class="anp-byline">
		<span class="anp-byline__author">
			<?php echo get_avatar( get_the_author_meta( 'ID' ), 36, '', '', array( 'class' => 'anp-byline__avatar' ) ); ?>
			<a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>" rel="author"><?php the_author(); ?></a>
		</span>
		<span class="anp-byline__dates">
			<span class="anp-byline__published"><?php esc_html_e( 'प्रकाशित:', 'advercio-news-portal-theme' ); ?> <?php advercio_np_post_date(); ?></span>
			<?php if ( $advercio_np_updated ) : ?>
				<span class="anp-byline__updated"><?php esc_html_e( 'अपडेट:', 'advercio-news-portal-theme' ); ?> <?php advercio_np_post_date( null, true ); ?></span>
			<?php endif; ?>
		</span>
		<span class="anp-byline__read">
			<?php
			/* translators: %s: minutes. */
			echo esc_html( sprintf( __( '%s मिनट पढ़ें', 'advercio-news-portal-theme' ), number_format_i18n( advercio_np_reading_minutes( get_post() ) ) ) );
			?>
		</span>
		<?php advercio_np_views( get_the_ID() ); ?>
	</div>

	<?php get_template_part( 'template-parts/article/share' ); ?>

	<?php if ( has_post_thumbnail() && ! has_post_format( 'video' ) ) : ?>
		<figure class="anp-article__figure">
			<?php
			the_post_thumbnail(
				'anp-hero',
				array(
					'class'         => 'anp-article__image',
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'sizes'         => '(max-width: 860px) 100vw, 820px',
				)
			);
			$advercio_np_caption = get_the_post_thumbnail_caption();
			if ( $advercio_np_caption ) :
				?>
				<figcaption class="anp-article__caption"><?php echo wp_kses_post( $advercio_np_caption ); ?></figcaption>
			<?php endif; ?>
		</figure>
	<?php elseif ( has_post_format( 'video' ) || get_post_meta( get_the_ID(), ADVERCIO_NP_META_VIDEO, true ) ) : ?>
		<?php
		$advercio_np_video = advercio_np_video_data( get_post() );
		// Show the video at the top only when it is not already embedded in the body.
		if ( $advercio_np_video['embed'] && get_post_meta( get_the_ID(), ADVERCIO_NP_META_VIDEO, true ) ) {
			$advercio_np_embed = 'youtube' === $advercio_np_video['type'] ? str_replace( 'autoplay=1&', '', $advercio_np_video['embed'] ) : str_replace( ' autoplay', '', $advercio_np_video['embed'] );
			echo '<div class="anp-article__video">' . $advercio_np_embed . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see advercio_np_video_data().
		} elseif ( has_post_thumbnail() ) {
			the_post_thumbnail( 'anp-hero', array( 'class' => 'anp-article__image', 'loading' => 'eager' ) );
		}
		?>
	<?php endif; ?>
</header>
