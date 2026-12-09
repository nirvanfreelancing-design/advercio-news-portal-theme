<?php
/**
 * Category (or latest) news block.
 *
 * Args: section (settings row), partial (bool, inside the desktop grid).
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

$advercio_np_s     = $args['section'];
$advercio_np_posts = advercio_np_section_posts( $advercio_np_s );
$advercio_np_term  = ( 'category' === $advercio_np_s['type'] && $advercio_np_s['category'] ) ? get_term( (int) $advercio_np_s['category'], 'category' ) : null;
$advercio_np_term  = $advercio_np_term instanceof WP_Term ? $advercio_np_term : null;

$advercio_np_title = $advercio_np_s['title'];
if ( '' === $advercio_np_title ) {
	$advercio_np_title = $advercio_np_term ? $advercio_np_term->name : __( 'ताज़ा ख़बरें', 'advercio-news-portal-theme' );
}
$advercio_np_more = $advercio_np_term ? get_category_link( $advercio_np_term ) : '';
if ( ! $advercio_np_more && 'latest' === $advercio_np_s['type'] && get_option( 'page_for_posts' ) ) {
	$advercio_np_more = get_permalink( (int) get_option( 'page_for_posts' ) );
}

// A configured category with no posts renders a quiet empty state on the
// grid (keeps the row balanced) and nothing at full width.
if ( ! $advercio_np_posts && ! $args['partial'] ) {
	return;
}

$advercio_np_id      = 'anp-sec-' . (int) $args['index'];
$advercio_np_layout  = $advercio_np_s['layout'];
$advercio_np_classes = array( 'anp-block', 'anp-block--' . $advercio_np_layout, 'anp-col--' . $advercio_np_s['width'], 'anp-bg--' . $advercio_np_s['background'] );
if ( ! empty( $args['divider'] ) ) {
	$advercio_np_classes[] = 'anp-has-divider';
}
$advercio_np_lead    = in_array( $advercio_np_layout, array( 'lead-list', 'lead-grid', 'lead-bullets' ), true ) ? array_shift( $advercio_np_posts ) : null;

if ( ! $args['partial'] ) {
	echo '<div class="anp-band anp-bg--' . esc_attr( $advercio_np_s['background'] ) . '"><div class="anp-container">';
}
?>
<section class="<?php echo esc_attr( implode( ' ', $advercio_np_classes ) ); ?>" aria-labelledby="<?php echo esc_attr( $advercio_np_id ); ?>">
	<?php advercio_np_section_heading( $advercio_np_title, $advercio_np_s['icon'], $advercio_np_more, $advercio_np_s['more_label'], $advercio_np_id ); ?>

	<?php if ( ! $advercio_np_lead && ! $advercio_np_posts ) : ?>
		<p class="anp-empty"><?php esc_html_e( 'इस श्रेणी में अभी कोई समाचार नहीं है।', 'advercio-news-portal-theme' ); ?></p>
	<?php else : ?>
		<div class="anp-block__body">
			<?php
			if ( $advercio_np_lead ) {
				advercio_np_card(
					$advercio_np_lead,
					'lead',
					array(
						'excerpt' => $advercio_np_s['show_excerpt'] && 'lead-bullets' !== $advercio_np_layout,
						'heading' => 'h3',
						'badge'   => ! $advercio_np_term,
						'compact' => 'lead-bullets' === $advercio_np_layout,
					)
				);
			}
			if ( $advercio_np_posts ) {
				$advercio_np_variant = in_array( $advercio_np_layout, array( 'grid', 'lead-grid' ), true ) ? 'grid' : 'row';
				$advercio_np_variant = 'lead-bullets' === $advercio_np_layout ? 'bullet' : $advercio_np_variant;
				echo '<div class="anp-block__list anp-block__list--' . esc_attr( $advercio_np_variant ) . '">';
				foreach ( $advercio_np_posts as $advercio_np_post ) {
					advercio_np_card( $advercio_np_post, $advercio_np_variant, array( 'heading' => 'h3', 'badge' => ! $advercio_np_term ) );
				}
				echo '</div>';
			}
			?>
		</div>
	<?php endif; ?>
</section>
<?php
if ( ! $args['partial'] ) {
	echo '</div></div>';
}
