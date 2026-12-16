<?php
/**
 * IndexNow: tells participating search engines when public content changes.
 *
 * Off by default. When turned on, WordPress serves the key file at /{key}.txt
 * (nothing is written to disk) and changed URLs are queued and sent in one
 * request by WP-Cron about a minute later.
 *
 * @package Drift_Tags
 */

defined( 'ABSPATH' ) || exit;

define( 'DRIFT_TAGS_INDEXNOW_KEY_OPTION', 'drift_tags_indexnow_key' );
define( 'DRIFT_TAGS_INDEXNOW_QUEUE_OPTION', 'drift_tags_indexnow_queue' );
define( 'DRIFT_TAGS_INDEXNOW_STATUS_OPTION', 'drift_tags_indexnow_status' );
define( 'DRIFT_TAGS_INDEXNOW_CRON_HOOK', 'drift_tags_indexnow_send' );
define( 'DRIFT_TAGS_INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow' );
define( 'DRIFT_TAGS_INDEXNOW_MAX_URLS', 10000 ); // IndexNow's limit per request.
define( 'DRIFT_TAGS_INDEXNOW_MAX_ATTEMPTS', 3 );

// ---------------------------------------------------------------------------
// State
// ---------------------------------------------------------------------------

/**
 * Whether IndexNow is turned on.
 *
 * @return bool
 */
function drift_tags_indexnow_enabled() {
	$settings = drift_tags_get_settings();

	return ! empty( $settings['indexnow'] );
}

/**
 * Why pings are paused on this site, or an empty string if they aren't.
 *
 * @return string
 */
function drift_tags_indexnow_paused_reason() {
	if ( ! get_option( 'blog_public' ) ) {
		return __( 'Paused: this site is set to discourage search engines (Settings → Reading).', 'drift-creative-systems-tags' );
	}

	if ( 'production' !== wp_get_environment_type() ) {
		return __( 'Paused: this site is marked as a local, development or staging site.', 'drift-creative-systems-tags' );
	}

	return '';
}

/**
 * The site's IndexNow key, or an empty string. The key is public by design.
 *
 * @return string
 */
function drift_tags_indexnow_key() {
	$key = get_option( DRIFT_TAGS_INDEXNOW_KEY_OPTION, '' );

	return ( is_string( $key ) && preg_match( '/^[a-f0-9]{32}$/', $key ) ) ? $key : '';
}

/**
 * Public URL of the key file. Uses the stored home option, not home_url(), so
 * multilingual plugins don't add a language folder.
 *
 * @return string
 */
function drift_tags_indexnow_key_url() {
	return untrailingslashit( get_option( 'home' ) ) . '/' . drift_tags_indexnow_key() . '.txt';
}

add_action( 'add_option_' . DRIFT_TAGS_OPTION, 'drift_tags_indexnow_sync' );
add_action( 'update_option_' . DRIFT_TAGS_OPTION, 'drift_tags_indexnow_sync' );
/**
 * Creates the key when IndexNow is turned on, and drops anything waiting to
 * be sent when it's turned off. The key is kept, so turning IndexNow back on
 * reuses it.
 *
 * @return void
 */
function drift_tags_indexnow_sync() {
	if ( ! drift_tags_indexnow_enabled() ) {
		delete_option( DRIFT_TAGS_INDEXNOW_QUEUE_OPTION );
		wp_clear_scheduled_hook( DRIFT_TAGS_INDEXNOW_CRON_HOOK );
		return;
	}

	if ( '' === drift_tags_indexnow_key() ) {
		update_option( DRIFT_TAGS_INDEXNOW_KEY_OPTION, str_replace( '-', '', wp_generate_uuid4() ) );
	}
}

register_deactivation_hook( DRIFT_TAGS_FILE, 'drift_tags_indexnow_deactivate' );
/**
 * Clears the queue and scheduled ping.
 *
 * @return void
 */
function drift_tags_indexnow_deactivate() {
	delete_option( DRIFT_TAGS_INDEXNOW_QUEUE_OPTION );
	wp_clear_scheduled_hook( DRIFT_TAGS_INDEXNOW_CRON_HOOK );
}

// ---------------------------------------------------------------------------
// Key file
// ---------------------------------------------------------------------------

add_action( 'init', 'drift_tags_indexnow_serve_key', 0 );
/**
 * Answers requests for the key file.
 *
 * @return void
 */
function drift_tags_indexnow_serve_key() {
	if ( empty( $_SERVER['REQUEST_URI'] ) || ! drift_tags_indexnow_enabled() || '' === drift_tags_indexnow_key() ) {
		return;
	}

	$requested = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );

	if ( wp_parse_url( drift_tags_indexnow_key_url(), PHP_URL_PATH ) !== $requested ) {
		return;
	}

	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo esc_html( drift_tags_indexnow_key() );
	exit;
}

// ---------------------------------------------------------------------------
// Collecting changed URLs
// ---------------------------------------------------------------------------

/**
 * A post's URL if visitors can see it, or an empty string.
 *
 * @param WP_Post|null $post Post, in its current or previous state.
 * @return string
 */
function drift_tags_indexnow_public_url( $post ) {
	if (
		! $post instanceof WP_Post
		|| '' !== $post->post_password
		|| ! is_post_type_viewable( $post->post_type )
		|| ! is_post_status_viewable( $post->post_status )
	) {
		return '';
	}

	return (string) get_permalink( $post );
}

add_action( 'wp_after_insert_post', 'drift_tags_indexnow_post_saved', 10, 4 );
/**
 * Queues a post's URL when it's published, updated, unpublished or binned.
 * The previous URL is included, so a changed or removed address is rechecked.
 *
 * @param int          $post_id     Post ID.
 * @param WP_Post      $post        Post as saved.
 * @param bool         $update      Whether this is an existing post.
 * @param WP_Post|null $post_before Post before saving.
 * @return void
 */
function drift_tags_indexnow_post_saved( $post_id, $post, $update, $post_before ) {
	if ( ! drift_tags_indexnow_enabled() || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	drift_tags_indexnow_queue(
		array(
			drift_tags_indexnow_public_url( $post_before ),
			drift_tags_indexnow_public_url( $post ),
		),
		$post
	);
}

add_action( 'before_delete_post', 'drift_tags_indexnow_post_deleted', 10, 2 );
/**
 * Queues the URL of a public post that's deleted without going through the bin.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post about to be deleted.
 * @return void
 */
function drift_tags_indexnow_post_deleted( $post_id, $post ) {
	if ( drift_tags_indexnow_enabled() ) {
		drift_tags_indexnow_queue( array( drift_tags_indexnow_public_url( $post ) ), $post );
	}
}

/**
 * Adds URLs to the queue and schedules the ping.
 *
 * @param string[] $urls URLs; empty ones are ignored.
 * @param WP_Post  $post Post they belong to.
 * @return void
 */
function drift_tags_indexnow_queue( $urls, $post ) {
	$urls = array_values( array_unique( array_filter( $urls ) ) );

	if ( ! $urls || '' !== drift_tags_indexnow_paused_reason() ) {
		return;
	}

	/**
	 * Filters the URLs sent to IndexNow for a changed post. Return an empty
	 * array to leave the post out, for example if it's set to noindex.
	 *
	 * @param string[] $urls URLs to send.
	 * @param WP_Post  $post Post that changed.
	 */
	$urls = apply_filters( 'drift_tags_indexnow_urls', $urls, $post );

	if ( ! is_array( $urls ) ) {
		return;
	}

	// IndexNow rejects the whole request if any URL is on another host or outside the key file's folder.
	$base = trailingslashit( get_option( 'home' ) );
	$urls = array_filter(
		$urls,
		function ( $url ) use ( $base ) {
			return is_string( $url ) && 0 === strpos( trailingslashit( set_url_scheme( $url, 'https' ) ), set_url_scheme( $base, 'https' ) );
		}
	);

	if ( ! $urls ) {
		return;
	}

	$queue = array_merge( drift_tags_indexnow_get_queue(), array_fill_keys( $urls, 1 ) );
	drift_tags_indexnow_save_queue( $queue );

	if ( ! wp_next_scheduled( DRIFT_TAGS_INDEXNOW_CRON_HOOK ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, DRIFT_TAGS_INDEXNOW_CRON_HOOK );
	}
}

/**
 * Waiting URLs, as keys.
 *
 * @return array<string, int>
 */
function drift_tags_indexnow_get_queue() {
	$queue = get_option( DRIFT_TAGS_INDEXNOW_QUEUE_OPTION, array() );

	return is_array( $queue ) ? $queue : array();
}

/**
 * Stores the queue without autoloading it.
 *
 * @param array<string, int> $queue URLs as keys.
 * @return void
 */
function drift_tags_indexnow_save_queue( $queue ) {
	update_option( DRIFT_TAGS_INDEXNOW_QUEUE_OPTION, array_slice( $queue, 0, DRIFT_TAGS_INDEXNOW_MAX_URLS, true ), false );
}

// ---------------------------------------------------------------------------
// Sending
// ---------------------------------------------------------------------------

add_action( DRIFT_TAGS_INDEXNOW_CRON_HOOK, 'drift_tags_indexnow_send' );
/**
 * Sends the queue. Connection errors, rate limits and server errors are
 * retried after 15 minutes, up to three attempts in all.
 *
 * @return void
 */
function drift_tags_indexnow_send() {
	$queue = drift_tags_indexnow_get_queue();
	$key   = drift_tags_indexnow_key();
	delete_option( DRIFT_TAGS_INDEXNOW_QUEUE_OPTION );

	if ( ! $queue || '' === $key || ! drift_tags_indexnow_enabled() || '' !== drift_tags_indexnow_paused_reason() ) {
		return;
	}

	$response = wp_remote_post(
		DRIFT_TAGS_INDEXNOW_ENDPOINT,
		array(
			'timeout' => 15,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'    => wp_json_encode(
				array(
					'host'        => wp_parse_url( get_option( 'home' ), PHP_URL_HOST ),
					'key'         => $key,
					'keyLocation' => drift_tags_indexnow_key_url(),
					'urlList'     => array_keys( $queue ),
				)
			),
		)
	);

	$code     = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
	$previous = get_option( DRIFT_TAGS_INDEXNOW_STATUS_OPTION, array() );
	$attempts = 1 + ( isset( $previous['retries'] ) ? (int) $previous['retries'] : 0 );
	$retry    = ( 0 === $code || 429 === $code || $code >= 500 ) && $attempts < DRIFT_TAGS_INDEXNOW_MAX_ATTEMPTS;

	update_option(
		DRIFT_TAGS_INDEXNOW_STATUS_OPTION,
		array(
			'time'    => time(),
			'code'    => $code,
			'count'   => count( $queue ),
			'error'   => is_wp_error( $response ) ? $response->get_error_message() : '',
			'retries' => $retry ? $attempts : 0,
		),
		false
	);

	if ( $retry ) {
		drift_tags_indexnow_save_queue( array_merge( $queue, drift_tags_indexnow_get_queue() ) );
		wp_clear_scheduled_hook( DRIFT_TAGS_INDEXNOW_CRON_HOOK );
		wp_schedule_single_event( time() + 15 * MINUTE_IN_SECONDS, DRIFT_TAGS_INDEXNOW_CRON_HOOK );
	}
}

// ---------------------------------------------------------------------------
// Settings field
// ---------------------------------------------------------------------------

/**
 * Plain-language result of the last ping, or an empty string before the first.
 *
 * @return string
 */
function drift_tags_indexnow_status_text() {
	$status = get_option( DRIFT_TAGS_INDEXNOW_STATUS_OPTION, array() );

	if ( ! is_array( $status ) || empty( $status['time'] ) ) {
		return '';
	}

	switch ( $status['code'] ) {
		case 200:
			$result = __( 'Accepted.', 'drift-creative-systems-tags' );
			break;
		case 202:
			$result = __( 'Received. The key file is still being checked.', 'drift-creative-systems-tags' );
			break;
		case 403:
			$result = __( 'Failed: the key file couldn\'t be read. Check that the link above opens, and that your host\'s bot protection isn\'t blocking it.', 'drift-creative-systems-tags' );
			break;
		case 422:
			$result = __( 'Failed: the URLs don\'t match this site\'s address or key.', 'drift-creative-systems-tags' );
			break;
		case 429:
			$result = __( 'Failed: too many requests.', 'drift-creative-systems-tags' );
			break;
		case 0:
			/* translators: %s: error message. */
			$result = sprintf( __( 'Failed: couldn\'t connect (%s).', 'drift-creative-systems-tags' ), $status['error'] );
			break;
		default:
			/* translators: %d: HTTP status code. */
			$result = sprintf( __( 'Failed: error %d.', 'drift-creative-systems-tags' ), $status['code'] );
	}

	if ( ! empty( $status['retries'] ) ) {
		$result .= ' ' . __( 'It will be tried again automatically.', 'drift-creative-systems-tags' );
	}

	return sprintf(
		/* translators: 1: date and time, 2: number of URLs, 3: result. */
		_n( 'Last ping: %1$s, %2$d URL. %3$s', 'Last ping: %1$s, %2$d URLs. %3$s', $status['count'], 'drift-creative-systems-tags' ),
		wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $status['time'] ),
		$status['count'],
		$result
	);
}

/**
 * IndexNow checkbox, key file link and last result.
 *
 * @return void
 */
function drift_tags_indexnow_render_field() {
	?>
	<label for="drift-tags-indexnow">
		<input
			type="checkbox"
			name="<?php echo esc_attr( DRIFT_TAGS_OPTION . '[indexnow]' ); ?>"
			id="drift-tags-indexnow"
			value="1"
			aria-describedby="drift-tags-indexnow-description"
			<?php checked( drift_tags_indexnow_enabled() ); ?>
		/>
		<?php esc_html_e( 'Tell search engines when content changes', 'drift-creative-systems-tags' ); ?>
	</label>
	<p class="description" id="drift-tags-indexnow-description"><?php esc_html_e( 'Sends the address of each public page or post to api.indexnow.org when you publish, update or remove it. Leave this off if your SEO plugin or Cloudflare already sends IndexNow pings.', 'drift-creative-systems-tags' ); ?></p>
	<?php
	if ( ! drift_tags_indexnow_enabled() || '' === drift_tags_indexnow_key() ) {
		return;
	}

	$paused = drift_tags_indexnow_paused_reason();
	$status = drift_tags_indexnow_status_text();
	?>
	<p>
		<?php esc_html_e( 'Key file:', 'drift-creative-systems-tags' ); ?>
		<a href="<?php echo esc_url( drift_tags_indexnow_key_url() ); ?>"><?php echo esc_html( drift_tags_indexnow_key_url() ); ?></a>
	</p>
	<?php if ( '' !== $paused ) : ?>
		<p><strong><?php echo esc_html( $paused ); ?></strong></p>
	<?php endif; ?>
	<p><?php echo esc_html( '' !== $status ? $status : __( 'Nothing has been sent yet.', 'drift-creative-systems-tags' ) ); ?></p>
	<?php
}
