<?php
/**
 * Front page: renders the homepage manager's section list.
 *
 * Falls back to page content (static front page with a template) or the
 * posts index (paged home) when the manager does not apply.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! advercio_np_is_managed_home() ) {
	if ( 'page' === get_option( 'show_on_front' ) && is_page() ) {
		$advercio_np_tpl = get_page_template_slug();
		$advercio_np_tpl = $advercio_np_tpl ? locate_template( $advercio_np_tpl ) : '';
		include $advercio_np_tpl ? $advercio_np_tpl : get_page_template(); // phpcs:ignore WPThemeReview.CoreFunctionality.FileInclude -- template routing.
	} else {
		include get_index_template(); // phpcs:ignore WPThemeReview.CoreFunctionality.FileInclude -- template routing.
	}
	return;
}

get_header();

$advercio_np_sections = array_values(
	array_filter(
		advercio_np_keyed_sections(),
		static function ( $row ) {
			if ( empty( $row['enabled'] ) || empty( $row['type'] ) || ! array_key_exists( $row['type'], advercio_np_section_types() ) ) {
				return false;
			}
			// Skip a banner with nothing to show so it leaves no hole in the grid.
			return 'banner' !== $row['type'] || advercio_np_banner_has_content();
		}
	)
);

$advercio_np_defaults = advercio_np_field_defaults( advercio_np_settings_schema()['sections']['fields']['items']['fields'] );
$advercio_np_types    = array( 'category', 'latest', 'video', 'special', 'banner' ); // Types that may sit side by side.
$advercio_np_open     = false;
$advercio_np_used     = 0; // Columns used in the current desktop grid row (of 24).
$advercio_np_spans    = array( 'quarter' => 6, 'narrow-third' => 7, 'third' => 8, 'wide-third' => 9, 'half' => 12, 'two-thirds' => 16, 'full' => 24 );
$advercio_np_pairs    = advercio_np_video_special_pairs( $advercio_np_sections, $advercio_np_defaults, $advercio_np_types, $advercio_np_spans );
?>
<div class="anp-home">
	<h2 class="screen-reader-text"><?php esc_html_e( 'मुख्य समाचार', 'advercio-news-portal-theme' ); ?></h2>
	<?php advercio_np_ad( 'home_top' ); ?>
	<?php
	foreach ( $advercio_np_sections as $advercio_np_index => $advercio_np_section ) {
		$advercio_np_section = wp_parse_args( $advercio_np_section, $advercio_np_defaults );
		$advercio_np_partial = in_array( $advercio_np_section['type'], $advercio_np_types, true ) && 'full' !== $advercio_np_section['width'];

		// Open / close the shared desktop grid for consecutive partial-width blocks.
		if ( $advercio_np_partial && ! $advercio_np_open ) {
			echo '<div class="anp-container anp-home-grid">';
			$advercio_np_open = true;
			$advercio_np_used = 0;
		} elseif ( ! $advercio_np_partial && $advercio_np_open ) {
			echo '</div>';
			$advercio_np_open = false;
		}

		// Track desktop rows so blocks after the first in a row get a divider.
		$advercio_np_row_start = true;
		if ( $advercio_np_partial ) {
			$advercio_np_span = isset( $advercio_np_spans[ $advercio_np_section['width'] ] ) ? $advercio_np_spans[ $advercio_np_section['width'] ] : 8;
			if ( $advercio_np_used > 0 && $advercio_np_used + $advercio_np_span <= 24 ) {
				$advercio_np_row_start = false;
				$advercio_np_used     += $advercio_np_span;
			} else {
				$advercio_np_used = $advercio_np_span;
			}
		}

		advercio_np_hook( 'before_home_section', $advercio_np_section, $advercio_np_index );
		get_template_part(
			'template-parts/homepage/section',
			$advercio_np_section['type'],
			array(
				'section' => $advercio_np_section,
				'index'   => $advercio_np_index,
				'partial' => $advercio_np_partial,
				'divider' => $advercio_np_partial && ! $advercio_np_row_start,
				'pair'    => isset( $advercio_np_pairs[ $advercio_np_index ] ),
			)
		);
		advercio_np_hook( 'after_home_section', $advercio_np_section, $advercio_np_index );
	}
	if ( $advercio_np_open ) {
		echo '</div>';
	}
	?>
</div>
<?php
get_footer();
