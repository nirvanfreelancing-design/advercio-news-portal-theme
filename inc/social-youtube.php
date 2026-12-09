<?php
/**
 * YouTube: latest video from the channel's public Atom feed (no API key).
 *
 * Feed: https://www.youtube.com/feeds/videos.xml?channel_id=UC…
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether a string is a YouTube channel ID (UC + 22 characters).
 *
 * @param string $id Candidate.
 * @return bool
 */
function advercio_np_youtube_is_channel_id( $id ) {
	return (bool) preg_match( '/^UC[A-Za-z0-9_-]{22}$/', (string) $id );
}

/**
 * Classify a channel URL.
 *
 * Supported: /channel/UC…, /@handle, /user/name, /c/name and legacy
 * /name URLs on youtube.com, www.youtube.com and m.youtube.com.
 *
 * @param string $url URL.
 * @return array { type: channel_id|handle|user|custom|invalid, value: string }
 */
function advercio_np_youtube_parse_channel_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return array( 'type' => 'invalid', 'value' => '' );
	}
	if ( 0 === strpos( $url, '@' ) ) {
		$url = 'https://www.youtube.com/' . $url;
	}
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		$url = 'https://' . $url;
	}
	$parts = wp_parse_url( $url );
	$host  = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
	if ( ! in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com' ), true ) ) {
		return array( 'type' => 'invalid', 'value' => '' );
	}
	$path     = isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '';
	$segments = '' === $path ? array() : explode( '/', $path );
	if ( ! $segments ) {
		return array( 'type' => 'invalid', 'value' => '' );
	}
	$first = rawurldecode( $segments[0] );

	if ( 'channel' === $first && isset( $segments[1] ) && advercio_np_youtube_is_channel_id( $segments[1] ) ) {
		return array( 'type' => 'channel_id', 'value' => $segments[1] );
	}
	if ( 0 === strpos( $first, '@' ) && preg_match( '/^@[\p{L}\p{N}._-]{3,100}$/u', $first ) ) {
		return array( 'type' => 'handle', 'value' => $first );
	}
	if ( 'user' === $first && isset( $segments[1] ) && preg_match( '/^[A-Za-z0-9._-]{1,100}$/', $segments[1] ) ) {
		return array( 'type' => 'user', 'value' => $segments[1] );
	}
	if ( 'c' === $first && isset( $segments[1] ) && preg_match( '/^[\p{L}\p{N}._-]{1,100}$/u', rawurldecode( $segments[1] ) ) ) {
		return array( 'type' => 'custom', 'value' => rawurldecode( $segments[1] ) );
	}
	$reserved = array( 'watch', 'shorts', 'playlist', 'feed', 'results', 'embed', 'live', 'channel', 'user', 'c', 'redirect', 'about', 'premium' );
	if ( 1 === count( $segments ) && ! in_array( strtolower( $first ), $reserved, true ) && preg_match( '/^[A-Za-z0-9_-]{2,100}$/', $first ) ) {
		return array( 'type' => 'custom', 'value' => $first );
	}
	return array( 'type' => 'invalid', 'value' => '' );
}

/**
 * Find the channel ID for a channel URL.
 *
 * /channel/UC… URLs need no request. Handle, user and custom URLs are
 * resolved once by reading the channel page's canonical link; the result
 * is cached in the source state. If that fails the administrator is asked
 * to enter the channel ID.
 *
 * @param string $url URL.
 * @return string|WP_Error Channel ID.
 */
function advercio_np_youtube_resolve_channel_id( $url ) {
	$parsed = advercio_np_youtube_parse_channel_url( $url );
	if ( 'invalid' === $parsed['type'] ) {
		return new WP_Error( 'invalid_channel', __( 'This is not a YouTube channel URL. Use the address of the channel page, for example https://www.youtube.com/@ChannelName or https://www.youtube.com/channel/UC…', 'advercio-news-portal-theme' ) );
	}
	if ( 'channel_id' === $parsed['type'] ) {
		return $parsed['value'];
	}

	$page_paths = array(
		'handle' => $parsed['value'],
		'user'   => 'user/' . $parsed['value'],
		'custom' => 'c/' . rawurlencode( $parsed['value'] ),
	);
	$response   = advercio_np_social_http_get( 'https://www.youtube.com/' . $page_paths[ $parsed['type'] ], array( 'limit_response_size' => 1536 * KB_IN_BYTES ) );
	$need_id    = __( 'Could not find the channel ID automatically. Please enter the Channel ID (it starts with “UC”). In YouTube Studio it is under Settings → Channel → Advanced settings.', 'advercio-news-portal-theme' );

	if ( is_wp_error( $response ) || 200 !== $response['code'] ) {
		return new WP_Error( 'resolve_failed', $need_id );
	}
	$html     = $response['body'];
	$patterns = array(
		'#<link\s+rel="canonical"\s+href="https://www\.youtube\.com/channel/(UC[A-Za-z0-9_-]{22})"#',
		'#<meta\s+itemprop="(?:identifier|channelId)"\s+content="(UC[A-Za-z0-9_-]{22})"#',
		'#"externalId"\s*:\s*"(UC[A-Za-z0-9_-]{22})"#',
	);
	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $html, $m ) ) {
			return $m[1];
		}
	}
	return new WP_Error( 'resolve_failed', $need_id );
}

/**
 * Feed URL for a channel ID.
 *
 * @param string $channel_id Channel ID.
 * @return string
 */
function advercio_np_youtube_feed_url( $channel_id ) {
	return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $channel_id );
}

/**
 * Parse a YouTube Atom feed safely.
 *
 * Documents with a DOCTYPE or entity declarations are rejected (no XXE or
 * entity expansion), network access is disabled, and libxml errors are
 * collected instead of printed. Every value is validated and sanitised.
 *
 * @param string $xml Feed body.
 * @return array|WP_Error { channel_title, channel_id, items[] }
 */
function advercio_np_youtube_parse_feed( $xml ) {
	$xml = trim( (string) $xml );
	if ( '' === $xml ) {
		return new WP_Error( 'malformed', __( 'YouTube returned an empty response.', 'advercio-news-portal-theme' ) );
	}
	if ( preg_match( '/^(?:<!DOCTYPE\s+html|<html)/i', $xml ) || preg_match( '/<html[\s>]/i', substr( $xml, 0, 1000 ) ) ) {
		return new WP_Error( 'malformed', __( 'YouTube returned a web page instead of the channel feed. YouTube may be limiting requests from this server, or showing a consent page; the theme will retry automatically.', 'advercio-news-portal-theme' ) );
	}
	if ( preg_match( '/<!DOCTYPE|<!ENTITY/i', $xml ) ) {
		return new WP_Error( 'malformed', __( 'The YouTube response was rejected: it contains a document type declaration.', 'advercio-news-portal-theme' ) );
	}
	if ( ! function_exists( 'simplexml_load_string' ) ) {
		return new WP_Error( 'malformed', __( 'The PHP SimpleXML extension is required to read the YouTube feed.', 'advercio-news-portal-theme' ) );
	}

	$previous = libxml_use_internal_errors( true );
	$doc      = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );

	if ( false === $doc || 'feed' !== $doc->getName() ) {
		return new WP_Error( 'malformed', __( 'The YouTube response is not a valid channel feed.', 'advercio-news-portal-theme' ) );
	}

	$ns_atom  = 'http://www.w3.org/2005/Atom';
	$ns_yt    = 'http://www.youtube.com/xml/schemas/2015';
	$ns_media = 'http://search.yahoo.com/mrss/';
	$feed     = $doc->children( $ns_atom );
	$feed_yt  = $doc->children( $ns_yt );

	$channel_title = isset( $feed->title ) ? sanitize_text_field( (string) $feed->title ) : '';
	$channel_id    = isset( $feed_yt->channelId ) ? (string) $feed_yt->channelId : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XML element name.
	$items         = array();

	foreach ( $feed->entry as $entry ) {
		$e_atom   = $entry->children( $ns_atom );
		$e_yt     = $entry->children( $ns_yt );
		$video_id = isset( $e_yt->videoId ) ? (string) $e_yt->videoId : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- XML element name.
		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $video_id ) ) {
			continue;
		}

		$url = '';
		foreach ( $e_atom->link as $link ) {
			$attrs = $link->attributes();
			if ( 'alternate' === (string) $attrs['rel'] ) {
				$url = (string) $attrs['href'];
			}
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( ! in_array( $host, array( 'www.youtube.com', 'youtube.com', 'm.youtube.com' ), true ) || false === strpos( $url, $video_id ) ) {
			$url = 'https://www.youtube.com/watch?v=' . $video_id;
		}

		$published = isset( $e_atom->published ) ? strtotime( (string) $e_atom->published ) : false;
		if ( ! $published ) {
			continue;
		}

		$thumb       = 'https://i.ytimg.com/vi/' . $video_id . '/hqdefault.jpg';
		$description = '';
		$group       = $entry->children( $ns_media )->group;
		if ( $group ) {
			$media = $group->children( $ns_media );
			if ( isset( $media->thumbnail ) ) {
				$t_attrs = $media->thumbnail->attributes();
				$t_url   = (string) $t_attrs['url'];
				$t_host  = strtolower( (string) wp_parse_url( $t_url, PHP_URL_HOST ) );
				if ( 0 === strpos( $t_url, 'https://' ) && preg_match( '/(^|\.)ytimg\.com$/', $t_host ) ) {
					$thumb = $t_url;
				}
			}
			if ( isset( $media->description ) ) {
				$description = wp_trim_words( sanitize_textarea_field( (string) $media->description ), 40, '…' );
			}
		}

		$author = '';
		if ( isset( $e_atom->author ) ) {
			$author = sanitize_text_field( (string) $e_atom->author->children( $ns_atom )->name );
		}

		$title = isset( $e_atom->title ) ? sanitize_text_field( (string) $e_atom->title ) : '';
		$items[] = array(
			'id'            => $video_id,
			'title'         => '' !== $title ? $title : $video_id,
			'url'           => esc_url_raw( $url ),
			'published'     => (int) $published,
			'channel_title' => '' !== $author ? $author : $channel_title,
			'thumbnail'     => esc_url_raw( $thumb ),
			'description'   => $description,
			'is_short'      => false !== strpos( $url, '/shorts/' ),
		);
	}

	return array(
		'channel_title' => $channel_title,
		'channel_id'    => advercio_np_youtube_is_channel_id( $channel_id ) ? $channel_id : '',
		'items'         => $items,
	);
}

/**
 * The channel ID to use: the explicit setting, else the URL (resolved and
 * cached in the state while the URL is unchanged).
 *
 * @param array $settings YouTube settings.
 * @param array $state    Current state.
 * @return string|WP_Error
 */
function advercio_np_youtube_channel_id( $settings, $state ) {
	if ( advercio_np_youtube_is_channel_id( $settings['channel_id'] ) ) {
		return $settings['channel_id'];
	}
	$url = trim( (string) $settings['channel_url'] );
	if ( '' === $url ) {
		return new WP_Error( 'not_configured', __( 'Enter the YouTube channel URL or Channel ID.', 'advercio-news-portal-theme' ) );
	}
	if ( isset( $state['meta']['resolved_url'], $state['meta']['resolved_id'] ) && $state['meta']['resolved_url'] === $url && advercio_np_youtube_is_channel_id( $state['meta']['resolved_id'] ) ) {
		return $state['meta']['resolved_id'];
	}
	return advercio_np_youtube_resolve_channel_id( $url );
}

/**
 * Fetch and parse the feed; select eligible videos, newest first.
 *
 * @param array $settings YouTube settings.
 * @param array $state    Current state.
 * @return array|WP_Error { items, meta }
 */
function advercio_np_youtube_fetch( $settings, $state ) {
	$channel_id = advercio_np_youtube_channel_id( $settings, $state );
	if ( is_wp_error( $channel_id ) ) {
		return $channel_id;
	}
	$feed_url = advercio_np_youtube_feed_url( $channel_id );
	$response = advercio_np_social_http_get( $feed_url );
	if ( is_wp_error( $response ) ) {
		/* translators: %s: error message. */
		return new WP_Error( 'http_error', sprintf( __( 'Could not reach YouTube: %s', 'advercio-news-portal-theme' ), $response->get_error_message() ) );
	}
	if ( 404 === $response['code'] || 400 === $response['code'] ) {
		return new WP_Error( 'invalid_channel', __( 'YouTube has no feed for this channel. Check the channel URL or Channel ID.', 'advercio-news-portal-theme' ) );
	}
	if ( 200 !== $response['code'] ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'http_status', sprintf( __( 'YouTube answered with HTTP status %d.', 'advercio-news-portal-theme' ), $response['code'] ) );
	}

	$parsed = advercio_np_youtube_parse_feed( $response['body'] );
	if ( is_wp_error( $parsed ) ) {
		return $parsed;
	}

	$now   = time();
	$items = array_values(
		array_filter(
			$parsed['items'],
			static function ( $item ) use ( $settings, $now ) {
				if ( $item['published'] > $now + 5 * MINUTE_IN_SECONDS ) {
					return false; // Scheduled premieres and clock skew.
				}
				return ! ( ! empty( $settings['exclude_shorts'] ) && $item['is_short'] );
			}
		)
	);
	usort(
		$items,
		static function ( $a, $b ) {
			return $b['published'] <=> $a['published'];
		}
	);

	if ( ! $items ) {
		return new WP_Error( 'no_items', __( 'The channel feed has no eligible videos yet.', 'advercio-news-portal-theme' ) );
	}

	$meta = array(
		'channel_id'    => $channel_id,
		'channel_title' => $parsed['channel_title'],
		'feed_url'      => $feed_url,
	);
	if ( ! advercio_np_youtube_is_channel_id( $settings['channel_id'] ) ) {
		$meta['resolved_url'] = trim( (string) $settings['channel_url'] );
		$meta['resolved_id']  = $channel_id;
	}

	return array(
		'items' => array_slice( $items, 0, 15 ),
		'meta'  => $meta,
	);
}

/**
 * Connection test: resolve the channel and read the feed without storing
 * anything.
 *
 * @return array|WP_Error { message }
 */
function advercio_np_youtube_test() {
	$settings = advercio_np_social_settings( 'youtube' );
	$result   = advercio_np_youtube_fetch( $settings, advercio_np_social_state( 'youtube' ) );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	return array(
		'message' => sprintf(
			/* translators: 1: channel title, 2: channel ID, 3: number of videos, 4: newest title. */
			__( 'Connected to “%1$s” (%2$s). The feed lists %3$d eligible videos; the newest is “%4$s”.', 'advercio-news-portal-theme' ),
			$result['meta']['channel_title'],
			$result['meta']['channel_id'],
			count( $result['items'] ),
			$result['items'][0]['title']
		),
	);
}
