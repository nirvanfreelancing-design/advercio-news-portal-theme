<?php
/**
 * Dynamic content engine.
 *
 * All homepage modules obtain posts through advercio_np_query_posts(), which:
 *  - only returns published, non-password-protected posts;
 *  - resolves sources (manual, flagged, category, sticky, latest, auto video/gallery);
 *  - de-duplicates stories across homepage sections when enabled;
 *  - caches the resulting post IDs in transients keyed on a global cache
 *    version that is bumped whenever relevant content or settings change.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/** Post meta keys owned by the theme. */
const ADVERCIO_NP_META_FEATURED = '_advercio_np_featured';
const ADVERCIO_NP_META_PRIORITY = '_advercio_np_featured_priority';
const ADVERCIO_NP_META_BREAKING = '_advercio_np_breaking';
const ADVERCIO_NP_META_VIDEO    = '_advercio_np_video_url';
const ADVERCIO_NP_META_DURATION = '_advercio_np_video_duration';

/* -------------------------------------------------------------------------
 * Cache versioning
 * ---------------------------------------------------------------------- */

/**
 * Current cache version.
 *
 * @return int
 */
function advercio_np_cache_version() {
	return (int) get_option( 'advercio_np_cache_version', 1 );
}

/**
 * Invalidate all theme query caches by bumping the version. Old transients
 * become unreachable and expire on their own TTL.
 */
function advercio_np_flush_cache() {
	// Always bump: caches may be written concurrently by other PHP processes,
	// so skipping a bump (e.g. "once per request") can leave stale listings.
	update_option( 'advercio_np_cache_version', advercio_np_cache_version() + 1, true );

	/**
	 * Fires after the theme's content cache is invalidated. Page-cache plugins
	 * can hook here to purge the homepage.
	 */
	do_action( 'advercio_np_cache_flushed' );
}

/**
 * Flush on post changes that can affect public listings.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       Post.
 */
function advercio_np_flush_on_transition( $new_status, $old_status, $post ) {
	if ( 'publish' === $new_status || 'publish' === $old_status ) {
		if ( is_post_type_viewable( $post->post_type ) && ! wp_is_post_revision( $post ) ) {
			advercio_np_flush_cache();
		}
	}
}
add_action( 'transition_post_status', 'advercio_np_flush_on_transition', 10, 3 );

/**
 * Flush when a published post is edited (title, thumbnail, terms, meta…).
 *
 * @param int $post_id Post ID.
 */
function advercio_np_flush_on_post_change( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( 'publish' === get_post_status( $post_id ) ) {
		advercio_np_flush_cache();
	}
}
add_action( 'save_post', 'advercio_np_flush_on_post_change' );
add_action( 'deleted_post', 'advercio_np_flush_on_post_change' );
add_action( 'set_object_terms', 'advercio_np_flush_on_post_change' );

/**
 * Flush on meta that affects display (thumbnail, theme flags).
 *
 * @param int    $meta_id  Meta ID.
 * @param int    $post_id  Post ID.
 * @param string $meta_key Meta key.
 */
function advercio_np_flush_on_meta( $meta_id, $post_id, $meta_key ) {
	$keys = array( '_thumbnail_id', ADVERCIO_NP_META_FEATURED, ADVERCIO_NP_META_PRIORITY, ADVERCIO_NP_META_BREAKING, ADVERCIO_NP_META_VIDEO );
	if ( in_array( $meta_key, $keys, true ) && 'publish' === get_post_status( $post_id ) ) {
		advercio_np_flush_cache();
	}
}
add_action( 'added_post_meta', 'advercio_np_flush_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'advercio_np_flush_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'advercio_np_flush_on_meta', 10, 3 );

foreach ( array( 'created_category', 'edited_category', 'delete_category', 'update_option_' . ADVERCIO_NP_OPTION, 'update_option_sticky_posts', 'switch_theme' ) as $advercio_np_hook ) {
	add_action( $advercio_np_hook, 'advercio_np_flush_cache' );
}
unset( $advercio_np_hook );

/* -------------------------------------------------------------------------
 * Duplicate tracking for one homepage render
 * ---------------------------------------------------------------------- */

/**
 * Get or add post IDs already shown on this page.
 *
 * @param int[]|null $add IDs to add.
 * @return int[]
 */
function advercio_np_seen( $add = null ) {
	static $seen = array();
	if ( is_array( $add ) ) {
		$seen = array_values( array_unique( array_merge( $seen, array_map( 'intval', $add ) ) ) );
	}
	return $seen;
}

/* -------------------------------------------------------------------------
 * Query engine
 * ---------------------------------------------------------------------- */

/**
 * Query posts from a source specification.
 *
 * @param array $spec {
 *     @type string $source        manual|flagged|category|sticky|latest|video|gallery.
 *     @type int    $category      Category term ID.
 *     @type int[]  $manual_ids    Ordered IDs for manual source.
 *     @type int    $count         Number of posts.
 *     @type string $flag          Meta key for flagged source.
 *     @type string $order         priority|date|modified.
 *     @type bool   $dedupe        Exclude posts already shown and record these.
 *     @type bool   $require_image Only posts with a featured image.
 *     @type int    $max_age_days  Only posts newer than N days.
 *     @type string $context       Identifier passed to filters.
 * }
 * @return WP_Post[]
 */
function advercio_np_query_posts( $spec ) {
	$spec = wp_parse_args(
		$spec,
		array(
			'source'        => 'latest',
			'category'      => 0,
			'manual_ids'    => array(),
			'count'         => 5,
			'flag'          => ADVERCIO_NP_META_FEATURED,
			'order'         => 'date',
			'dedupe'        => false,
			'require_image' => false,
			'max_age_days'  => 0,
			'context'       => '',
		)
	);

	/**
	 * Filter a content specification before querying.
	 *
	 * @param array $spec Specification.
	 */
	$spec  = apply_filters( 'advercio_np_query_spec', $spec );
	$count = max( 1, (int) $spec['count'] );

	$exclude = ( $spec['dedupe'] && advercio_np_get_setting( 'general.avoid_duplicates' ) ) ? advercio_np_seen() : array();
	$ids     = advercio_np_cached_query_ids( $spec, $count, $exclude );

	if ( $spec['dedupe'] ) {
		advercio_np_seen( $ids );
	}

	if ( ! $ids ) {
		return array();
	}

	_prime_post_caches( $ids, true, true );
	$posts = array_values( array_filter( array_map( 'get_post', $ids ) ) );

	/**
	 * Filter the posts returned for a content specification.
	 *
	 * @param WP_Post[] $posts Posts.
	 * @param array     $spec  Specification.
	 */
	return apply_filters( 'advercio_np_query_posts', $posts, $spec );
}

/**
 * Resolve IDs for a spec, through the transient cache.
 *
 * @param array $spec    Specification.
 * @param int   $count   Count.
 * @param int[] $exclude Excluded IDs.
 * @return int[]
 */
function advercio_np_cached_query_ids( $spec, $count, $exclude ) {
	$ttl = (int) advercio_np_get_setting( 'general.cache_minutes', 10 ) * MINUTE_IN_SECONDS;
	$key = 'anp_q_' . advercio_np_cache_version() . '_' . md5( wp_json_encode( array( $spec, $count, $exclude ) ) );

	if ( $ttl > 0 && ! is_preview() && ! is_customize_preview() ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}

	$ids = advercio_np_resolve_ids( $spec, $count, $exclude );

	if ( $ttl > 0 ) {
		set_transient( $key, $ids, $ttl );
	}
	return $ids;
}

/**
 * Base WP_Query args shared by every theme query.
 *
 * @param int   $count   Posts per page.
 * @param int[] $exclude Excluded IDs.
 * @return array
 */
function advercio_np_base_query_args( $count, $exclude = array() ) {
	return array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'has_password'           => false,
		'posts_per_page'         => $count,
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'fields'                 => 'ids',
		'post__not_in'           => $exclude,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'suppress_filters'       => false,
	);
}

/**
 * Run the actual queries for a spec (uncached).
 *
 * @param array $spec    Specification.
 * @param int   $count   Count.
 * @param int[] $exclude Excluded IDs.
 * @return int[]
 */
function advercio_np_resolve_ids( $spec, $count, $exclude ) {
	$args = advercio_np_base_query_args( $count, $exclude );

	if ( $spec['require_image'] ) {
		$args['meta_query'] = array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}
	if ( $spec['max_age_days'] > 0 ) {
		$args['date_query'] = array( array( 'after' => absint( $spec['max_age_days'] ) . ' days ago' ) );
	}

	switch ( $spec['source'] ) {
		case 'manual':
			$manual = array_values( array_diff( advercio_np_sanitize_id_list( $spec['manual_ids'] ), $exclude ) );
			if ( ! $manual ) {
				return array();
			}
			$args['post__in']       = $manual;
			$args['orderby']        = 'post__in';
			$args['posts_per_page'] = min( $count, count( $manual ) );
			$args['post_type']      = 'any';
			break;

		case 'flagged':
			$args['meta_query']   = isset( $args['meta_query'] ) ? $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			$args['meta_query'][] = array( 'key' => $spec['flag'], 'value' => '1' );
			if ( ADVERCIO_NP_META_FEATURED === $spec['flag'] && 'priority' === $spec['order'] ) {
				$args['meta_query']['anp_priority'] = array( 'key' => ADVERCIO_NP_META_PRIORITY, 'type' => 'NUMERIC' );
				$args['orderby'] = array( 'anp_priority' => 'ASC', 'date' => 'DESC' );
			}
			break;

		case 'category':
			if ( empty( $spec['category'] ) ) {
				return array();
			}
			$args['cat'] = (int) $spec['category'];
			break;

		case 'sticky':
			$sticky = array_values( array_diff( array_map( 'intval', (array) get_option( 'sticky_posts', array() ) ), $exclude ) );
			if ( ! $sticky ) {
				return array();
			}
			$args['post__in'] = $sticky;
			break;

		case 'video':
		case 'gallery':
			return advercio_np_resolve_media_ids( $spec, $args );

		case 'latest':
		default:
			break;
	}

	if ( 'modified' === $spec['order'] && empty( $args['orderby'] ) ) {
		$args['orderby'] = 'modified';
	}

	/**
	 * Filter final WP_Query args for a theme content query.
	 *
	 * @param array $args WP_Query args.
	 * @param array $spec Specification.
	 */
	$args  = apply_filters( 'advercio_np_query_args', $args, $spec );
	$query = new WP_Query( $args );
	$ids   = array_map( 'intval', $query->posts );

	// Manual selection may include non-post types; keep only viewable ones.
	if ( 'manual' === $spec['source'] ) {
		$ids = array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					return is_post_type_viewable( get_post_type( $id ) );
				}
			)
		);
	}
	return $ids;
}

/**
 * “Auto” media sources: posts with a video URL / video format, or gallery/image format.
 *
 * @param array $spec Specification.
 * @param array $args Base args.
 * @return int[]
 */
function advercio_np_resolve_media_ids( $spec, $args ) {
	$count   = (int) $args['posts_per_page'];
	$formats = 'video' === $spec['source'] ? array( 'post-format-video' ) : array( 'post-format-gallery', 'post-format-image' );

	$by_format              = $args;
	$by_format['tax_query'] = array( array( 'taxonomy' => 'post_format', 'field' => 'slug', 'terms' => $formats ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	$ids                    = ( new WP_Query( $by_format ) )->posts;

	if ( 'video' === $spec['source'] ) {
		$by_meta               = $args;
		$by_meta['meta_query'] = array( array( 'key' => ADVERCIO_NP_META_VIDEO, 'value' => '', 'compare' => '!=' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		$ids                   = array_merge( $ids, ( new WP_Query( $by_meta ) )->posts );
	}

	$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) {
		return array();
	}

	// Re-sort the merged set newest first.
	$sorted = new WP_Query(
		array_merge(
			advercio_np_base_query_args( $count ),
			array(
				'post__in' => $ids,
				'orderby'  => 'date',
				'order'    => 'DESC',
			)
		)
	);
	return array_map( 'intval', $sorted->posts );
}

/* -------------------------------------------------------------------------
 * Module data providers
 * ---------------------------------------------------------------------- */

/**
 * Featured slider data.
 *
 * @return array{slides:WP_Post[],supporting:WP_Post[]}
 */
function advercio_np_featured_data() {
	$f = advercio_np_get_setting( 'featured' );

	$slides = advercio_np_query_posts(
		array(
			'source'     => $f['source'],
			'category'   => $f['category'],
			'manual_ids' => $f['manual_ids'],
			'count'      => $f['slides'],
			'flag'       => ADVERCIO_NP_META_FEATURED,
			'order'      => $f['order'],
			'dedupe'     => true,
			'context'    => 'featured',
		)
	);

	// Fallback: newest posts that have an image, so the slider never renders empty
	// while published content exists.
	if ( ! $slides ) {
		$slides = advercio_np_query_posts(
			array(
				'source'        => 'latest',
				'count'         => $f['slides'],
				'require_image' => true,
				'dedupe'        => true,
				'context'       => 'featured-fallback',
			)
		);
	}
	// Last resort on young sites: newest posts even without images (the
	// slide shows a placeholder rather than the module disappearing).
	if ( ! $slides ) {
		$slides = advercio_np_query_posts(
			array(
				'source'  => 'latest',
				'count'   => $f['slides'],
				'dedupe'  => true,
				'context' => 'featured-fallback-any',
			)
		);
	}

	// Without slides the module does not render, so don't claim (and hide
	// from later sections) supporting stories that would never be shown.
	$supporting = array();
	if ( $slides && $f['supporting'] > 0 ) {
		$supporting = advercio_np_query_posts(
			array(
				'source'     => $f['supporting_source'],
				'category'   => $f['supporting_category'],
				'manual_ids' => $f['supporting_ids'],
				'count'      => $f['supporting'],
				'flag'       => ADVERCIO_NP_META_FEATURED,
				'dedupe'     => true,
				'context'    => 'featured-supporting',
			)
		);
	}

	return array(
		'slides'     => $slides,
		'supporting' => $supporting,
	);
}

/**
 * Breaking-news ticker posts. Not de-duplicated: the ticker legitimately
 * repeats the day's top headlines.
 *
 * @return WP_Post[]
 */
function advercio_np_ticker_posts() {
	$t = advercio_np_get_setting( 'ticker' );
	return advercio_np_query_posts(
		array(
			'source'       => $t['source'],
			'category'     => $t['category'],
			'manual_ids'   => $t['manual_ids'],
			'count'        => $t['count'],
			'flag'         => ADVERCIO_NP_META_BREAKING,
			'max_age_days' => $t['max_age'],
			'context'      => 'ticker',
		)
	);
}

/**
 * Posts for a homepage “category” or “latest” section row.
 *
 * @param array $section Section settings row.
 * @return WP_Post[]
 */
function advercio_np_section_posts( $section ) {
	$source = 'latest' === $section['type'] ? 'latest' : $section['source'];
	if ( 'category' === $source && empty( $section['category'] ) ) {
		return array();
	}
	return advercio_np_query_posts(
		array(
			'source'     => $source,
			'category'   => $section['category'],
			'manual_ids' => $section['manual_ids'],
			'count'      => $section['limit'],
			'dedupe'     => true,
			'context'    => 'section',
		)
	);
}

/**
 * Posts for the video / gallery / special modules.
 *
 * @param string $module video|gallery|special.
 * @return WP_Post[]
 */
function advercio_np_media_posts( $module ) {
	$m      = advercio_np_get_setting( 'media' );
	$source = $m[ $module . '_source' ];
	if ( 'auto' === $source ) {
		$source = $module;
	}
	return advercio_np_query_posts(
		array(
			'source'     => $source,
			'category'   => $m[ $module . '_category' ],
			'manual_ids' => $m[ $module . '_ids' ],
			'count'      => $m[ $module . '_count' ],
			'flag'       => ADVERCIO_NP_META_FEATURED,
			'dedupe'     => 'video' !== $module,
			'context'    => $module,
		)
	);
}

/**
 * Link for a media module's “view all”.
 *
 * @param string $module video|gallery|special.
 * @return string URL or ''.
 */
function advercio_np_media_archive_url( $module ) {
	$cat = (int) advercio_np_get_setting( 'media.' . $module . '_category' );
	if ( $cat ) {
		$link = get_category_link( $cat );
		return is_wp_error( $link ) ? '' : $link;
	}
	if ( in_array( $module, array( 'video', 'gallery' ), true ) ) {
		$link = get_post_format_link( 'gallery' === $module ? 'gallery' : 'video' );
		return $link ? $link : '';
	}
	return '';
}

/**
 * Resolved category shortcut items.
 *
 * @return array<int,array{label:string,url:string,icon:string,term_id:int}>
 */
function advercio_np_shortcut_items() {
	$items = array();
	foreach ( (array) advercio_np_get_setting( 'shortcuts.items', array() ) as $row ) {
		if ( empty( $row['enabled'] ) ) {
			continue;
		}
		$term = ! empty( $row['category'] ) ? get_term( (int) $row['category'], 'category' ) : null;
		$term = $term instanceof WP_Term ? $term : null;
		$url  = ! empty( $row['url'] ) ? $row['url'] : ( $term ? get_category_link( $term ) : '' );
		if ( ! $url ) {
			continue;
		}
		$label = '' !== (string) $row['label'] ? $row['label'] : ( $term ? $term->name : '' );
		if ( '' === $label ) {
			continue;
		}
		$items[] = array(
			'label'   => $label,
			'url'     => $url,
			'icon'    => $row['icon'],
			'term_id' => $term ? (int) $term->term_id : 0,
		);
	}
	return apply_filters( 'advercio_np_shortcut_items', $items );
}

/**
 * Resolved mobile bottom navigation items (max 5).
 *
 * @return array<int,array{label:string,url:string,icon:string,active:bool}>
 */
function advercio_np_bottom_nav_items() {
	$items   = array();
	$current = untrailingslashit( home_url( add_query_arg( array() ) ) );

	foreach ( array_slice( (array) advercio_np_get_setting( 'mobile.items', array() ), 0, 5 ) as $row ) {
		$target = isset( $row['target'] ) ? $row['target'] : 'url';
		$active = false;
		switch ( $target ) {
			case 'home':
				$url    = home_url( '/' );
				$active = is_front_page();
				break;
			case 'video':
			case 'gallery':
			case 'special':
				$url    = advercio_np_media_archive_url( $target );
				$cat    = (int) advercio_np_get_setting( 'media.' . $target . '_category' );
				$active = $cat && is_category( $cat );
				break;
			case 'latest':
				$posts_page = (int) get_option( 'page_for_posts' );
				$url        = $posts_page ? get_permalink( $posts_page ) : add_query_arg( 's', '', home_url( '/' ) );
				$active     = is_home() && ! is_front_page();
				break;
			default:
				$url = isset( $row['url'] ) ? $row['url'] : '';
		}
		if ( ! $url || '' === trim( (string) $row['label'] ) ) {
			continue;
		}
		if ( ! $active && 'url' === $target ) {
			$active = untrailingslashit( $url ) === $current;
		}
		$items[] = array(
			'label'  => $row['label'],
			'url'    => $url,
			'icon'   => $row['icon'],
			'active' => $active,
		);
	}
	return apply_filters( 'advercio_np_bottom_nav_items', $items );
}

/* -------------------------------------------------------------------------
 * Video data
 * ---------------------------------------------------------------------- */

/**
 * Find a post's video URL: theme meta, then first embed/video block, then a
 * YouTube/Vimeo URL on its own line in the content.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function advercio_np_video_url( $post ) {
	$url = trim( (string) get_post_meta( $post->ID, ADVERCIO_NP_META_VIDEO, true ) );
	if ( $url ) {
		return $url;
	}
	if ( has_blocks( $post->post_content ) ) {
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( 'core/embed' === $block['blockName'] && ! empty( $block['attrs']['url'] ) && in_array( $block['attrs']['type'] ?? 'video', array( 'video', 'rich' ), true ) ) {
				return $block['attrs']['url'];
			}
			if ( 'core/video' === $block['blockName'] && ! empty( $block['attrs']['id'] ) ) {
				$src = wp_get_attachment_url( (int) $block['attrs']['id'] );
				if ( $src ) {
					return $src;
				}
			}
		}
	}
	if ( preg_match( '#^\s*(https?://(?:www\.)?(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/|vimeo\.com/)\S+)\s*$#mi', $post->post_content, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Extract a YouTube video ID from a URL.
 *
 * @param string $url URL.
 * @return string
 */
function advercio_np_youtube_id( $url ) {
	if ( preg_match( '#(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})#', (string) $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Video presentation data for a post.
 *
 * @param WP_Post $post Post.
 * @return array{url:string,type:string,youtube_id:string,embed:string,duration:string}
 */
function advercio_np_video_data( $post ) {
	$url  = advercio_np_video_url( $post );
	$yt   = advercio_np_youtube_id( $url );
	$type = 'none';
	$html = '';

	if ( $yt ) {
		$type = 'youtube';
		$html = sprintf(
			'<iframe src="%1$s" title="%2$s" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>',
			esc_url( 'https://www.youtube-nocookie.com/embed/' . $yt . '?autoplay=1&rel=0' ),
			esc_attr( get_the_title( $post ) )
		);
	} elseif ( $url && preg_match( '#\.(mp4|webm|ogv|m4v)(\?.*)?$#i', $url ) ) {
		$type = 'file';
		$html = sprintf( '<video src="%s" controls autoplay playsinline preload="metadata"></video>', esc_url( $url ) );
	} elseif ( $url ) {
		$type = 'embed';
		// WP_Embed caches the oEmbed response in post meta for this post.
		$previous        = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$html            = $GLOBALS['wp_embed']->shortcode( array(), $url );
		$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		if ( ! $html || false === strpos( $html, '<iframe' ) ) {
			$type = 'link'; // Not embeddable: the play button opens the article.
			$html = '';
		}
	}

	return array(
		'url'        => $url,
		'type'       => $type,
		'youtube_id' => $yt,
		'embed'      => $html,
		'duration'   => sanitize_text_field( (string) get_post_meta( $post->ID, ADVERCIO_NP_META_DURATION, true ) ),
	);
}

/**
 * Whether the campaign banner is enabled and has an image or a headline.
 *
 * @return bool
 */
function advercio_np_banner_has_content() {
	$banner = advercio_np_get_setting( 'banner' );
	return ! empty( $banner['enabled'] ) && ( ! empty( $banner['image_desktop'] ) || '' !== trim( (string) $banner['headline'] ) );
}
