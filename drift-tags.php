<?php
/**
 * Plugin Name:       Drift Creative Systems: Tags – Tracking IDs & Verification
 * Plugin URI:        https://github.com/drift-creative-systems/drift-tags
 * Description:       Add Google Analytics 4, Google Tag Manager, Meta Pixel and Microsoft Clarity by ID, plus site verification for Google, Bing, Pinterest and Facebook. No theme edits and no code to paste.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Drift Creative Systems
 * Author URI:        https://profiles.wordpress.org/driftcreativesystems/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       drift-creative-systems-tags
 *
 * Copyright © 2026 Drift Creative Systems Ltd
 * Drift Creative Systems Ltd. Registered in England and Wales, company number 17548220. Registered office: 167-169 Great Portland Street, 5th Floor, London W1W 5PF
 *
 * @package Drift_Tags
 */

defined( 'ABSPATH' ) || exit;

/*
|--------------------------------------------------------------------------
| Duplicate install guard
|--------------------------------------------------------------------------
| A second copy (e.g. a GitHub "Source code" zip unpacked alongside the real
| folder) would fatal on redeclared functions. Bail and tell the admin instead.
*/
if ( defined( 'DRIFT_TAGS_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Drift: Tags is installed more than once. Please delete the duplicate plugin folder.', 'drift-creative-systems-tags' ) . '</p></div>';
		}
	);
	return;
}

define( 'DRIFT_TAGS_VERSION', '2.1.0' );
define( 'DRIFT_TAGS_FILE', __FILE__ );
define( 'DRIFT_TAGS_URL', plugin_dir_url( __FILE__ ) );
define( 'DRIFT_TAGS_OPTION', 'drift_tags_ids' );
define( 'DRIFT_TAGS_OPTION_GROUP', 'drift_tags_settings' );
define( 'DRIFT_TAGS_PAGE_SLUG', 'drift-tags' );

require_once __DIR__ . '/includes/indexnow.php';

/**
 * HOW OUTPUT WORKS (read before changing it):
 * This plugin never accepts HTML, JavaScript or any other code from users.
 * Each setting is a single ID or verification token, checked against a strict
 * pattern on save. Everything printed on the front end is built here from
 * fixed templates, with the saved ID passed through esc_attr(), esc_url() or
 * wp_json_encode(). Do not add a free-text code field: WordPress.org does not
 * accept plugins that let users insert arbitrary code.
 */

// ---------------------------------------------------------------------------
// Services
// ---------------------------------------------------------------------------

/**
 * Settings screen sections, in display order.
 *
 * @return array<string, array{title: string, description: string}>
 */
function drift_tags_sections() {
	return array(
		'analytics'    => array(
			'title'       => __( 'Analytics and tracking', 'drift-creative-systems-tags' ),
			'description' => __( 'Enter an ID and Drift: Tags adds the official tag for that service to every front-end page. Leave a field empty to turn that service off.', 'drift-creative-systems-tags' ),
		),
		'verification' => array(
			'title'       => __( 'Site verification', 'drift-creative-systems-tags' ),
			'description' => __( 'Paste the verification meta tag a service gives you, or just its content value. Drift: Tags saves only the token and prints the meta tag in the head of every page.', 'drift-creative-systems-tags' ),
		),
	);
}

/**
 * Supported services. Each one stores a single validated value and is printed
 * by its render callback, which returns HTML for a location ('head' or 'body').
 *
 * Keys per service:
 *  - section:     'analytics' or 'verification'.
 *  - label:       Field label.
 *  - description: Help text under the field.
 *  - placeholder: Example value.
 *  - pattern:     Regex the saved value must match in full.
 *  - extract:     Optional regex with one capture group, used to pull the value
 *                 out of a pasted snippet or meta tag.
 *  - case:        'upper', 'lower' or '' to normalise the value before checking.
 *  - render:      Callable( string $value, string $location, string $id, array $service ): string.
 *  - meta_name:   Verification services only: the meta tag's name attribute.
 *
 * Verification services come first so their meta tags print before any scripts.
 *
 * @return array<string, array>
 */
function drift_tags_services() {
	$token = '/^[A-Za-z0-9_\-]{8,100}$/';
	$meta  = '/content\s*=\s*["\']([^"\']+)["\']/i';

	$services = array(
		'google_verification'   => array(
			'section'     => 'verification',
			'label'       => __( 'Google Search Console', 'drift-creative-systems-tags' ),
			'description' => __( 'From Search Console: Add property → URL prefix → HTML tag.', 'drift-creative-systems-tags' ),
			'placeholder' => '',
			'pattern'     => $token,
			'extract'     => $meta,
			'case'        => '',
			'render'      => 'drift_tags_render_verification',
			'meta_name'   => 'google-site-verification',
		),
		'bing_verification'     => array(
			'section'     => 'verification',
			'label'       => __( 'Bing Webmaster Tools', 'drift-creative-systems-tags' ),
			'description' => __( 'From Bing Webmaster Tools: Add a site → HTML Meta Tag (msvalidate.01).', 'drift-creative-systems-tags' ),
			'placeholder' => '',
			'pattern'     => $token,
			'extract'     => $meta,
			'case'        => '',
			'render'      => 'drift_tags_render_verification',
			'meta_name'   => 'msvalidate.01',
		),
		'pinterest_verification' => array(
			'section'     => 'verification',
			'label'       => __( 'Pinterest', 'drift-creative-systems-tags' ),
			'description' => __( 'From Pinterest: Settings → Claimed accounts → Claim website → Add HTML tag (p:domain_verify).', 'drift-creative-systems-tags' ),
			'placeholder' => '',
			'pattern'     => $token,
			'extract'     => $meta,
			'case'        => '',
			'render'      => 'drift_tags_render_verification',
			'meta_name'   => 'p:domain_verify',
		),
		'facebook_verification' => array(
			'section'     => 'verification',
			'label'       => __( 'Facebook domain verification', 'drift-creative-systems-tags' ),
			'description' => __( 'From Meta Business Suite: Settings → Brand safety → Domains → Meta-tag verification.', 'drift-creative-systems-tags' ),
			'placeholder' => '',
			'pattern'     => $token,
			'extract'     => $meta,
			'case'        => '',
			'render'      => 'drift_tags_render_verification',
			'meta_name'   => 'facebook-domain-verification',
		),
		'ga4'                   => array(
			'section'     => 'analytics',
			'label'       => __( 'Google Analytics 4', 'drift-creative-systems-tags' ),
			'description' => __( 'Measurement ID from Google Analytics: Admin → Data streams → your web stream. You can also paste the whole gtag.js snippet and the ID is picked out of it.', 'drift-creative-systems-tags' ),
			'placeholder' => 'G-XXXXXXXXXX',
			'pattern'     => '/^G-[A-Z0-9]{4,20}$/',
			'extract'     => '/\b(G-[A-Z0-9]{4,20})\b/i',
			'case'        => 'upper',
			'render'      => 'drift_tags_render_ga4',
		),
		'gtm'                   => array(
			'section'     => 'analytics',
			'label'       => __( 'Google Tag Manager', 'drift-creative-systems-tags' ),
			'description' => __( 'Container ID, shown next to your workspace name in Tag Manager. Adds the script in the head and the fallback straight after the opening body tag.', 'drift-creative-systems-tags' ),
			'placeholder' => 'GTM-XXXXXXX',
			'pattern'     => '/^GTM-[A-Z0-9]{4,20}$/',
			'extract'     => '/\b(GTM-[A-Z0-9]{4,20})\b/i',
			'case'        => 'upper',
			'render'      => 'drift_tags_render_gtm',
		),
		'meta_pixel'            => array(
			'section'     => 'analytics',
			'label'       => __( 'Meta Pixel', 'drift-creative-systems-tags' ),
			'description' => __( 'Pixel (dataset) ID from Meta Events Manager, a long number. Tracks a PageView on every page.', 'drift-creative-systems-tags' ),
			'placeholder' => '123456789012345',
			'pattern'     => '/^\d{10,20}$/',
			'extract'     => '/fbq\(\s*["\']init["\']\s*,\s*["\'](\d{10,20})["\']/',
			'case'        => '',
			'render'      => 'drift_tags_render_meta_pixel',
		),
		'clarity'               => array(
			'section'     => 'analytics',
			'label'       => __( 'Microsoft Clarity', 'drift-creative-systems-tags' ),
			'description' => __( 'Project ID from Clarity: Settings → Overview.', 'drift-creative-systems-tags' ),
			'placeholder' => 'abcde12345',
			'pattern'     => '/^[a-z0-9]{6,20}$/',
			'extract'     => '/["\']script["\']\s*,\s*["\']([a-z0-9]{6,20})["\']/i',
			'case'        => 'lower',
			'render'      => 'drift_tags_render_clarity',
		),
	);

	/**
	 * Filters the supported services. An add-on can register its own service
	 * with the keys documented on drift_tags_services().
	 *
	 * @param array $services Service ID => settings.
	 */
	$services = apply_filters( 'drift_tags_services', $services );

	if ( ! is_array( $services ) ) {
		return array();
	}

	// Drop anything that can't be validated or printed.
	return array_filter(
		$services,
		function ( $service ) {
			return is_array( $service )
				&& ! empty( $service['label'] )
				&& ! empty( $service['pattern'] )
				&& isset( $service['render'] )
				&& is_callable( $service['render'] );
		}
	);
}

/**
 * Saved settings: service ID => value, plus consent_mode and indexnow.
 *
 * @return array<string, string|int>
 */
function drift_tags_get_settings() {
	$settings = get_option( DRIFT_TAGS_OPTION, array() );

	return is_array( $settings ) ? $settings : array();
}

/**
 * One saved value, or an empty string.
 *
 * @param string $id Service ID.
 * @return string
 */
function drift_tags_get_value( $id ) {
	$settings = drift_tags_get_settings();

	return ( isset( $settings[ $id ] ) && is_string( $settings[ $id ] ) ) ? $settings[ $id ] : '';
}

/**
 * Whether the Google Consent Mode default block is turned on.
 *
 * @return bool
 */
function drift_tags_consent_mode_enabled() {
	$settings = drift_tags_get_settings();

	return ! empty( $settings['consent_mode'] );
}

/**
 * Capability needed to see and save the settings.
 *
 * @return string
 */
function drift_tags_capability() {
	/**
	 * Filters the capability needed to see and save the Drift: Tags settings.
	 *
	 * @param string $capability Default manage_options.
	 */
	return (string) apply_filters( 'drift_tags_capability', 'manage_options' );
}

// ---------------------------------------------------------------------------
// Settings registration and validation
// ---------------------------------------------------------------------------

add_action( 'admin_init', 'drift_tags_register_settings' );
/**
 * Registers the option and one field per service.
 *
 * @return void
 */
function drift_tags_register_settings() {
	register_setting(
		DRIFT_TAGS_OPTION_GROUP,
		DRIFT_TAGS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'drift_tags_sanitize_settings',
			'default'           => array(),
			'show_in_rest'      => false,
		)
	);

	foreach ( drift_tags_services() as $id => $service ) {
		add_settings_field(
			'drift_tags_' . $id,
			esc_html( $service['label'] ),
			'drift_tags_render_field',
			DRIFT_TAGS_PAGE_SLUG,
			isset( $service['section'] ) ? $service['section'] : 'analytics',
			array(
				'id'        => $id,
				'service'   => $service,
				'label_for' => 'drift-tags-' . $id,
			)
		);
	}

	add_settings_field(
		'drift_tags_consent_mode',
		esc_html__( 'Google Consent Mode', 'drift-creative-systems-tags' ),
		'drift_tags_render_consent_field',
		DRIFT_TAGS_PAGE_SLUG,
		'consent',
		array( 'label_for' => 'drift-tags-consent-mode' )
	);

	add_settings_field(
		'drift_tags_indexnow',
		esc_html__( 'IndexNow', 'drift-creative-systems-tags' ),
		'drift_tags_indexnow_render_field',
		DRIFT_TAGS_PAGE_SLUG,
		'indexnow',
		array( 'label_for' => 'drift-tags-indexnow' )
	);
}

/*
 * options.php checks manage_options for every option group unless told
 * otherwise, so a filtered capability could see the page but not save.
 */
add_filter( 'option_page_capability_' . DRIFT_TAGS_OPTION_GROUP, 'drift_tags_capability' );

/**
 * Turns one submitted value into a valid ID or token.
 *
 * Pasted snippets and meta tags are reduced to the ID they contain; only the
 * ID is ever stored.
 *
 * @param string $raw     Submitted value.
 * @param array  $service Service settings.
 * @return string|false Clean value, '' when empty, false when invalid.
 */
function drift_tags_parse_value( $raw, $service ) {
	// options.php has already unslashed the submitted option.
	$value = trim( $raw );

	if ( '' === $value ) {
		return '';
	}

	if ( ! empty( $service['extract'] ) && preg_match( $service['extract'], $value, $matches ) ) {
		$value = $matches[1];
	}

	$value = trim( $value );

	if ( isset( $service['case'] ) && 'upper' === $service['case'] ) {
		$value = strtoupper( $value );
	} elseif ( isset( $service['case'] ) && 'lower' === $service['case'] ) {
		$value = strtolower( $value );
	}

	return preg_match( $service['pattern'], $value ) ? $value : false;
}

/**
 * Validates every field. An invalid value is reported and the previously
 * saved value is kept, so a typo never removes a working tag.
 *
 * @param mixed $input Submitted values.
 * @return array<string, string|int>
 */
function drift_tags_sanitize_settings( $input ) {
	$saved = drift_tags_get_settings();

	if ( ! is_array( $input ) ) {
		return $saved;
	}

	$clean = array();

	foreach ( drift_tags_services() as $id => $service ) {
		$raw = ( isset( $input[ $id ] ) && is_string( $input[ $id ] ) ) ? $input[ $id ] : '';

		$value = drift_tags_parse_value( $raw, $service );

		if ( false === $value ) {
			add_settings_error(
				DRIFT_TAGS_OPTION,
				'drift_tags_invalid_' . $id,
				sprintf(
					/* translators: %s: service name, e.g. Google Analytics 4. */
					__( '%s: that doesn\'t look like a valid ID, so the previous value was kept.', 'drift-creative-systems-tags' ),
					$service['label']
				)
			);
			$value = isset( $saved[ $id ] ) && is_string( $saved[ $id ] ) ? $saved[ $id ] : '';
		}

		$clean[ $id ] = $value;
	}

	$clean['consent_mode'] = empty( $input['consent_mode'] ) ? 0 : 1;
	$clean['indexnow']     = empty( $input['indexnow'] ) ? 0 : 1;

	return $clean;
}

// ---------------------------------------------------------------------------
// Admin screen
// ---------------------------------------------------------------------------

add_action( 'admin_menu', 'drift_tags_add_menu' );
/**
 * Adds Settings → Drift: Tags.
 *
 * @return void
 */
function drift_tags_add_menu() {
	add_options_page(
		__( 'Drift: Tags', 'drift-creative-systems-tags' ),
		__( 'Drift: Tags', 'drift-creative-systems-tags' ),
		drift_tags_capability(),
		DRIFT_TAGS_PAGE_SLUG,
		'drift_tags_render_settings_page'
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'drift_tags_add_settings_link' );
/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param array $links Action links.
 * @return array
 */
function drift_tags_add_settings_link( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . DRIFT_TAGS_PAGE_SLUG ) ) . '">' . esc_html__( 'Settings', 'drift-creative-systems-tags' ) . '</a>';
	array_unshift( $links, $settings_link );
	return $links;
}

add_filter( 'admin_footer_text', 'drift_tags_admin_footer_text' );
/**
 * Shows the copyright and company details in the admin footer, on this plugin's settings screen only.
 *
 * @param string $text Footer text.
 * @return string
 */
function drift_tags_admin_footer_text( $text ) {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'settings_page_' . DRIFT_TAGS_PAGE_SLUG !== $screen->id ) {
		return $text;
	}
	return 'Copyright &copy; ' . ( '2026' === wp_date( 'Y' ) ? '2026' : '2026&ndash;' . esc_html( wp_date( 'Y' ) ) ) . ' Drift Creative Systems Ltd &middot; Registered in England and Wales, company number 17548220. Registered office: 167-169 Great Portland Street, 5th Floor, London W1W 5PF';
}

add_action( 'admin_enqueue_scripts', 'drift_tags_admin_assets' );
/**
 * Settings screen styles, on that screen only.
 *
 * @param string $hook_suffix Current admin page.
 * @return void
 */
function drift_tags_admin_assets( $hook_suffix ) {
	if ( 'settings_page_' . DRIFT_TAGS_PAGE_SLUG !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style( 'drift-tags-admin', DRIFT_TAGS_URL . 'assets/admin.css', array(), DRIFT_TAGS_VERSION );
}

/**
 * Drift monogram. Fixed markup; only the fill is variable.
 *
 * @param string $fill Fill colour.
 * @param int    $size Width and height in px.
 * @return string
 */
function drift_tags_mark_svg( $fill = 'currentColor', $size = 32 ) {
	$paths = array(
		'M17 12H54C77 12 91 29 91 50C91 72 76 88 54 88H45L55 76H54C70 76 79 64 79 50C79 35 69 24 54 24H29V44H17Z',
		'M17 55H29L17 67Z',
		'M41 55H54L25 88H12Z',
		'M55 76H70L59 88H43Z',
	);

	$svg = sprintf( '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 100 100" aria-hidden="true" focusable="false">', (int) $size );
	foreach ( $paths as $d ) {
		$svg .= '<path fill="' . esc_attr( $fill ) . '" d="' . esc_attr( $d ) . '"/>';
	}

	return $svg . '</svg>';
}

/**
 * One single-line ID field.
 *
 * @param array $args Field arguments from add_settings_field().
 * @return void
 */
function drift_tags_render_field( $args ) {
	$id       = $args['id'];
	$service  = $args['service'];
	$field_id = 'drift-tags-' . $id;
	?>
	<input
		type="text"
		name="<?php echo esc_attr( DRIFT_TAGS_OPTION . '[' . $id . ']' ); ?>"
		id="<?php echo esc_attr( $field_id ); ?>"
		value="<?php echo esc_attr( drift_tags_get_value( $id ) ); ?>"
		class="regular-text code"
		placeholder="<?php echo esc_attr( isset( $service['placeholder'] ) ? $service['placeholder'] : '' ); ?>"
		autocomplete="off"
		spellcheck="false"
		aria-describedby="<?php echo esc_attr( $field_id . '-description' ); ?>"
	/>
	<?php if ( ! empty( $service['description'] ) ) : ?>
		<p class="description" id="<?php echo esc_attr( $field_id . '-description' ); ?>"><?php echo esc_html( $service['description'] ); ?></p>
	<?php endif; ?>
	<?php
}

/**
 * Consent Mode checkbox.
 *
 * @return void
 */
function drift_tags_render_consent_field() {
	?>
	<label for="drift-tags-consent-mode">
		<input
			type="checkbox"
			name="<?php echo esc_attr( DRIFT_TAGS_OPTION . '[consent_mode]' ); ?>"
			id="drift-tags-consent-mode"
			value="1"
			aria-describedby="drift-tags-consent-mode-description"
			<?php checked( drift_tags_consent_mode_enabled() ); ?>
		/>
		<?php esc_html_e( 'Deny analytics and ad storage by default until a visitor gives consent', 'drift-creative-systems-tags' ); ?>
	</label>
	<p class="description" id="drift-tags-consent-mode-description"><?php esc_html_e( 'Sets Google Consent Mode v2 defaults before the Google Analytics and Tag Manager tags load. Your cookie consent tool then updates consent when a visitor accepts. Only turn this on if you use a consent tool that supports Consent Mode, and turn off any Consent Mode default in that tool so it isn\'t set twice. Consent Mode applies to Google tags only.', 'drift-creative-systems-tags' ); ?></p>
	<?php
}

/**
 * Settings screen: one card per section.
 *
 * @return void
 */
function drift_tags_render_settings_page() {
	if ( ! current_user_can( drift_tags_capability() ) ) {
		return;
	}

	$sections             = drift_tags_sections();
	$sections['indexnow'] = array(
		'title'       => __( 'Search engine updates', 'drift-creative-systems-tags' ),
		'description' => __( 'IndexNow lets Bing, Yandex and other participating search engines know about new and changed pages. Google doesn\'t use it.', 'drift-creative-systems-tags' ),
	);
	$sections['consent']  = array(
		'title'       => __( 'Consent', 'drift-creative-systems-tags' ),
		'description' => __( 'The services above can set cookies and collect visitor data. Cover them in your privacy policy and, where the law requires it, get consent before they load, for example with a cookie consent plugin.', 'drift-creative-systems-tags' ),
	);
	?>
	<div class="wrap drift-tags">
		<h1 class="drift-tags__title">
			<span class="drift-tags__mark"><?php echo drift_tags_mark_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup, attributes escaped in drift_tags_mark_svg(). ?></span>
			<?php echo esc_html( get_admin_page_title() ); ?>
		</h1>
		<hr class="wp-header-end">

		<?php if ( '' !== drift_tags_get_value( 'ga4' ) && '' !== drift_tags_get_value( 'gtm' ) ) : ?>
			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'You\'ve added both Google Analytics 4 and Google Tag Manager. If GA4 is already set up as a tag inside your Tag Manager container, clear the Google Analytics 4 field so page views aren\'t counted twice.', 'drift-creative-systems-tags' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( DRIFT_TAGS_OPTION_GROUP ); ?>

			<?php foreach ( $sections as $section_id => $section ) : ?>
				<div class="drift-tags__card">
					<h2 class="drift-tags__card-title"><?php echo esc_html( $section['title'] ); ?></h2>
					<p class="drift-tags__intro"><?php echo esc_html( $section['description'] ); ?></p>
					<table class="form-table" role="presentation">
						<?php do_settings_fields( DRIFT_TAGS_PAGE_SLUG, $section_id ); ?>
					</table>
				</div>
			<?php endforeach; ?>

			<?php
			/**
			 * Fires after the settings cards, inside the settings form.
			 */
			do_action( 'drift_tags_settings_after_fields' );

			submit_button();
			?>
		</form>
	</div>
	<?php
}

// ---------------------------------------------------------------------------
// Front-end output: fixed templates, validated IDs only
// ---------------------------------------------------------------------------

/**
 * Verification meta tag.
 *
 * @param string $value    Token.
 * @param string $location 'head' or 'body'.
 * @param string $id       Service ID.
 * @param array  $service  Service settings.
 * @return string
 */
function drift_tags_render_verification( $value, $location, $id, $service ) {
	if ( 'head' !== $location || empty( $service['meta_name'] ) ) {
		return '';
	}

	return sprintf( '<meta name="%s" content="%s" />', esc_attr( $service['meta_name'] ), esc_attr( $value ) );
}

/**
 * Google Analytics 4 (gtag.js).
 *
 * @param string $value    Measurement ID.
 * @param string $location 'head' or 'body'.
 * @return string
 */
function drift_tags_render_ga4( $value, $location ) {
	if ( 'head' !== $location ) {
		return '';
	}

	$src = add_query_arg( 'id', rawurlencode( $value ), 'https://www.googletagmanager.com/gtag/js' );

	$inline = "window.dataLayer = window.dataLayer || [];\n"
		. "function gtag(){dataLayer.push(arguments);}\n"
		. "gtag('js', new Date());\n"
		. 'gtag(\'config\', ' . wp_json_encode( $value ) . ');';

	return wp_get_script_tag(
		array(
			'async' => true,
			'src'   => esc_url_raw( $src ), // wp_get_script_tag() runs esc_attr() on attributes.
		)
	) . wp_get_inline_script_tag( $inline );
}

/**
 * Google Tag Manager: script in the head, noscript fallback in the body.
 *
 * @param string $value    Container ID.
 * @param string $location 'head' or 'body'.
 * @return string
 */
function drift_tags_render_gtm( $value, $location ) {
	if ( 'body' === $location ) {
		$src = add_query_arg( 'id', rawurlencode( $value ), 'https://www.googletagmanager.com/ns.html' );

		return '<noscript><iframe src="' . esc_url( $src ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
	}

	if ( 'head' !== $location ) {
		return '';
	}

	$inline = "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});"
		. "var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';"
		. "j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);"
		. "})(window,document,'script','dataLayer'," . wp_json_encode( $value ) . ');';

	return wp_get_inline_script_tag( $inline );
}

/**
 * Meta Pixel base code with a PageView event.
 *
 * @param string $value    Pixel ID.
 * @param string $location 'head' or 'body'.
 * @return string
 */
function drift_tags_render_meta_pixel( $value, $location ) {
	if ( 'body' === $location ) {
		$src = add_query_arg(
			array(
				'id'       => rawurlencode( $value ),
				'ev'       => 'PageView',
				'noscript' => '1',
			),
			'https://www.facebook.com/tr'
		);

		return '<noscript><img height="1" width="1" style="display:none" alt="" src="' . esc_url( $src ) . '" /></noscript>';
	}

	if ( 'head' !== $location ) {
		return '';
	}

	$inline = "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?"
		. 'n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;'
		. "n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;"
		. 's=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}'
		. "(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');\n"
		. 'fbq(\'init\', ' . wp_json_encode( $value ) . ");\n"
		. "fbq('track', 'PageView');";

	return wp_get_inline_script_tag( $inline );
}

/**
 * Microsoft Clarity.
 *
 * @param string $value    Project ID.
 * @param string $location 'head' or 'body'.
 * @return string
 */
function drift_tags_render_clarity( $value, $location ) {
	if ( 'head' !== $location ) {
		return '';
	}

	$inline = '(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};'
		. 't=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;'
		. 'y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);'
		. '})(window,document,"clarity","script",' . wp_json_encode( $value ) . ');';

	return wp_get_inline_script_tag( $inline );
}

/**
 * Google Consent Mode v2 defaults. Printed before any Google tag.
 *
 * @return string
 */
function drift_tags_render_consent_default() {
	$inline = "window.dataLayer = window.dataLayer || [];\n"
		. "function gtag(){dataLayer.push(arguments);}\n"
		. "gtag('consent', 'default', {ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', analytics_storage: 'denied', wait_for_update: 500});";

	return wp_get_inline_script_tag( $inline );
}

/**
 * Builds the HTML for one location from the saved IDs.
 *
 * @param string $location 'head' or 'body'.
 * @return string
 */
function drift_tags_build_location( $location ) {
	$parts = array();

	$has_google = '' !== drift_tags_get_value( 'ga4' ) || '' !== drift_tags_get_value( 'gtm' );
	if ( 'head' === $location && $has_google && drift_tags_consent_mode_enabled() ) {
		/** This filter is documented below. */
		$parts[] = (string) apply_filters( 'drift_tags_output', drift_tags_render_consent_default(), 'consent_mode', $location );
	}

	foreach ( drift_tags_services() as $id => $service ) {
		$value = drift_tags_get_value( $id );

		// Re-check on output, in case the option was changed outside the settings screen.
		if ( '' === $value || ! preg_match( $service['pattern'], $value ) ) {
			continue;
		}

		$html = (string) call_user_func( $service['render'], $value, $location, $id, $service );
		if ( '' === $html ) {
			continue;
		}

		/**
		 * Filters one service's output. Return an empty string to skip it, for
		 * example until a visitor has given consent, or on certain pages.
		 *
		 * @param string $html     Generated HTML.
		 * @param string $id       Service ID, or 'consent_mode'.
		 * @param string $location 'head' or 'body'.
		 */
		$parts[] = (string) apply_filters( 'drift_tags_output', $html, $id, $location );
	}

	return implode( "\n", array_filter( $parts ) );
}

add_action( 'wp_head', 'drift_tags_print_head', 1 );
/**
 * Prints the head tags as early as possible inside <head>.
 *
 * @return void
 */
function drift_tags_print_head() {
	drift_tags_print( 'head' );
}

add_action( 'wp_body_open', 'drift_tags_print_body', 1 );
/**
 * Prints the noscript fallbacks straight after the opening <body> tag.
 *
 * @return void
 */
function drift_tags_print_body() {
	drift_tags_print( 'body' );
}

/**
 * Prints one location.
 *
 * @param string $location 'head' or 'body'.
 * @return void
 */
function drift_tags_print( $location ) {
	$html = drift_tags_build_location( $location );

	if ( '' === $html ) {
		return;
	}

	// Built from fixed templates; every saved value is escaped inside the render functions above.
	echo "\n" . $html . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
