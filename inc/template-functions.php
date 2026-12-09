<?php
/**
 * Template helpers: dates, view counts, images, cards, breadcrumbs, social.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Dates
 * ---------------------------------------------------------------------- */

/**
 * Hindi month names (index 1–12).
 *
 * @return string[]
 */
function advercio_np_hindi_months() {
	return array( 1 => 'जनवरी', 'फ़रवरी', 'मार्च', 'अप्रैल', 'मई', 'जून', 'जुलाई', 'अगस्त', 'सितंबर', 'अक्टूबर', 'नवंबर', 'दिसंबर' );
}

/**
 * Hindi weekday names (index 0 = Sunday).
 *
 * @return string[]
 */
function advercio_np_hindi_weekdays() {
	return array( 'रविवार', 'सोमवार', 'मंगलवार', 'बुधवार', 'गुरुवार', 'शुक्रवार', 'शनिवार' );
}

/**
 * Convert ASCII digits to Devanagari digits.
 *
 * @param string $text Text.
 * @return string
 */
function advercio_np_devanagari_digits( $text ) {
	return strtr( (string) $text, array( '0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९' ) );
}

/**
 * Format a Unix timestamp in the site timezone, Hindi-aware.
 *
 * @param int  $timestamp    Unix timestamp (UTC).
 * @param bool $with_weekday Prefix weekday.
 * @return string
 */
function advercio_np_format_date( $timestamp, $with_weekday = false ) {
	$timestamp = (int) $timestamp;

	if ( advercio_np_get_setting( 'general.hindi_dates' ) ) {
		$months = advercio_np_hindi_months();
		$out    = wp_date( 'j', $timestamp ) . ' ' . $months[ (int) wp_date( 'n', $timestamp ) ] . ' ' . wp_date( 'Y', $timestamp );
		if ( $with_weekday ) {
			$days = advercio_np_hindi_weekdays();
			$out  = $days[ (int) wp_date( 'w', $timestamp ) ] . ', ' . $out;
		}
	} else {
		$out = wp_date( ( $with_weekday ? 'l, ' : '' ) . get_option( 'date_format' ), $timestamp );
	}

	if ( advercio_np_get_setting( 'general.devanagari_digits' ) ) {
		$out = advercio_np_devanagari_digits( $out );
	}

	/**
	 * Filter formatted dates.
	 *
	 * @param string $out       Formatted date.
	 * @param int    $timestamp Timestamp.
	 */
	return apply_filters( 'advercio_np_format_date', $out, $timestamp );
}

/**
 * Output a <time> element for a post's publication date.
 *
 * @param int|WP_Post|null $post     Post.
 * @param bool             $modified Use modified date instead.
 */
function advercio_np_post_date( $post = null, $modified = false ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return;
	}
	$ts = $modified ? get_post_modified_time( 'U', true, $post ) : get_post_time( 'U', true, $post );
	printf(
		'<time class="anp-date" datetime="%1$s">%2$s</time>',
		esc_attr( $modified ? get_post_modified_time( 'c', true, $post ) : get_post_time( 'c', true, $post ) ),
		esc_html( advercio_np_format_date( $ts ) )
	);
}

/* -------------------------------------------------------------------------
 * View counts — only from a genuine provider.
 * ---------------------------------------------------------------------- */

/**
 * Get a post's view count from the configured provider.
 *
 * Returns null when no reliable provider is configured or available, in which
 * case the theme shows nothing. The theme never estimates views itself.
 *
 * @param int $post_id Post ID.
 * @return int|null
 */
function advercio_np_get_views( $post_id ) {
	$provider = advercio_np_get_setting( 'general.view_provider', 'none' );
	$views    = null;

	if ( 'post-views-counter' === $provider && function_exists( 'pvc_get_post_views' ) ) {
		$views = (int) pvc_get_post_views( $post_id );
	}

	if ( 'filter' === $provider || 'post-views-counter' === $provider ) {
		/**
		 * Provide a genuine view count for a post. Return null for “unknown”.
		 *
		 * @param int|null $views   Current value.
		 * @param int      $post_id Post ID.
		 */
		$views = apply_filters( 'advercio_np_post_views', $views, $post_id );
	}

	return is_numeric( $views ) ? max( 0, (int) $views ) : null;
}

/**
 * Compact number formatting (e.g. 1.2K, 3.4 लाख is not used: keep neutral).
 *
 * @param int $n Number.
 * @return string
 */
function advercio_np_compact_number( $n ) {
	$n = (int) $n;
	if ( $n >= 1000000 ) {
		return number_format_i18n( $n / 1000000, 1 ) . 'M';
	}
	if ( $n >= 1000 ) {
		return number_format_i18n( $n / 1000, 1 ) . 'K';
	}
	return number_format_i18n( $n );
}

/**
 * Output the view count if one exists.
 *
 * @param int $post_id Post ID.
 */
function advercio_np_views( $post_id ) {
	$views = advercio_np_get_views( $post_id );
	if ( null === $views ) {
		return;
	}
	printf(
		'<span class="anp-views">%1$s<span class="screen-reader-text">%2$s</span><span aria-hidden="true">%3$s</span></span>',
		advercio_np_get_icon( 'eye', array( 'size' => 14 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
		/* translators: %s: number of views. */
		esc_html( sprintf( _n( '%s view', '%s views', $views, 'advercio-news-portal-theme' ), number_format_i18n( $views ) ) ),
		esc_html( advercio_np_compact_number( $views ) )
	);
}

/**
 * Meta line: date (+ views).
 *
 * @param int|WP_Post $post Post.
 */
function advercio_np_card_meta( $post ) {
	$post = get_post( $post );
	echo '<div class="anp-meta"><span class="anp-meta__date">';
	advercio_np_icon( 'calendar', array( 'size' => 14 ) );
	advercio_np_post_date( $post );
	echo '</span>';
	if ( function_exists( 'advercio_np_ap' ) && 'show' === advercio_np_ap( 'card_author' ) ) {
		echo '<span class="anp-meta__author">' . esc_html( get_the_author_meta( 'display_name', $post->post_author ) ) . '</span>';
	}
	advercio_np_views( $post->ID );
	echo '</div>';
}

/* -------------------------------------------------------------------------
 * Categories
 * ---------------------------------------------------------------------- */

/**
 * Primary category of a post. Honours Yoast / Rank Math primary category.
 *
 * @param int|WP_Post $post Post.
 * @return WP_Term|null
 */
function advercio_np_primary_category( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}

	$primary_id = 0;
	foreach ( array( '_yoast_wpseo_primary_category', 'rank_math_primary_category' ) as $meta_key ) {
		$primary_id = (int) get_post_meta( $post->ID, $meta_key, true );
		if ( $primary_id ) {
			break;
		}
	}

	/**
	 * Filter the primary category term ID for a post.
	 *
	 * @param int     $primary_id Term ID or 0.
	 * @param WP_Post $post       Post.
	 */
	$primary_id = (int) apply_filters( 'advercio_np_primary_category_id', $primary_id, $post );

	if ( $primary_id ) {
		$term = get_term( $primary_id, 'category' );
		if ( $term instanceof WP_Term && has_term( $term->term_id, 'category', $post ) ) {
			return $term;
		}
	}

	$terms = get_the_category( $post->ID );
	if ( ! $terms ) {
		return null;
	}
	$default = (int) get_option( 'default_category' );
	foreach ( $terms as $term ) {
		if ( (int) $term->term_id !== $default ) {
			return $term;
		}
	}
	return $terms[0];
}

/**
 * Output a category badge link.
 *
 * @param int|WP_Post $post  Post.
 * @param string      $css_class Extra class.
 */
function advercio_np_category_badge( $post, $css_class = '' ) {
	$term = advercio_np_primary_category( $post );
	if ( ! $term ) {
		return;
	}
	printf(
		'<a class="anp-badge %1$s" href="%2$s">%3$s</a>',
		esc_attr( $css_class ),
		esc_url( get_category_link( $term ) ),
		esc_html( $term->name )
	);
}

/* -------------------------------------------------------------------------
 * Images
 * ---------------------------------------------------------------------- */

/**
 * Output a post image with a graceful placeholder when missing.
 *
 * @param int|WP_Post $post Post.
 * @param string      $size Image size.
 * @param array       $args { eager:bool, sizes:string, class:string }.
 */
function advercio_np_post_image( $post, $size = 'anp-card', $args = array() ) {
	$post = get_post( $post );
	$args = wp_parse_args(
		$args,
		array(
			'eager' => false,
			'sizes' => '',
			'class' => '',
		)
	);

	$attr = array(
		'class'    => trim( 'anp-img ' . $args['class'] ),
		'decoding' => 'async',
		'alt'      => '',
	);
	if ( $args['eager'] ) {
		$attr['loading']       = 'eager';
		$attr['fetchpriority'] = 'high';
	} else {
		$attr['loading'] = 'lazy';
	}
	if ( $args['sizes'] ) {
		$attr['sizes'] = $args['sizes'];
	}

	$thumb_id = $post ? get_post_thumbnail_id( $post ) : 0;
	if ( $thumb_id ) {
		$alt         = trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) );
		$attr['alt'] = $alt; // Decorative inside a headline link when empty.
		echo wp_get_attachment_image( $thumb_id, $size, false, $attr );
		return;
	}

	/**
	 * Filter the fallback image ID used when a post has no featured image.
	 *
	 * @param int          $fallback_id Attachment ID or 0.
	 * @param WP_Post|null $post        Post.
	 */
	$fallback_id = (int) apply_filters( 'advercio_np_fallback_image_id', 0, $post );
	if ( $fallback_id && wp_attachment_is_image( $fallback_id ) ) {
		echo wp_get_attachment_image( $fallback_id, $size, false, $attr );
		return;
	}

	echo '<span class="anp-img anp-img--placeholder ' . esc_attr( $args['class'] ) . '" aria-hidden="true">';
	advercio_np_icon( 'news', array( 'size' => 32 ) );
	echo '</span>';
}

/* -------------------------------------------------------------------------
 * Cards and template parts
 * ---------------------------------------------------------------------- */

/**
 * Render a card template part for a post.
 *
 * Variants live in template-parts/cards/card-{variant}.php.
 *
 * @param WP_Post $post    Post.
 * @param string  $variant Card variant.
 * @param array   $args    Extra args passed to the template part.
 */
function advercio_np_card( $post, $variant = 'row', $args = array() ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return;
	}
	$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored by wp_reset_postdata().
	setup_postdata( $post );
	get_template_part( 'template-parts/cards/card', $variant, array_merge( array( 'post' => $post ), $args ) );
	wp_reset_postdata();
}

/**
 * Trimmed excerpt for cards, multibyte-safe for Devanagari.
 *
 * @param WP_Post $post  Post.
 * @param int     $words Word count.
 * @return string Plain text.
 */
function advercio_np_excerpt( $post, $words = 24 ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$text = has_excerpt( $post ) ? $post->post_excerpt : strip_shortcodes( $post->post_content );
	$text = wp_strip_all_tags( excerpt_remove_blocks( $text ) );
	return wp_trim_words( $text, $words, '…' );
}

/**
 * Article subtitle: explicit subtitle meta, else the manual excerpt.
 *
 * @param int|WP_Post $post Post.
 * @return string
 */
function advercio_np_subtitle( $post ) {
	$post     = get_post( $post );
	$subtitle = (string) get_post_meta( $post->ID, '_advercio_np_subtitle', true );
	if ( '' === $subtitle && has_excerpt( $post ) ) {
		$subtitle = $post->post_excerpt;
	}
	return $subtitle;
}

/**
 * Section heading markup used across homepage blocks.
 *
 * @param string $title    Heading text.
 * @param string $icon     Icon name.
 * @param string $more_url "More" link URL.
 * @param string $more     "More" link text.
 * @param string $id       Heading element ID.
 */
function advercio_np_section_heading( $title, $icon = '', $more_url = '', $more = '', $id = '' ) {
	/**
	 * Filter the icon of a section heading.
	 *
	 * @param string $icon  Icon name ('' = none).
	 * @param string $title Heading text.
	 * @param string $id    Heading element ID.
	 */
	$icon     = (string) apply_filters( 'advercio_np_section_heading_icon', $icon, $title, $id );
	$subtitle = function_exists( 'advercio_np_ap_section_subtitle' ) ? advercio_np_ap_section_subtitle() : '';
	echo '<div class="anp-section-head' . ( '' !== $subtitle ? ' anp-section-head--has-subtitle' : '' ) . '">';
	printf( '<h2 class="anp-section-head__title"%s>', $id ? ' id="' . esc_attr( $id ) . '"' : '' );
	if ( $icon ) {
		echo '<span class="anp-section-head__icon">';
		advercio_np_icon( $icon, array( 'size' => 20 ) );
		echo '</span>';
	}
	echo '<span>' . esc_html( $title ) . '</span></h2>';
	if ( '' !== $subtitle ) {
		echo '<p class="anp-section-head__subtitle">' . esc_html( $subtitle ) . '</p>';
	}
	if ( $more_url ) {
		printf(
			'<a class="anp-section-head__more" href="%1$s">%2$s%3$s<span class="screen-reader-text">: %4$s</span></a>',
			esc_url( $more_url ),
			esc_html( $more ? $more : __( 'और पढ़ें', 'advercio-news-portal-theme' ) ),
			advercio_np_get_icon( 'arrow-right', array( 'size' => 14 ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
			esc_html( $title )
		);
	}
	echo '</div>';
}

/* -------------------------------------------------------------------------
 * Branding
 * ---------------------------------------------------------------------- */

/**
 * Branding title (falls back to site title).
 *
 * @return string
 */
function advercio_np_brand_title() {
	$title = (string) advercio_np_get_setting( 'general.brand_title' );
	return '' !== $title ? $title : get_bloginfo( 'name' );
}

/**
 * Branding tagline (falls back to site description).
 *
 * @return string
 */
function advercio_np_brand_tagline() {
	$tagline = (string) advercio_np_get_setting( 'general.brand_tagline' );
	return '' !== $tagline ? $tagline : get_bloginfo( 'description' );
}

/**
 * Text wordmark used when no custom logo image is set.
 *
 * @param string $css_class Extra CSS class.
 * @return string Safe HTML, or empty string when both lines are empty.
 */
function advercio_np_wordmark( $css_class = '' ) {
	$first  = trim( (string) advercio_np_get_setting( 'general.wordmark_primary' ) );
	$second = trim( (string) advercio_np_get_setting( 'general.wordmark_secondary' ) );
	if ( '' === $first && '' === $second ) {
		return '';
	}
	$html = '<span class="' . esc_attr( trim( 'anp-wordmark ' . $css_class ) ) . '" aria-hidden="true">';
	if ( '' !== $first ) {
		$html .= '<span class="anp-wordmark__primary">' . esc_html( $first ) . '</span>';
	}
	if ( '' !== $second ) {
		$html .= '<span class="anp-wordmark__secondary">' . esc_html( $second ) . '</span>';
	}
	return $html . '</span>';
}

/**
 * Logo image markup (custom logo) without a wrapping link.
 *
 * @param string $css_class CSS class.
 * @param int    $override_id Optional attachment ID to use instead.
 * @return string
 */
function advercio_np_logo_img( $css_class = 'anp-logo__img', $override_id = 0 ) {
	$logo_id = $override_id ? $override_id : (int) get_theme_mod( 'custom_logo' );
	if ( ! $logo_id ) {
		return '';
	}
	return wp_get_attachment_image(
		$logo_id,
		'full',
		false,
		array(
			'class'         => $css_class,
			'alt'           => advercio_np_brand_title(),
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		)
	);
}

/* -------------------------------------------------------------------------
 * Social, share, breadcrumbs, pagination
 * ---------------------------------------------------------------------- */

/**
 * Configured social profile links.
 *
 * @return array<string,string> network => URL.
 */
function advercio_np_social_links() {
	$out = array();
	foreach ( array( 'youtube', 'facebook', 'x', 'instagram', 'whatsapp', 'telegram', 'linkedin', 'koo' ) as $network ) {
		$url = (string) advercio_np_get_setting( 'social.' . $network );
		if ( $url ) {
			$out[ $network ] = $url;
		}
	}
	return $out;
}

/**
 * Output social profile icon links.
 *
 * @param string $css_class List class.
 * @param int    $size      Icon size.
 * @param bool   $solid     Use the solid brand-style glyphs where available.
 * @param bool   $rss       Append an RSS feed link.
 */
function advercio_np_social_list( $css_class = 'anp-social', $size = 16, $solid = false, $rss = false ) {
	$links = advercio_np_social_links();
	if ( ! $links && ! $rss ) {
		return;
	}
	$icons = advercio_np_icon_library();
	echo '<ul class="' . esc_attr( $css_class ) . '">';
	foreach ( $links as $network => $url ) {
		$icon = ( $solid && isset( $icons[ $network . '-solid' ] ) ) ? $network . '-solid' : $network;
		printf(
			'<li class="anp-social__item anp-social__item--%4$s"><a href="%1$s" target="_blank" rel="noopener me" aria-label="%2$s">%3$s</a></li>',
			esc_url( $url ),
			esc_attr( $icons[ $network ]['label'] ),
			advercio_np_get_icon( $icon, array( 'size' => $size ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
			esc_attr( $network )
		);
	}
	if ( $rss ) {
		printf(
			'<li class="anp-social__item anp-social__item--rss"><a href="%1$s" aria-label="%2$s">%3$s</a></li>',
			esc_url( get_feed_link() ),
			esc_attr__( 'RSS feed', 'advercio-news-portal-theme' ),
			advercio_np_get_icon( 'rss', array( 'size' => $size ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses'd SVG.
		);
	}
	echo '</ul>';
}

/**
 * Breadcrumb trail. Defers to Yoast SEO / Rank Math breadcrumbs when active.
 */
function advercio_np_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}

	/**
	 * Short-circuit breadcrumbs (e.g. Advercio SEO). Return a non-null string
	 * of safe HTML to output instead.
	 *
	 * @param string|null $html Breadcrumb HTML.
	 */
	$custom = apply_filters( 'advercio_np_breadcrumbs_html', null );
	if ( null !== $custom ) {
		echo wp_kses_post( $custom );
		return;
	}
	if ( function_exists( 'yoast_breadcrumb' ) && class_exists( 'WPSEO_Options' ) && WPSEO_Options::get( 'breadcrumbs-enable' ) ) {
		yoast_breadcrumb( '<nav class="anp-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'advercio-news-portal-theme' ) . '">', '</nav>' );
		return;
	}
	if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
		echo '<nav class="anp-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'advercio-news-portal-theme' ) . '">';
		rank_math_the_breadcrumbs();
		echo '</nav>';
		return;
	}

	$crumbs   = array();
	$crumbs[] = array( __( 'होम', 'advercio-news-portal-theme' ), home_url( '/' ) );

	if ( is_singular( 'post' ) ) {
		$term = advercio_np_primary_category( get_queried_object() );
		if ( $term ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, 'category' ) ) as $ancestor_id ) {
				$ancestor = get_term( $ancestor_id, 'category' );
				$crumbs[] = array( $ancestor->name, get_category_link( $ancestor ) );
			}
			$crumbs[] = array( $term->name, get_category_link( $term ) );
		}
		$crumbs[] = array( get_the_title(), '' );
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $ancestor_id ) {
			$crumbs[] = array( get_the_title( $ancestor_id ), get_permalink( $ancestor_id ) );
		}
		$crumbs[] = array( get_the_title(), '' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( is_category() ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, 'category' ) ) as $ancestor_id ) {
				$ancestor = get_term( $ancestor_id, 'category' );
				$crumbs[] = array( $ancestor->name, get_category_link( $ancestor ) );
			}
		}
		$crumbs[] = array( single_term_title( '', false ), '' );
	} elseif ( is_author() ) {
		$crumbs[] = array( get_the_author_meta( 'display_name', get_queried_object_id() ), '' );
	} elseif ( is_search() ) {
		/* translators: %s: search query. */
		$crumbs[] = array( sprintf( __( 'खोज: %s', 'advercio-news-portal-theme' ), get_search_query() ), '' );
	} elseif ( is_date() ) {
		$crumbs[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
	} elseif ( is_404() ) {
		$crumbs[] = array( __( 'पृष्ठ नहीं मिला', 'advercio-news-portal-theme' ), '' );
	} elseif ( is_home() ) {
		$crumbs[] = array( get_the_title( (int) get_option( 'page_for_posts' ) ), '' );
	}

	echo '<nav class="anp-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'advercio-news-portal-theme' ) . '"><ol>';
	$last = count( $crumbs ) - 1;
	foreach ( $crumbs as $i => $crumb ) {
		if ( $crumb[1] && $i !== $last ) {
			printf( '<li><a href="%1$s">%2$s</a></li>', esc_url( $crumb[1] ), esc_html( $crumb[0] ) );
		} else {
			printf( '<li aria-current="page">%s</li>', esc_html( $crumb[0] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Numbered pagination for archives.
 */
function advercio_np_pagination() {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => advercio_np_get_icon( 'chevron-left', array( 'size' => 16 ) ) . '<span class="screen-reader-text">' . esc_html__( 'Previous page', 'advercio-news-portal-theme' ) . '</span>',
			'next_text'          => '<span class="screen-reader-text">' . esc_html__( 'Next page', 'advercio-news-portal-theme' ) . '</span>' . advercio_np_get_icon( 'chevron-right', array( 'size' => 16 ) ),
			'before_page_number' => '<span class="screen-reader-text">' . esc_html__( 'Page', 'advercio-news-portal-theme' ) . ' </span>',
			'class'              => 'anp-pagination',
		)
	);
}

/**
 * Estimated reading time in minutes (Hindi text ~ 200 wpm).
 *
 * @param WP_Post $post Post.
 * @return int
 */
function advercio_np_reading_minutes( $post ) {
	$text  = wp_strip_all_tags( (string) get_post_field( 'post_content', $post ) );
	$words = count( preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Archive title without the "Category:" prefix.
 *
 * @param string $title Title.
 * @return string
 */
function advercio_np_archive_title( $title ) {
	if ( is_category() || is_tag() || is_tax() ) {
		return single_term_title( '', false );
	}
	if ( is_author() ) {
		return get_the_author_meta( 'display_name', get_queried_object_id() );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'advercio_np_archive_title' );

/**
 * Excerpt length / more.
 */
add_filter(
	'excerpt_more',
	static function () {
		return '…';
	}
);

/**
 * Homepage rows in which a Video section and a Vishesh section sit side by
 * side with columns to spare (v1.2.0). They then share the row as a
 * balanced pair (Customizer → News Sections → Video & Vishesh row), so the
 * row has no empty columns and both blocks use the same card structure.
 *
 * Mirrors the row logic of front-page.php.
 *
 * @param array $sections Enabled sections.
 * @param array $defaults Section field defaults.
 * @param array $types    Section types that may sit side by side.
 * @param array $spans    Width → desktop columns (of 24).
 * @return array<int,string> Section index => 'video' | 'special'.
 */
function advercio_np_video_special_pairs( $sections, $defaults, $types, $spans ) {
	if ( function_exists( 'advercio_np_ap' ) && 'configured' === advercio_np_ap( 'pair_columns' ) ) {
		return array();
	}
	$rows = array();
	$row  = array();
	$used = 0;
	foreach ( $sections as $index => $section ) {
		$section = wp_parse_args( $section, $defaults );
		$partial = in_array( $section['type'], $types, true ) && 'full' !== $section['width'];
		$span    = isset( $spans[ $section['width'] ] ) ? $spans[ $section['width'] ] : 8;
		if ( ! $partial || ( $row && $used + $span > 24 ) ) {
			$rows[] = array( $row, $used );
			$row    = array();
			$used   = 0;
		}
		if ( $partial ) {
			$row[ $index ] = $section['type'];
			$used         += $span;
		}
	}
	$rows[] = array( $row, $used );

	$pairs = array();
	foreach ( $rows as $r ) {
		list( $members, $columns ) = $r;
		$found = array_values( $members );
		sort( $found );
		if ( array( 'special', 'video' ) === $found && $columns < 24 ) {
			$pairs += $members;
		}
	}
	/**
	 * Filter the Video/Vishesh pairs on the homepage.
	 *
	 * @param array $pairs    Section index => type.
	 * @param array $sections Sections.
	 */
	return (array) apply_filters( 'advercio_np_video_special_pairs', $pairs, $sections );
}

/**
 * Balanced layout for the related-news grid (v1.2.2): desktop columns and
 * how many posts to show, so that no row holds a lone card.
 *
 * 1 → 1 wide card, 2 → 2, 3 → 3, 4 → 4, 6 → 3 × 2, 8 → 4 × 2. Other counts are
 * reduced to the nearest balanced count (5 → 4, 7 → 6). Narrower columns
 * switch to two per row in CSS (container queries), again without orphans.
 *
 * @param int    $found  Number of related posts found.
 * @param string $prefer '' (balanced) or 'two' (two larger cards per row).
 * @return array { columns: int, count: int }
 */
function advercio_np_related_layout( $found, $prefer = '' ) {
	$found = max( 0, (int) $found );
	if ( 'two' === $prefer && $found >= 2 ) {
		$out = array(
			'columns' => 2,
			'count'   => $found - ( $found % 2 ),
		);
	} elseif ( $found <= 4 ) {
		$out = array(
			'columns' => max( 1, $found ),
			'count'   => $found,
		);
	} elseif ( 0 === $found % 4 ) {
		$out = array(
			'columns' => 4,
			'count'   => $found,
		);
	} elseif ( 0 === $found % 3 ) {
		$out = array(
			'columns' => 3,
			'count'   => $found,
		);
	} else {
		$four  = $found - ( $found % 4 );
		$three = $found - ( $found % 3 );
		$out   = $three > $four ? array(
			'columns' => 3,
			'count'   => $three,
		) : array(
			'columns' => 4,
			'count'   => $four,
		);
	}
	/**
	 * Filter the related-news layout.
	 *
	 * @param array $out   { columns, count }.
	 * @param int   $found Posts found.
	 */
	return (array) apply_filters( 'advercio_np_related_layout', $out, $found );
}
