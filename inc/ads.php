<?php
/**
 * Advertisement placements.
 *
 * Ad code is stored in theme settings. It is sanitised on save: raw scripts
 * are only accepted from users holding the unfiltered_html capability; for
 * everyone else the code is reduced to wp_kses_post HTML. Each slot renders at
 * most once per page and only in its own location.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registered slots.
 *
 * @return string[]
 */
function advercio_np_ad_slots() {
	return array( 'header', 'home_top', 'home_between', 'sidebar', 'article_top', 'article_middle', 'article_bottom', 'mobile_top' );
}

/**
 * Get the HTML for an ad slot, or '' when disabled/empty/already shown.
 *
 * @param string $slot Slot key.
 * @return string
 */
function advercio_np_get_ad( $slot ) {
	static $rendered = array();

	if ( ! in_array( $slot, advercio_np_ad_slots(), true ) ) {
		return '';
	}
	$ad = advercio_np_get_setting( 'ads.' . $slot );
	if ( empty( $ad['enabled'] ) || '' === trim( (string) $ad['code'] ) ) {
		return '';
	}

	/**
	 * Whether a slot may render more than once on a page. Default false to
	 * avoid duplicate impressions.
	 *
	 * @param bool   $allow Allow repeat.
	 * @param string $slot  Slot.
	 */
	if ( isset( $rendered[ $slot ] ) && ! apply_filters( 'advercio_np_ad_allow_repeat', false, $slot ) ) {
		return '';
	}

	/**
	 * Short-circuit a slot (e.g. to hide ads for subscribers or on a post).
	 *
	 * @param bool   $show Show the ad.
	 * @param string $slot Slot.
	 */
	if ( ! apply_filters( 'advercio_np_show_ad', true, $slot ) ) {
		return '';
	}

	$rendered[ $slot ] = true;
	$device            = in_array( $ad['device'], array( 'desktop', 'mobile' ), true ) ? $ad['device'] : 'all';
	$label             = ! empty( $ad['label'] ) ? '<span class="anp-ad__label">' . esc_html__( 'विज्ञापन', 'advercio-news-portal-theme' ) . '</span>' : '';

	// $ad['code'] was sanitised on save according to the saving user's capabilities.
	return sprintf(
		'<aside class="anp-ad anp-ad--%1$s anp-ad--device-%2$s" aria-label="%3$s">%4$s<div class="anp-ad__body">%5$s</div></aside>',
		esc_attr( str_replace( '_', '-', $slot ) ),
		esc_attr( $device ),
		esc_attr__( 'Advertisement', 'advercio-news-portal-theme' ),
		$label,
		$ad['code']
	);
}

/**
 * Echo an ad slot.
 *
 * @param string $slot Slot key.
 */
function advercio_np_ad( $slot ) {
	echo advercio_np_get_ad( $slot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitised on save; wrapper escaped.
}

/**
 * Insert the article-middle ad after the configured paragraph, in the main
 * single post content only.
 *
 * @param string $content Post content.
 * @return string
 */
function advercio_np_inject_middle_ad( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) {
		return $content;
	}
	if ( advercio_np_is_story_studio( get_the_ID() ) ) {
		return $content;
	}

	$after = (int) advercio_np_get_setting( 'ads.article_middle.paragraph', 3 );
	$parts = explode( '</p>', $content );
	if ( count( $parts ) <= $after + 1 ) {
		return $content; // Too short: don't place an ad at the very end.
	}

	$ad = advercio_np_get_ad( 'article_middle' );
	if ( '' === $ad ) {
		return $content;
	}

	$parts[ $after - 1 ] .= '</p>' . $ad;
	$out                  = '';
	foreach ( $parts as $i => $part ) {
		$out .= $part;
		if ( $i !== $after - 1 && $i < count( $parts ) - 1 ) {
			$out .= '</p>';
		}
	}
	return $out;
}
add_filter( 'the_content', 'advercio_np_inject_middle_ad', 20 );
