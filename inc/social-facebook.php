<?php
/**
 * Facebook: latest Page post via the official Meta Graph API.
 *
 * GET https://graph.facebook.com/{version}/{page-id}/feed
 * Needs a Page access token with pages_read_engagement and
 * pages_read_user_content (see README → "Facebook setup"). The token is
 * stored server-side only and sent with appsecret_proof when an app secret
 * is configured.
 *
 * @package Advercio_News_Portal_Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validate a Page ID: numeric ID (recommended) or Page username.
 *
 * @param string $id Candidate.
 * @return bool
 */
function advercio_np_facebook_valid_page_id( $id ) {
	return (bool) preg_match( '/^(\d{5,25}|[A-Za-z0-9.]{5,50})$/', (string) $id );
}

/**
 * Graph API base URL.
 *
 * @param string $version API version (vNN.N).
 * @return string
 */
function advercio_np_facebook_base( $version ) {
	$version = preg_match( '/^v\d{1,2}\.\d$/', (string) $version ) ? $version : 'v24.0';
	return 'https://graph.facebook.com/' . $version . '/';
}

/**
 * Call the Graph API (GET only).
 *
 * @param string $path  Path below the version, e.g. "123/feed".
 * @param array  $query Query parameters (without the token).
 * @return array|WP_Error Decoded JSON.
 */
function advercio_np_facebook_request( $path, $query = array() ) {
	$settings = advercio_np_social_settings( 'facebook' );
	$token    = advercio_np_social_secret( 'fb_token' );
	if ( '' === $token ) {
		return new WP_Error( 'not_configured', __( 'No Page access token is saved. Follow the Facebook setup steps and paste the Page access token.', 'advercio-news-portal-theme' ) );
	}

	$query['access_token'] = $token;
	$secret                = advercio_np_social_secret( 'fb_app_secret' );
	if ( '' !== $secret ) {
		$query['appsecret_proof'] = hash_hmac( 'sha256', $token, $secret );
	}

	$response = advercio_np_social_http_get( advercio_np_facebook_base( $settings['api_version'] ) . $path . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 ) );
	if ( is_wp_error( $response ) ) {
		/* translators: %s: error message. */
		return new WP_Error( 'http_error', sprintf( __( 'Could not reach Facebook: %s', 'advercio-news-portal-theme' ), $response->get_error_message() ) );
	}

	$data = json_decode( $response['body'], true );
	if ( ! is_array( $data ) ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'malformed', sprintf( __( 'Facebook returned an unreadable response (HTTP %d).', 'advercio-news-portal-theme' ), $response['code'] ) );
	}
	if ( isset( $data['error'] ) && is_array( $data['error'] ) ) {
		return advercio_np_facebook_error( $data['error'] );
	}
	if ( 200 !== $response['code'] ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'http_status', sprintf( __( 'Facebook answered with HTTP status %d.', 'advercio-news-portal-theme' ), $response['code'] ) );
	}
	return $data;
}

/**
 * Turn a Graph API error object into a WP_Error with an administrator-
 * friendly explanation. The original message is kept, redacted.
 *
 * @param array $error Graph error object.
 * @return WP_Error
 */
function advercio_np_facebook_error( $error ) {
	$code    = isset( $error['code'] ) ? (int) $error['code'] : 0;
	$subcode = isset( $error['error_subcode'] ) ? (int) $error['error_subcode'] : 0;
	$raw     = isset( $error['message'] ) ? advercio_np_social_redact( sanitize_text_field( (string) $error['message'] ) ) : '';

	if ( 190 === $code && 463 === $subcode ) {
		$key  = 'token_expired';
		$text = __( 'The Page access token has expired. Generate a new long-lived Page access token and save it.', 'advercio-news-portal-theme' );
	} elseif ( 190 === $code || 102 === $code ) {
		$key  = 'token_invalid';
		$text = __( 'The Page access token is not valid (it may have been revoked, or the Facebook password was changed). Generate a new token and save it.', 'advercio-news-portal-theme' );
	} elseif ( 10 === $code || ( $code >= 200 && $code <= 299 ) ) {
		$key  = 'permission';
		$text = __( 'The token does not have the required permissions. It needs pages_read_engagement and pages_read_user_content for this Page, and the person who created it must have a task on the Page.', 'advercio-news-portal-theme' );
	} elseif ( in_array( $code, array( 4, 17, 32, 613, 80001 ), true ) ) {
		$key  = 'rate_limit';
		$text = __( 'Facebook is limiting requests right now. The theme will retry automatically.', 'advercio-news-portal-theme' );
	} elseif ( 100 === $code && 33 === $subcode ) {
		$key  = 'not_found';
		$text = __( 'Facebook cannot find this Page ID, or the token cannot see it. Check the Page ID.', 'advercio-news-portal-theme' );
	} elseif ( in_array( $code, array( 1, 2 ), true ) ) {
		$key  = 'api_unavailable';
		$text = __( 'Facebook is temporarily unavailable. The theme will retry automatically.', 'advercio-news-portal-theme' );
	} else {
		$key  = 'api_error';
		$text = __( 'Facebook returned an error.', 'advercio-news-portal-theme' );
	}

	/* translators: 1: explanation, 2: error code, 3: Facebook's message. */
	return new WP_Error( $key, sprintf( __( '%1$s (Facebook error %2$s: %3$s)', 'advercio-news-portal-theme' ), $text, $code . ( $subcode ? '/' . $subcode : '' ), $raw ) );
}

/**
 * Whether a URL is an https URL on one of the given host suffixes.
 *
 * @param string   $url      URL.
 * @param string[] $suffixes Host suffixes.
 * @return bool
 */
function advercio_np_facebook_url_on( $url, $suffixes ) {
	if ( 0 !== strpos( (string) $url, 'https://' ) ) {
		return false;
	}
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	foreach ( $suffixes as $suffix ) {
		if ( $host === $suffix || substr( $host, -strlen( '.' . $suffix ) ) === '.' . $suffix ) {
			return true;
		}
	}
	return false;
}

/**
 * Normalise one Graph API post. Returns null for posts that cannot be shown.
 *
 * @param array $post Graph post.
 * @return array|null
 */
function advercio_np_facebook_normalise_post( $post ) {
	if ( ! is_array( $post ) || empty( $post['id'] ) || ! preg_match( '/^\d+_\d+$/', (string) $post['id'] ) ) {
		return null;
	}
	if ( isset( $post['is_published'] ) && false === $post['is_published'] ) {
		return null;
	}
	$created = isset( $post['created_time'] ) ? strtotime( (string) $post['created_time'] ) : false;
	if ( ! $created || $created > time() + 5 * MINUTE_IN_SECONDS ) {
		return null;
	}
	$permalink = isset( $post['permalink_url'] ) ? (string) $post['permalink_url'] : '';
	if ( ! advercio_np_facebook_url_on( $permalink, array( 'facebook.com', 'fb.watch' ) ) ) {
		return null;
	}

	$message    = isset( $post['message'] ) ? trim( sanitize_textarea_field( (string) $post['message'] ) ) : '';
	$attachment = isset( $post['attachments']['data'][0] ) && is_array( $post['attachments']['data'][0] ) ? $post['attachments']['data'][0] : array();
	$media_type = isset( $attachment['media_type'] ) ? strtolower( (string) $attachment['media_type'] ) : '';
	$type_map   = array(
		'photo' => 'image',
		'album' => 'image',
		'video' => 'video',
		'link'  => 'link',
		'share' => 'link',
	);
	$type       = isset( $type_map[ $media_type ] ) ? $type_map[ $media_type ] : ( $attachment ? 'other' : 'text' );

	$image = '';
	if ( ! empty( $post['full_picture'] ) && advercio_np_facebook_url_on( $post['full_picture'], array( 'fbcdn.net', 'facebook.com' ) ) ) {
		$image = (string) $post['full_picture'];
	} elseif ( isset( $attachment['media']['image']['src'] ) && advercio_np_facebook_url_on( $attachment['media']['image']['src'], array( 'fbcdn.net', 'facebook.com' ) ) ) {
		$image = (string) $attachment['media']['image']['src'];
	}

	$att_title = isset( $attachment['title'] ) ? sanitize_text_field( (string) $attachment['title'] ) : '';
	$att_desc  = isset( $attachment['description'] ) ? sanitize_text_field( (string) $attachment['description'] ) : '';
	$link_url  = '';
	if ( 'link' === $type ) {
		foreach ( array( 'unshimmed_url', 'url' ) as $key ) {
			$candidate = isset( $attachment[ $key ] ) ? (string) $attachment[ $key ] : '';
			if ( preg_match( '#^https?://#i', $candidate ) && wp_parse_url( $candidate, PHP_URL_HOST ) ) {
				$link_url = $candidate;
				break;
			}
		}
	}

	// Headline: first line of the message, else the attachment title.
	$first_line = '' !== $message ? trim( strtok( $message, "\n" ) ) : '';
	$title      = '' !== $first_line ? $first_line : ( '' !== $att_title ? $att_title : $att_desc );
	if ( '' === $title && '' === $image ) {
		return null; // Nothing to show.
	}
	if ( '' === $title ) {
		$title = __( 'Facebook पोस्ट', 'advercio-news-portal-theme' );
	}
	if ( mb_strlen( $title ) > 140 ) {
		$title = rtrim( mb_substr( $title, 0, 137 ) ) . '…';
	}

	return array(
		'id'        => (string) $post['id'],
		'title'     => $title,
		'message'   => wp_trim_words( $message, 40, '…' ),
		'url'       => esc_url_raw( $permalink ),
		'published' => (int) $created,
		'type'      => $type,
		'image'     => esc_url_raw( $image ),
		'link_url'  => esc_url_raw( $link_url ),
	);
}

/**
 * Fetch the Page feed; keep eligible posts, newest first by created_time
 * (pinned posts are listed first by Facebook, so the order is re-sorted).
 *
 * @param array $settings Facebook settings.
 * @param array $state    Current state (unused).
 * @return array|WP_Error { items, meta }
 */
function advercio_np_facebook_fetch( $settings, $state = array() ) {
	unset( $state );
	$page_id = trim( (string) $settings['page_id'] );
	if ( ! advercio_np_facebook_valid_page_id( $page_id ) ) {
		return new WP_Error( 'not_configured', __( 'Enter the Facebook Page ID (the number shown under the Page’s About → Page transparency, or in Meta Business Suite).', 'advercio-news-portal-theme' ) );
	}

	$data = advercio_np_facebook_request(
		rawurlencode( $page_id ) . '/feed',
		array(
			'fields' => 'id,message,created_time,permalink_url,full_picture,is_published,attachments{media_type,type,url,unshimmed_url,title,description,media}',
			'limit'  => 15,
		)
	);
	if ( is_wp_error( $data ) ) {
		return $data;
	}
	if ( ! isset( $data['data'] ) || ! is_array( $data['data'] ) ) {
		return new WP_Error( 'malformed', __( 'Facebook returned a response without a post list.', 'advercio-news-portal-theme' ) );
	}

	$items = array();
	foreach ( $data['data'] as $post ) {
		$item = advercio_np_facebook_normalise_post( $post );
		if ( $item ) {
			$items[] = $item;
		}
	}
	usort(
		$items,
		static function ( $a, $b ) {
			return $b['published'] <=> $a['published'];
		}
	);
	if ( ! $items ) {
		return new WP_Error( 'no_items', __( 'The Page has no published posts that can be shown.', 'advercio-news-portal-theme' ) );
	}

	return array(
		'items' => array_slice( $items, 0, 10 ),
		'meta'  => array( 'page_id' => $page_id ),
	);
}

/**
 * Connection test: read the Page's name, then one feed post.
 *
 * @return array|WP_Error { message }
 */
function advercio_np_facebook_test() {
	$settings = advercio_np_social_settings( 'facebook' );
	$page_id  = trim( (string) $settings['page_id'] );
	if ( ! advercio_np_facebook_valid_page_id( $page_id ) ) {
		return new WP_Error( 'not_configured', __( 'Enter the Facebook Page ID first.', 'advercio-news-portal-theme' ) );
	}
	$page = advercio_np_facebook_request( rawurlencode( $page_id ), array( 'fields' => 'id,name,link' ) );
	if ( is_wp_error( $page ) ) {
		return $page;
	}
	$name = isset( $page['name'] ) ? sanitize_text_field( (string) $page['name'] ) : $page_id;

	// Remember the Page name for the status panel.
	$state                      = advercio_np_social_state( 'facebook' );
	$state['meta']['page_name'] = $name;
	advercio_np_social_save_state( 'facebook', $state );

	$feed = advercio_np_facebook_fetch( $settings );
	if ( is_wp_error( $feed ) ) {
		return new WP_Error(
			$feed->get_error_code(),
			/* translators: 1: Page name, 2: error. */
			sprintf( __( 'The token can see the Page “%1$s”, but reading its posts failed: %2$s', 'advercio-news-portal-theme' ), $name, $feed->get_error_message() )
		);
	}
	return array(
		'message' => sprintf(
			/* translators: 1: Page name, 2: number of posts, 3: newest post title. */
			__( 'Connected to the Page “%1$s”. %2$d recent posts can be read; the newest is “%3$s”.', 'advercio-news-portal-theme' ),
			$name,
			count( $feed['items'] ),
			$feed['items'][0]['title']
		),
	);
}
