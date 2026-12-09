<?php
/**
 * Theme settings schema, defaults, getters and sanitisation.
 *
 * Everything editable by administrators lives in a single option
 * (ADVERCIO_NP_OPTION) shaped as array[ section ][ field ]. The schema below is
 * the single source of truth: it drives defaults, sanitisation and the admin UI.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Homepage section types available in the layout manager.
 *
 * @return array<string,string>
 */
function advercio_np_section_types() {
	return apply_filters(
		'advercio_np_section_types',
		array(
			'featured'  => __( 'Featured news slider', 'advercio-news-portal-theme' ),
			'shortcuts' => __( 'Category shortcuts', 'advercio-news-portal-theme' ),
			'category'  => __( 'Category news block', 'advercio-news-portal-theme' ),
			'latest'    => __( 'Latest news list', 'advercio-news-portal-theme' ),
			'video'     => __( 'Video section', 'advercio-news-portal-theme' ),
			'special'   => __( 'Special content', 'advercio-news-portal-theme' ),
			'gallery'   => __( 'Photo gallery', 'advercio-news-portal-theme' ),
			'banner'    => __( 'Campaign banner', 'advercio-news-portal-theme' ),
			'ad'        => __( 'Advertisement (between sections)', 'advercio-news-portal-theme' ),
		)
	);
}

/**
 * Content source choices reused by several modules.
 *
 * @param bool $with_flag Include the editor-flag source.
 * @return array<string,string>
 */
function advercio_np_source_choices( $with_flag = true ) {
	$choices = array();
	if ( $with_flag ) {
		$choices['flagged'] = __( 'Posts flagged in the editor', 'advercio-news-portal-theme' );
	}
	$choices['manual']   = __( 'Manually selected posts (in order)', 'advercio-news-portal-theme' );
	$choices['category'] = __( 'Latest from a category', 'advercio-news-portal-theme' );
	$choices['sticky']   = __( 'Sticky posts', 'advercio-news-portal-theme' );
	$choices['latest']   = __( 'Latest posts', 'advercio-news-portal-theme' );
	return $choices;
}

/**
 * The full settings schema.
 *
 * Field keys: type, label, default, description, choices, min, max, fields (repeater).
 *
 * @return array<string,array{title:string,description?:string,fields:array}>
 */
function advercio_np_settings_schema() {
	static $schema = null;
	if ( null !== $schema ) {
		return $schema;
	}

	$ad_slot_fields = array(
		'enabled' => array( 'type' => 'checkbox', 'label' => __( 'Enabled', 'advercio-news-portal-theme' ), 'default' => false ),
		'device'  => array(
			'type'    => 'select',
			'label'   => __( 'Show on', 'advercio-news-portal-theme' ),
			'default' => 'all',
			'choices' => array(
				'all'     => __( 'All devices', 'advercio-news-portal-theme' ),
				'desktop' => __( 'Desktop only', 'advercio-news-portal-theme' ),
				'mobile'  => __( 'Mobile only', 'advercio-news-portal-theme' ),
			),
		),
		'label'   => array( 'type' => 'checkbox', 'label' => __( 'Show “Advertisement” label', 'advercio-news-portal-theme' ), 'default' => true ),
		'code'    => array( 'type' => 'code', 'label' => __( 'Ad code / HTML', 'advercio-news-portal-theme' ), 'default' => '', 'description' => __( 'Scripts are only kept for users with the unfiltered_html capability; otherwise the code is filtered to safe HTML.', 'advercio-news-portal-theme' ) ),
	);

	$schema = array(
		'general'   => array(
			'title'  => __( 'General & Header', 'advercio-news-portal-theme' ),
			'fields' => array(
				'brand_title'     => array( 'type' => 'text', 'label' => __( 'Branding title', 'advercio-news-portal-theme' ), 'default' => 'विश्व संवाद केंद्र, अवध', 'description' => __( 'Shown beside the logo. Leave empty to use the site title.', 'advercio-news-portal-theme' ) ),
				'brand_tagline'   => array( 'type' => 'text', 'label' => __( 'Branding tagline', 'advercio-news-portal-theme' ), 'default' => 'राष्ट्र | समाज | संस्कृति' ),
				'wordmark_primary'   => array( 'type' => 'text', 'label' => __( 'Text logo — first line', 'advercio-news-portal-theme' ), 'default' => 'VSK', 'description' => __( 'Shown as a text wordmark only when no custom logo image is set (Appearance → Customize → Site Identity). Leave both lines empty to show no wordmark.', 'advercio-news-portal-theme' ) ),
				'wordmark_secondary' => array( 'type' => 'text', 'label' => __( 'Text logo — second line', 'advercio-news-portal-theme' ), 'default' => 'Awadh' ),
				'skyline_enabled' => array( 'type' => 'checkbox', 'label' => __( 'Show heritage skyline decoration', 'advercio-news-portal-theme' ), 'default' => true ),
				'skyline_image'   => array( 'type' => 'image', 'label' => __( 'Custom skyline image', 'advercio-news-portal-theme' ), 'default' => 0, 'description' => __( 'Optional. Transparent PNG/SVG/WebP replaces the built-in skyline graphic.', 'advercio-news-portal-theme' ) ),
				'topbar_enabled'  => array( 'type' => 'checkbox', 'label' => __( 'Show top information bar', 'advercio-news-portal-theme' ), 'default' => true ),
				'topbar_date'     => array( 'type' => 'checkbox', 'label' => __( 'Show current date in top bar', 'advercio-news-portal-theme' ), 'default' => true ),
				'panchang_text'   => array( 'type' => 'text', 'label' => __( 'Panchang / Vikram Samvat text', 'advercio-news-portal-theme' ), 'default' => '', 'description' => __( 'Optional, entered by the editor (e.g. from a verified Panchang). Leave empty to hide. The theme never generates Panchang data itself; developers may supply it via the advercio_np_panchang_text filter.', 'advercio-news-portal-theme' ) ),
				'search_enabled'  => array( 'type' => 'checkbox', 'label' => __( 'Show search control', 'advercio-news-portal-theme' ), 'default' => true ),
				'hindi_dates'     => array( 'type' => 'checkbox', 'label' => __( 'Show dates in Hindi', 'advercio-news-portal-theme' ), 'default' => true, 'description' => __( 'Uses Hindi month and weekday names even if the site language is English.', 'advercio-news-portal-theme' ) ),
				'devanagari_digits' => array( 'type' => 'checkbox', 'label' => __( 'Use Devanagari digits in dates', 'advercio-news-portal-theme' ), 'default' => false ),
				'view_provider'   => array(
					'type'        => 'select',
					'label'       => __( 'View count source', 'advercio-news-portal-theme' ),
					'default'     => 'none',
					'choices'     => array(
						'none'                => __( 'None — do not show view counts', 'advercio-news-portal-theme' ),
						'post-views-counter'  => __( 'Post Views Counter plugin', 'advercio-news-portal-theme' ),
						'filter'              => __( 'Custom provider (advercio_np_post_views filter)', 'advercio-news-portal-theme' ),
					),
					'description' => __( 'View counts are only displayed when a genuine counter is configured and returns a value.', 'advercio-news-portal-theme' ),
				),
				'avoid_duplicates' => array( 'type' => 'checkbox', 'label' => __( 'Avoid repeating the same story across homepage sections', 'advercio-news-portal-theme' ), 'default' => true ),
				'cache_minutes'   => array( 'type' => 'number', 'label' => __( 'Homepage query cache (minutes)', 'advercio-news-portal-theme' ), 'default' => 10, 'min' => 0, 'max' => 1440, 'description' => __( '0 disables caching. The cache is cleared automatically whenever posts, categories or these settings change.', 'advercio-news-portal-theme' ) ),
			),
		),
		'ticker'    => array(
			'title'  => __( 'Breaking News', 'advercio-news-portal-theme' ),
			'fields' => array(
				'enabled'    => array( 'type' => 'checkbox', 'label' => __( 'Show breaking-news ticker', 'advercio-news-portal-theme' ), 'default' => true ),
				'label'      => array( 'type' => 'text', 'label' => __( 'Ticker label', 'advercio-news-portal-theme' ), 'default' => 'ताजा ख़बर' ),
				'source'     => array( 'type' => 'select', 'label' => __( 'Headline source', 'advercio-news-portal-theme' ), 'default' => 'latest', 'choices' => advercio_np_source_choices() ),
				'category'   => array( 'type' => 'category', 'label' => __( 'Category (for “category” source)', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'manual_ids' => array( 'type' => 'posts', 'label' => __( 'Selected posts (for “manual” source)', 'advercio-news-portal-theme' ), 'default' => array() ),
				'count'      => array( 'type' => 'number', 'label' => __( 'Number of headlines', 'advercio-news-portal-theme' ), 'default' => 8, 'min' => 1, 'max' => 30 ),
				'max_age'    => array( 'type' => 'number', 'label' => __( 'Only headlines from the last N days (0 = no limit)', 'advercio-news-portal-theme' ), 'default' => 0, 'min' => 0, 'max' => 365 ),
				'duration'   => array( 'type' => 'number', 'label' => __( 'Seconds per headline', 'advercio-news-portal-theme' ), 'default' => 6, 'min' => 2, 'max' => 60 ),
				'controls'   => array( 'type' => 'checkbox', 'label' => __( 'Show previous / next controls (a pause control is always included for accessibility)', 'advercio-news-portal-theme' ), 'default' => true ),
			),
		),
		'featured'  => array(
			'title'  => __( 'Featured Slider', 'advercio-news-portal-theme' ),
			'fields' => array(
				'source'     => array( 'type' => 'select', 'label' => __( 'Slide source', 'advercio-news-portal-theme' ), 'default' => 'flagged', 'choices' => advercio_np_source_choices(), 'description' => __( '“Posts flagged in the editor” uses the “Show in featured slider” box on each post. If no source returns posts, the slider falls back to the latest posts with a featured image.', 'advercio-news-portal-theme' ) ),
				'category'   => array( 'type' => 'category', 'label' => __( 'Category (for “category” source)', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'manual_ids' => array( 'type' => 'posts', 'label' => __( 'Selected posts (for “manual” source)', 'advercio-news-portal-theme' ), 'default' => array() ),
				'slides'     => array( 'type' => 'number', 'label' => __( 'Number of slides', 'advercio-news-portal-theme' ), 'default' => 5, 'min' => 1, 'max' => 10 ),
				'supporting' => array( 'type' => 'number', 'label' => __( 'Supporting stories beside the slider', 'advercio-news-portal-theme' ), 'default' => 3, 'min' => 0, 'max' => 8 ),
				'supporting_source' => array( 'type' => 'select', 'label' => __( 'Supporting stories source', 'advercio-news-portal-theme' ), 'default' => 'latest', 'choices' => advercio_np_source_choices() ),
				'supporting_category' => array( 'type' => 'category', 'label' => __( 'Supporting stories category', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'supporting_ids' => array( 'type' => 'posts', 'label' => __( 'Selected supporting posts', 'advercio-news-portal-theme' ), 'default' => array() ),
				'order'      => array(
					'type'    => 'select',
					'label'   => __( 'Slide order', 'advercio-news-portal-theme' ),
					'default' => 'priority',
					'choices' => array(
						'priority' => __( 'Editor priority, then newest', 'advercio-news-portal-theme' ),
						'date'     => __( 'Newest first', 'advercio-news-portal-theme' ),
						'modified' => __( 'Recently updated first', 'advercio-news-portal-theme' ),
					),
					'description' => __( 'Manual selections always keep the order entered.', 'advercio-news-portal-theme' ),
				),
				'autoplay'   => array( 'type' => 'checkbox', 'label' => __( 'Autoplay slides', 'advercio-news-portal-theme' ), 'default' => true ),
				'interval'   => array( 'type' => 'number', 'label' => __( 'Seconds per slide', 'advercio-news-portal-theme' ), 'default' => 6, 'min' => 3, 'max' => 30 ),
				'show_excerpt' => array( 'type' => 'checkbox', 'label' => __( 'Show excerpt on main slide', 'advercio-news-portal-theme' ), 'default' => true ),
			),
		),
		'shortcuts' => array(
			'title'  => __( 'Category Shortcuts', 'advercio-news-portal-theme' ),
			'fields' => array(
				'items' => array(
					'type'    => 'repeater',
					'label'   => __( 'Shortcuts (drag to reorder)', 'advercio-news-portal-theme' ),
					'default' => array(),
					'fields'  => array(
						'enabled'  => array( 'type' => 'checkbox', 'label' => __( 'Enabled', 'advercio-news-portal-theme' ), 'default' => true ),
						'category' => array( 'type' => 'category', 'label' => __( 'Category', 'advercio-news-portal-theme' ), 'default' => 0 ),
						'label'    => array( 'type' => 'text', 'label' => __( 'Label (empty = category name)', 'advercio-news-portal-theme' ), 'default' => '' ),
						'icon'     => array( 'type' => 'icon', 'label' => __( 'Icon', 'advercio-news-portal-theme' ), 'default' => 'news' ),
						'url'      => array( 'type' => 'url', 'label' => __( 'Custom link (optional)', 'advercio-news-portal-theme' ), 'default' => '' ),
					),
				),
			),
		),
		'sections'  => array(
			'title'       => __( 'Homepage Layout', 'advercio-news-portal-theme' ),
			'description' => __( 'Add, remove and drag sections to control the homepage order. Consecutive category, latest, video, special and banner sections that are not full width sit side by side on desktop (24-column grid: quarter = 6, narrow third = 7, third = 8, wide third = 9, half = 12, two thirds = 16).', 'advercio-news-portal-theme' ),
			'fields'      => array(
				'items' => array(
					'type'    => 'repeater',
					'label'   => __( 'Sections', 'advercio-news-portal-theme' ),
					'default' => array(),
					'fields'  => array(
						'enabled'    => array( 'type' => 'checkbox', 'label' => __( 'Enabled', 'advercio-news-portal-theme' ), 'default' => true ),
						'type'       => array( 'type' => 'select', 'label' => __( 'Section type', 'advercio-news-portal-theme' ), 'default' => 'category', 'choices' => advercio_np_section_types() ),
						'title'      => array( 'type' => 'text', 'label' => __( 'Heading (empty = category name / default)', 'advercio-news-portal-theme' ), 'default' => '' ),
						'category'   => array( 'type' => 'category', 'label' => __( 'Category', 'advercio-news-portal-theme' ), 'default' => 0 ),
						'source'     => array(
							'type'    => 'select',
							'label'   => __( 'Posts', 'advercio-news-portal-theme' ),
							'default' => 'category',
							'choices' => array(
								'category' => __( 'Latest from category', 'advercio-news-portal-theme' ),
								'manual'   => __( 'Manually selected', 'advercio-news-portal-theme' ),
							),
						),
						'manual_ids' => array( 'type' => 'posts', 'label' => __( 'Selected posts', 'advercio-news-portal-theme' ), 'default' => array() ),
						'icon'       => array( 'type' => 'icon', 'label' => __( 'Heading icon', 'advercio-news-portal-theme' ), 'default' => '' ),
						'limit'      => array( 'type' => 'number', 'label' => __( 'Number of posts', 'advercio-news-portal-theme' ), 'default' => 3, 'min' => 1, 'max' => 20 ),
						'layout'     => array(
							'type'    => 'select',
							'label'   => __( 'Layout', 'advercio-news-portal-theme' ),
							'default' => 'lead-bullets',
							'choices' => array(
								'lead-bullets' => __( 'Lead story + bullet headlines (mobile: thumbnail rows)', 'advercio-news-portal-theme' ),
								'lead-list' => __( 'Lead story + headline list', 'advercio-news-portal-theme' ),
								'lead-grid' => __( 'Lead story + thumbnail grid', 'advercio-news-portal-theme' ),
								'grid'      => __( 'Thumbnail grid', 'advercio-news-portal-theme' ),
								'list'      => __( 'Thumbnail list', 'advercio-news-portal-theme' ),
							),
						),
						'width'      => array(
							'type'    => 'select',
							'label'   => __( 'Desktop width', 'advercio-news-portal-theme' ),
							'default' => 'quarter',
							'choices' => array(
								'full'         => __( 'Full width', 'advercio-news-portal-theme' ),
								'two-thirds'   => __( 'Two thirds', 'advercio-news-portal-theme' ),
								'half'         => __( 'Half', 'advercio-news-portal-theme' ),
								'wide-third'   => __( 'Wide third (9/24)', 'advercio-news-portal-theme' ),
								'third'        => __( 'One third', 'advercio-news-portal-theme' ),
								'narrow-third' => __( 'Narrow third (7/24)', 'advercio-news-portal-theme' ),
								'quarter'      => __( 'One quarter', 'advercio-news-portal-theme' ),
							),
						),
						'show_excerpt' => array( 'type' => 'checkbox', 'label' => __( 'Excerpt on lead story', 'advercio-news-portal-theme' ), 'default' => true ),
						'background' => array(
							'type'    => 'select',
							'label'   => __( 'Background', 'advercio-news-portal-theme' ),
							'default' => 'default',
							'choices' => array(
								'default' => __( 'Default', 'advercio-news-portal-theme' ),
								'light'   => __( 'Light grey band', 'advercio-news-portal-theme' ),
								'navy'    => __( 'Navy band', 'advercio-news-portal-theme' ),
							),
						),
						'more_label' => array( 'type' => 'text', 'label' => __( '“More” link text (empty = default)', 'advercio-news-portal-theme' ), 'default' => '' ),
						// v1.2.0 appearance options. Empty = original design.
						'subtitle'       => array( 'type' => 'text', 'label' => __( 'Subtitle under the heading (optional)', 'advercio-news-portal-theme' ), 'default' => '' ),
						'show_on'        => array(
							'type'    => 'select',
							'label'   => __( 'Show on', 'advercio-news-portal-theme' ),
							'default' => 'all',
							'choices' => array(
								'all'     => __( 'All devices', 'advercio-news-portal-theme' ),
								'desktop' => __( 'Desktop & tablet only', 'advercio-news-portal-theme' ),
								'mobile'  => __( 'Phones only', 'advercio-news-portal-theme' ),
							),
						),
						'heading_style'  => array(
							'type'    => 'select',
							'label'   => __( 'Heading style', 'advercio-news-portal-theme' ),
							'default' => 'theme',
							'choices' => array(
								'theme'      => __( 'Same as all sections', 'advercio-news-portal-theme' ),
								'original'   => __( 'Original', 'advercio-news-portal-theme' ),
								'underlined' => __( 'Underlined title', 'advercio-news-portal-theme' ),
								'accent'     => __( 'Accent border', 'advercio-news-portal-theme' ),
								'minimal'    => __( 'Minimal', 'advercio-news-portal-theme' ),
							),
						),
						'bg_color'       => array( 'type' => 'color', 'label' => __( 'Background colour (optional)', 'advercio-news-portal-theme' ), 'default' => '' ),
						'spacing_top'    => array( 'type' => 'number', 'label' => __( 'Extra space above (px, empty = default)', 'advercio-news-portal-theme' ), 'default' => '', 'min' => 0, 'max' => 120 ),
						'spacing_bottom' => array( 'type' => 'number', 'label' => __( 'Extra space below (px, empty = default)', 'advercio-news-portal-theme' ), 'default' => '', 'min' => 0, 'max' => 120 ),
						'columns'        => array(
							'type'    => 'select',
							'label'   => __( 'Grid columns on desktop', 'advercio-news-portal-theme' ),
							'default' => '',
							'choices' => array(
								''  => __( 'Automatic', 'advercio-news-portal-theme' ),
								'1' => '1',
								'2' => '2',
								'3' => '3',
								'4' => '4',
							),
						),
						'image_position' => array(
							'type'    => 'select',
							'label'   => __( 'Thumbnail position in lists', 'advercio-news-portal-theme' ),
							'default' => '',
							'choices' => array(
								''      => __( 'Default (left)', 'advercio-news-portal-theme' ),
								'right' => __( 'Right', 'advercio-news-portal-theme' ),
								'none'  => __( 'No thumbnails', 'advercio-news-portal-theme' ),
							),
						),
						'content_width'  => array( 'type' => 'number', 'label' => __( 'Maximum content width of full-width sections (px, empty = site width)', 'advercio-news-portal-theme' ), 'default' => '', 'min' => 600, 'max' => 1600 ),
					),
				),
			),
		),
		'media'     => array(
			'title'  => __( 'Video, Gallery & Special', 'advercio-news-portal-theme' ),
			'fields' => array(
				'video_title'      => array( 'type' => 'text', 'label' => __( 'Video section heading', 'advercio-news-portal-theme' ), 'default' => 'वीडियो' ),
				'video_source'     => array( 'type' => 'select', 'label' => __( 'Video posts source', 'advercio-news-portal-theme' ), 'default' => 'auto', 'choices' => array( 'auto' => __( 'Posts that have a video (video URL or video format)', 'advercio-news-portal-theme' ) ) + advercio_np_source_choices( false ) ),
				'video_category'   => array( 'type' => 'category', 'label' => __( 'Video category', 'advercio-news-portal-theme' ), 'default' => 0, 'description' => __( 'Also used for the “View all” link and the mobile “Videos” tab.', 'advercio-news-portal-theme' ) ),
				'video_ids'        => array( 'type' => 'posts', 'label' => __( 'Selected video posts', 'advercio-news-portal-theme' ), 'default' => array() ),
				'video_count'      => array( 'type' => 'number', 'label' => __( 'Number of videos', 'advercio-news-portal-theme' ), 'default' => 4, 'min' => 1, 'max' => 12 ),
				'video_play'       => array(
					'type'    => 'select',
					'label'   => __( 'Play button action', 'advercio-news-portal-theme' ),
					'default' => 'inline',
					'choices' => array(
						'inline' => __( 'Play inline on the homepage', 'advercio-news-portal-theme' ),
						'post'   => __( 'Open the video article', 'advercio-news-portal-theme' ),
					),
				),
				'gallery_title'    => array( 'type' => 'text', 'label' => __( 'Gallery section heading', 'advercio-news-portal-theme' ), 'default' => 'फोटो गैलरी' ),
				'gallery_source'   => array( 'type' => 'select', 'label' => __( 'Gallery posts source', 'advercio-news-portal-theme' ), 'default' => 'auto', 'choices' => array( 'auto' => __( 'Posts with gallery / image format', 'advercio-news-portal-theme' ) ) + advercio_np_source_choices( false ) ),
				'gallery_category' => array( 'type' => 'category', 'label' => __( 'Gallery category', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'gallery_ids'      => array( 'type' => 'posts', 'label' => __( 'Selected gallery posts', 'advercio-news-portal-theme' ), 'default' => array() ),
				'gallery_count'    => array( 'type' => 'number', 'label' => __( 'Number of gallery items', 'advercio-news-portal-theme' ), 'default' => 5, 'min' => 1, 'max' => 12 ),
				'special_title'    => array( 'type' => 'text', 'label' => __( 'Special section heading', 'advercio-news-portal-theme' ), 'default' => 'विशेष' ),
				'special_source'   => array( 'type' => 'select', 'label' => __( 'Special posts source', 'advercio-news-portal-theme' ), 'default' => 'category', 'choices' => advercio_np_source_choices( false ) ),
				'special_category' => array( 'type' => 'category', 'label' => __( 'Special category', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'special_ids'      => array( 'type' => 'posts', 'label' => __( 'Selected special posts', 'advercio-news-portal-theme' ), 'default' => array() ),
				'special_count'    => array( 'type' => 'number', 'label' => __( 'Number of special items', 'advercio-news-portal-theme' ), 'default' => 4, 'min' => 1, 'max' => 12 ),
			),
		),
		'banner'    => array(
			'title'  => __( 'Campaign Banner', 'advercio-news-portal-theme' ),
			'fields' => array(
				'enabled'       => array( 'type' => 'checkbox', 'label' => __( 'Show campaign banner', 'advercio-news-portal-theme' ), 'default' => false ),
				'image_desktop' => array( 'type' => 'image', 'label' => __( 'Desktop image', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'image_mobile'  => array( 'type' => 'image', 'label' => __( 'Mobile image (optional)', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'headline'      => array( 'type' => 'text', 'label' => __( 'Headline', 'advercio-news-portal-theme' ), 'default' => '' ),
				'description'   => array( 'type' => 'textarea', 'label' => __( 'Sub-heading / description', 'advercio-news-portal-theme' ), 'default' => '', 'description' => __( 'Second line, e.g. a date range.', 'advercio-news-portal-theme' ) ),
				'tagline'       => array( 'type' => 'text', 'label' => __( 'Tagline (accent colour)', 'advercio-news-portal-theme' ), 'default' => '' ),
				'decoration'    => array( 'type' => 'checkbox', 'label' => __( 'Show flag decoration on the text banner', 'advercio-news-portal-theme' ), 'default' => true ),
				'button'        => array( 'type' => 'text', 'label' => __( 'Button text', 'advercio-news-portal-theme' ), 'default' => '' ),
				'url'           => array( 'type' => 'url', 'label' => __( 'Destination URL', 'advercio-news-portal-theme' ), 'default' => '' ),
				'new_tab'       => array( 'type' => 'checkbox', 'label' => __( 'Open in new tab', 'advercio-news-portal-theme' ), 'default' => false ),
			),
		),
		'footer'    => array(
			'title'  => __( 'Footer & Contact', 'advercio-news-portal-theme' ),
			'fields' => array(
				'logo'          => array( 'type' => 'image', 'label' => __( 'Footer logo (empty = header logo)', 'advercio-news-portal-theme' ), 'default' => 0 ),
				'about'         => array( 'type' => 'textarea', 'label' => __( 'About text', 'advercio-news-portal-theme' ), 'default' => '' ),
				'address'       => array( 'type' => 'textarea', 'label' => __( 'Address', 'advercio-news-portal-theme' ), 'default' => '' ),
				'phone'         => array( 'type' => 'text', 'label' => __( 'Phone', 'advercio-news-portal-theme' ), 'default' => '' ),
				'email'         => array( 'type' => 'email', 'label' => __( 'Email', 'advercio-news-portal-theme' ), 'default' => '' ),
				'quick_title'   => array( 'type' => 'text', 'label' => __( 'Quick links heading', 'advercio-news-portal-theme' ), 'default' => 'त्वरित लिंक' ),
				'important_title' => array( 'type' => 'text', 'label' => __( 'Important links heading', 'advercio-news-portal-theme' ), 'default' => 'महत्वपूर्ण लिंक' ),
				'contact_title' => array( 'type' => 'text', 'label' => __( 'Contact heading', 'advercio-news-portal-theme' ), 'default' => 'संपर्क करें' ),
				'connect_title' => array( 'type' => 'text', 'label' => __( 'Social links heading', 'advercio-news-portal-theme' ), 'default' => 'हमसे जुड़ें' ),
				'rss'           => array( 'type' => 'checkbox', 'label' => __( 'Show RSS feed icon with social links', 'advercio-news-portal-theme' ), 'default' => true ),
				'newsletter_enabled' => array( 'type' => 'checkbox', 'label' => __( 'Show newsletter form', 'advercio-news-portal-theme' ), 'default' => false ),
				'newsletter_title'   => array( 'type' => 'text', 'label' => __( 'Newsletter heading', 'advercio-news-portal-theme' ), 'default' => 'समाचार अपडेट प्राप्त करें' ),
				'newsletter_shortcode' => array( 'type' => 'text', 'label' => __( 'Newsletter form shortcode', 'advercio-news-portal-theme' ), 'default' => '', 'description' => __( 'Shortcode from your newsletter / forms plugin, e.g. [mc4wp_form]. Takes priority over the action URL.', 'advercio-news-portal-theme' ) ),
				'newsletter_action'  => array( 'type' => 'url', 'label' => __( 'Newsletter form action URL', 'advercio-news-portal-theme' ), 'default' => '', 'description' => __( 'Used for a simple email form that posts to an external provider.', 'advercio-news-portal-theme' ) ),
				'copyright'     => array( 'type' => 'text', 'label' => __( 'Copyright text', 'advercio-news-portal-theme' ), 'default' => '', 'description' => __( 'Use {year} for the current year. Empty = “© {year} Site name”.', 'advercio-news-portal-theme' ) ),
				'powered_by'    => array( 'type' => 'checkbox', 'label' => __( 'Show “Powered by Advercio”', 'advercio-news-portal-theme' ), 'default' => true ),
			),
		),
		'social'    => array(
			'title'  => __( 'Social Media', 'advercio-news-portal-theme' ),
			'fields' => array(
				'youtube'   => array( 'type' => 'url', 'label' => 'YouTube', 'default' => '' ),
				'facebook'  => array( 'type' => 'url', 'label' => 'Facebook', 'default' => '' ),
				'x'         => array( 'type' => 'url', 'label' => 'X (Twitter)', 'default' => '' ),
				'instagram' => array( 'type' => 'url', 'label' => 'Instagram', 'default' => '' ),
				'whatsapp'  => array( 'type' => 'url', 'label' => 'WhatsApp', 'default' => '' ),
				'telegram'  => array( 'type' => 'url', 'label' => 'Telegram', 'default' => '' ),
				'linkedin'  => array( 'type' => 'url', 'label' => 'LinkedIn', 'default' => '' ),
				'koo'       => array( 'type' => 'url', 'label' => 'Koo', 'default' => '' ),
				'share_buttons' => array( 'type' => 'checkbox', 'label' => __( 'Show share buttons on articles', 'advercio-news-portal-theme' ), 'default' => true ),
			),
		),
		'mobile'    => array(
			'title'  => __( 'Mobile Navigation', 'advercio-news-portal-theme' ),
			'fields' => array(
				'bottom_nav' => array( 'type' => 'checkbox', 'label' => __( 'Show fixed bottom navigation on mobile', 'advercio-news-portal-theme' ), 'default' => true ),
				'items'      => array(
					'type'    => 'repeater',
					'label'   => __( 'Bottom navigation items (max 5)', 'advercio-news-portal-theme' ),
					'max'     => 5,
					'default' => array(),
					'fields'  => array(
						'label'  => array( 'type' => 'text', 'label' => __( 'Label', 'advercio-news-portal-theme' ), 'default' => '' ),
						'icon'   => array( 'type' => 'icon', 'label' => __( 'Icon', 'advercio-news-portal-theme' ), 'default' => 'home' ),
						'target' => array(
							'type'    => 'select',
							'label'   => __( 'Destination', 'advercio-news-portal-theme' ),
							'default' => 'home',
							'choices' => array(
								'home'    => __( 'Homepage', 'advercio-news-portal-theme' ),
								'video'   => __( 'Video category', 'advercio-news-portal-theme' ),
								'gallery' => __( 'Gallery category', 'advercio-news-portal-theme' ),
								'special' => __( 'Special category', 'advercio-news-portal-theme' ),
								'latest'  => __( 'Latest updates (posts page)', 'advercio-news-portal-theme' ),
								'url'     => __( 'Custom URL', 'advercio-news-portal-theme' ),
							),
						),
						'url'    => array( 'type' => 'url', 'label' => __( 'Custom URL', 'advercio-news-portal-theme' ), 'default' => '' ),
					),
				),
			),
		),
		'ads'       => array(
			'title'       => __( 'Advertisements', 'advercio-news-portal-theme' ),
			'description' => __( 'Each placement renders only in its own location. Leave disabled or empty to render nothing (no empty boxes).', 'advercio-news-portal-theme' ),
			'fields'      => array(
				'header'         => array( 'type' => 'group', 'label' => __( 'Header (beside branding)', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
				'home_top'       => array( 'type' => 'group', 'label' => __( 'Homepage top (below ticker)', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
				'home_between'   => array( 'type' => 'group', 'label' => __( 'Homepage between sections (add “Advertisement” sections in Homepage Layout)', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
				'sidebar'        => array( 'type' => 'group', 'label' => __( 'Sidebar', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
				'article_top'    => array( 'type' => 'group', 'label' => __( 'Article top', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
				'article_middle' => array(
					'type'   => 'group',
					'label'  => __( 'Article middle', 'advercio-news-portal-theme' ),
					'fields' => $ad_slot_fields + array(
						'paragraph' => array( 'type' => 'number', 'label' => __( 'Insert after paragraph', 'advercio-news-portal-theme' ), 'default' => 3, 'min' => 1, 'max' => 50 ),
					),
				),
				'article_bottom' => array( 'type' => 'group', 'label' => __( 'Article bottom', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
				'mobile_top'     => array( 'type' => 'group', 'label' => __( 'Mobile (below mobile header)', 'advercio-news-portal-theme' ), 'fields' => $ad_slot_fields ),
			),
		),
		'design'    => array(
			'title'  => __( 'Design Tokens', 'advercio-news-portal-theme' ),
			'fields' => array(
				'navy'    => array( 'type' => 'color', 'label' => __( 'Navy (primary)', 'advercio-news-portal-theme' ), 'default' => '#142B45' ),
				'saffron' => array( 'type' => 'color', 'label' => __( 'Saffron (accent)', 'advercio-news-portal-theme' ), 'default' => '#ED7015' ),
				'red'     => array( 'type' => 'color', 'label' => __( 'Deep red (breaking)', 'advercio-news-portal-theme' ), 'default' => '#A51D16' ),
				'bg'      => array( 'type' => 'color', 'label' => __( 'Light background', 'advercio-news-portal-theme' ), 'default' => '#F7F8FA' ),
				'text'    => array( 'type' => 'color', 'label' => __( 'Primary text', 'advercio-news-portal-theme' ), 'default' => '#17212B' ),
				'muted'   => array( 'type' => 'color', 'label' => __( 'Secondary text', 'advercio-news-portal-theme' ), 'default' => '#68717D' ),
				'container' => array( 'type' => 'number', 'label' => __( 'Content width (px)', 'advercio-news-portal-theme' ), 'default' => 1120, 'min' => 960, 'max' => 1600 ),
			),
		),
	);

	/**
	 * Filter the settings schema (e.g. for Advercio plugins to add fields).
	 *
	 * @param array $schema Settings schema.
	 */
	$schema = apply_filters( 'advercio_np_settings_schema', $schema );

	return $schema;
}

/**
 * Default values for a list of fields.
 *
 * @param array $fields Field definitions.
 * @return array
 */
function advercio_np_field_defaults( $fields ) {
	$out = array();
	foreach ( $fields as $key => $field ) {
		if ( 'group' === $field['type'] ) {
			$out[ $key ] = advercio_np_field_defaults( $field['fields'] );
		} else {
			$out[ $key ] = isset( $field['default'] ) ? $field['default'] : '';
		}
	}
	return $out;
}

/**
 * Full default settings, including seeded repeaters.
 *
 * Repeater defaults are seeded by category *slug* lookups at runtime so no
 * category IDs are ever hardcoded: unmatched slugs simply produce no item.
 *
 * @return array
 */
function advercio_np_default_settings() {
	$defaults = array();
	foreach ( advercio_np_settings_schema() as $section => $def ) {
		$defaults[ $section ] = advercio_np_field_defaults( $def['fields'] );
	}

	// First-run defaults are derived from the site's real categories (most
	// used first), never from hardcoded IDs. Once settings are saved, the
	// stored lists replace these entirely.
	$top_categories = advercio_np_default_categories();
	$row_defaults   = advercio_np_field_defaults( advercio_np_settings_schema()['sections']['fields']['items']['fields'] );

	foreach ( $top_categories as $term ) {
		$defaults['shortcuts']['items'][] = array(
			'enabled'  => true,
			'category' => (int) $term->term_id,
			'label'    => '',
			'icon'     => advercio_np_category_icon_guess( $term ),
			'url'      => '',
		);
	}

	$sections   = array();
	$sections[] = array_merge( $row_defaults, array( 'type' => 'featured' ) );
	$sections[] = array_merge( $row_defaults, array( 'type' => 'shortcuts' ) );
	// Reference composition: a row of four category blocks, then a row with
	// video (9/24), special (8/24) and the campaign box (7/24).
	foreach ( array_slice( $top_categories, 0, 4 ) as $term ) {
		$sections[] = array_merge(
			$row_defaults,
			array(
				'type'     => 'category',
				'category' => (int) $term->term_id,
				'icon'     => advercio_np_category_icon_guess( $term ),
			)
		);
	}
	if ( ! $top_categories ) {
		$sections[] = array_merge( $row_defaults, array( 'type' => 'latest', 'limit' => 6, 'layout' => 'grid', 'width' => 'full' ) );
	}
	$sections[] = array_merge( $row_defaults, array( 'type' => 'video', 'width' => 'wide-third', 'icon' => 'play-circle' ) );
	$sections[] = array_merge( $row_defaults, array( 'type' => 'special', 'width' => 'third', 'icon' => 'image-solid', 'limit' => 2 ) );
	$sections[] = array_merge( $row_defaults, array( 'type' => 'banner', 'width' => 'narrow-third' ) );

	$defaults['sections']['items'] = $sections;

	$defaults['mobile']['items'] = array(
		array( 'label' => 'होम', 'icon' => 'home', 'target' => 'home' ),
		array( 'label' => 'वीडियो', 'icon' => 'circle-play', 'target' => 'video' ),
		array( 'label' => 'फोटो गैलरी', 'icon' => 'image', 'target' => 'gallery' ),
		array( 'label' => 'विशेष', 'icon' => 'book', 'target' => 'special' ),
		array( 'label' => 'अपडेट', 'icon' => 'bell', 'target' => 'latest' ),
	);

	/**
	 * Filter default settings.
	 *
	 * @param array $defaults Defaults.
	 */
	return apply_filters( 'advercio_np_default_settings', $defaults );
}

/**
 * Suggest an icon for a category from its slug or name. Only used to seed
 * first-run defaults; administrators can change every icon.
 *
 * @param WP_Term $term Category.
 * @return string Icon name.
 */
function advercio_np_category_icon_guess( $term ) {
	$map  = array(
		'flag-solid'   => array( 'rashtra', 'nation', 'राष्ट्र', 'desh', 'देश' ),
		'people-solid' => array( 'samaj', 'society', 'समाज' ),
		'temple-solid' => array( 'sanskriti', 'culture', 'संस्कृति' ),
		'mortarboard'  => array( 'shiksha', 'education', 'शिक्षा' ),
		'om'           => array( 'dharm', 'dharma', 'religion', 'धर्म' ),
		'state-map'    => array( 'pradesh', 'state', 'प्रदेश', 'awadh', 'अवध' ),
		'book-solid'   => array( 'vichar', 'opinion', 'विचार', 'lekh', 'लेख' ),
		'image-solid'  => array( 'vishesh', 'special', 'विशेष', 'gallery', 'गैलरी' ),
		'play-circle'  => array( 'video', 'वीडियो' ),
		'mic'          => array( 'media', 'मीडिया' ),
	);
	$hay  = strtolower( rawurldecode( $term->slug ) ) . ' ' . $term->name;
	$icon = 'news';
	foreach ( $map as $name => $needles ) {
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $hay, $needle ) ) {
				$icon = $name;
				break 2;
			}
		}
	}
	/**
	 * Filter the icon suggested for a category on first run.
	 *
	 * @param string  $icon Icon name.
	 * @param WP_Term $term Category.
	 */
	return apply_filters( 'advercio_np_category_icon', $icon, $term );
}

/**
 * The most used categories, excluding the default “Uncategorized” category.
 *
 * @return WP_Term[]
 */
function advercio_np_default_categories() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => 8,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Get merged settings (stored values over defaults). Cached per request.
 *
 * @param bool $refresh Force reload.
 * @return array
 */
function advercio_np_settings( $refresh = false ) {
	static $settings = null;
	if ( null === $settings || $refresh ) {
		$stored   = get_option( ADVERCIO_NP_OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$settings = advercio_np_merge_settings( advercio_np_default_settings(), $stored );
	}
	return $settings;
}

/**
 * Merge stored settings over defaults, one level of sections deep plus groups.
 * Repeaters are replaced wholesale when stored.
 *
 * @param array $defaults Defaults.
 * @param array $stored   Stored values.
 * @return array
 */
function advercio_np_merge_settings( $defaults, $stored ) {
	foreach ( $stored as $key => $value ) {
		if ( ! array_key_exists( $key, $defaults ) ) {
			continue;
		}
		if ( is_array( $value ) && is_array( $defaults[ $key ] ) && ! wp_is_numeric_array( $defaults[ $key ] ) && ! wp_is_numeric_array( $value ) ) {
			$defaults[ $key ] = advercio_np_merge_settings( $defaults[ $key ], $value );
		} else {
			$defaults[ $key ] = $value;
		}
	}
	return $defaults;
}

/**
 * Read a setting by dotted path, e.g. 'ticker.count' or 'ads.header.code'.
 *
 * @param string $path    Dotted path.
 * @param mixed  $fallback Fallback.
 * @return mixed
 */
function advercio_np_get_setting( $path, $fallback = null ) {
	$value = advercio_np_settings();
	foreach ( explode( '.', $path ) as $segment ) {
		if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
			return $fallback;
		}
		$value = $value[ $segment ];
	}
	/**
	 * Filter any individual setting value.
	 *
	 * @param mixed  $value Value.
	 * @param string $path  Dotted path.
	 */
	return apply_filters( 'advercio_np_setting', $value, $path );
}

/**
 * Sanitise a full settings submission against the schema.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function advercio_np_sanitize_settings( $input ) {
	$input  = is_array( $input ) ? $input : array();
	$clean  = array();
	$schema = advercio_np_settings_schema();

	foreach ( $schema as $section => $def ) {
		$raw               = isset( $input[ $section ] ) && is_array( $input[ $section ] ) ? $input[ $section ] : array();
		$clean[ $section ] = advercio_np_sanitize_fields( $def['fields'], $raw );
	}

	return $clean;
}

/**
 * Sanitise a set of fields.
 *
 * @param array $fields Field definitions.
 * @param array $raw    Raw values.
 * @return array
 */
function advercio_np_sanitize_fields( $fields, $raw ) {
	$out = array();
	foreach ( $fields as $key => $field ) {
		$value       = isset( $raw[ $key ] ) ? $raw[ $key ] : null;
		$out[ $key ] = advercio_np_sanitize_field( $field, $value );
	}
	return $out;
}

/**
 * Sanitise one field value according to its type.
 *
 * @param array $field Field definition.
 * @param mixed $value Raw value (null when absent from the submission).
 * @return mixed
 */
function advercio_np_sanitize_field( $field, $value ) {
	$default = isset( $field['default'] ) ? $field['default'] : '';

	switch ( $field['type'] ) {
		case 'checkbox':
			return ! empty( $value ) && '0' !== $value;

		case 'number':
			if ( null === $value || '' === $value || ! is_numeric( $value ) ) {
				return $default;
			}
			$num = (int) $value;
			if ( isset( $field['min'] ) ) {
				$num = max( (int) $field['min'], $num );
			}
			if ( isset( $field['max'] ) ) {
				$num = min( (int) $field['max'], $num );
			}
			return $num;

		case 'select':
		case 'icon':
			$choices = 'icon' === $field['type'] ? advercio_np_icon_choices() : $field['choices'];
			$value   = is_string( $value ) ? $value : '';
			return array_key_exists( $value, $choices ) ? $value : $default;

		case 'category':
			$id = absint( $value );
			return ( $id && term_exists( $id, 'category' ) ) ? $id : 0;

		case 'image':
			$id = absint( $value );
			return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;

		case 'posts':
			return advercio_np_sanitize_id_list( $value );

		case 'url':
			return is_string( $value ) ? esc_url_raw( trim( $value ), array( 'http', 'https', 'mailto', 'tel' ) ) : '';

		case 'email':
			return is_string( $value ) ? sanitize_email( $value ) : '';

		case 'color':
			$color = is_string( $value ) ? sanitize_hex_color( $value ) : null;
			return $color ? $color : $default;

		case 'textarea':
			return is_string( $value ) ? sanitize_textarea_field( $value ) : '';

		case 'code':
			if ( ! is_string( $value ) ) {
				return '';
			}
			// Raw ad scripts only for users trusted with unfiltered HTML.
			return current_user_can( 'unfiltered_html' ) ? trim( $value ) : wp_kses_post( trim( $value ) );

		case 'group':
			return advercio_np_sanitize_fields( $field['fields'], is_array( $value ) ? $value : array() );

		case 'repeater':
			$rows = array();
			if ( is_array( $value ) ) {
				foreach ( $value as $row ) {
					if ( ! is_array( $row ) || ! empty( $row['__template'] ) ) {
						continue;
					}
					$rows[] = advercio_np_sanitize_fields( $field['fields'], $row );
				}
			}
			if ( ! empty( $field['max'] ) ) {
				$rows = array_slice( $rows, 0, (int) $field['max'] );
			}
			return $rows;

		case 'text':
		default:
			return is_string( $value ) ? sanitize_text_field( $value ) : ( is_string( $default ) ? '' : $default );
	}
}

/**
 * Normalise a list of post IDs (array or comma-separated string).
 *
 * @param mixed $value Raw value.
 * @return int[]
 */
function advercio_np_sanitize_id_list( $value ) {
	if ( is_string( $value ) ) {
		$value = preg_split( '/[\s,]+/', $value );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
}
