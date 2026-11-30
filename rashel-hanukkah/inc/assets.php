<?php
/**
 * Asset loading.
 *
 * Rules this file exists to enforce (Multi Digital standard 9.3, 16.5):
 * - Nothing loads on a page that does not need it.
 * - No third-party host: fonts, images and video are shipped with the plugin.
 * - Minified files are served in production, sources when SCRIPT_DEBUG is on.
 * - Scripts are deferred; the stylesheets are the only render-blocking resources.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The file to serve for an asset: the minified build, or the source when
 * SCRIPT_DEBUG is on or the build is missing.
 *
 * @param string $relative Source file, relative to the plugin (assets/css/main.css).
 * @return string Path relative to the plugin.
 */
function rsh_asset_file( $relative ) {
	$min   = (string) preg_replace( '/\.(css|js)$/', '.min.$1', $relative );
	$debug = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;

	return ! $debug && file_exists( RSH_DIR . '/' . $min ) ? $min : $relative;
}

/**
 * Version for an asset's URL: the plugin version and a short hash of the file,
 * so a changed file gets a new URL and no browser, page cache or CDN keeps
 * serving the old one after an update.
 *
 * @param string $relative File relative to the plugin, as returned by rsh_asset_file().
 * @return string
 */
function rsh_asset_version( $relative ) {
	static $versions = array();

	if ( ! isset( $versions[ $relative ] ) ) {
		$hash                  = is_readable( RSH_DIR . '/' . $relative ) ? md5_file( RSH_DIR . '/' . $relative ) : false;
		$versions[ $relative ] = RSH_VERSION . ( false === $hash ? '' : '-' . substr( $hash, 0, 8 ) );
	}

	return $versions[ $relative ];
}

/**
 * Enqueue one of the plugin's stylesheets.
 *
 * @param non-empty-string $handle   Handle.
 * @param string           $relative Source file relative to the plugin.
 * @param string[]         $deps     Dependencies.
 * @return void
 */
function rsh_enqueue_style( $handle, $relative, array $deps = array() ) {
	$file = rsh_asset_file( $relative );

	wp_enqueue_style( $handle, rsh_asset( $file ), $deps, rsh_asset_version( $file ) );
}

/**
 * Enqueue one of the plugin's scripts: in the footer, deferred.
 *
 * @param non-empty-string $handle   Handle.
 * @param string           $relative Source file relative to the plugin.
 * @return void
 */
function rsh_enqueue_script( $handle, $relative ) {
	$file = rsh_asset_file( $relative );

	wp_enqueue_script(
		$handle,
		rsh_asset( $file ),
		array(),
		rsh_asset_version( $file ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * The landing page's styles and scripts. Nothing is loaded anywhere else on
 * the site.
 *
 * @return void
 */
function rsh_enqueue_assets() {
	if ( ! rsh_is_landing() ) {
		return;
	}

	/*
	 * The landing page gets its four scripts as one built file and its two
	 * stylesheets as another (two requests instead of six). Each script looks
	 * for its own markup and does nothing without it, so the bundle is safe
	 * when the toolbar is switched off. With SCRIPT_DEBUG, or before the build
	 * has run, the sources load one by one.
	 */
	$bundle  = 'assets/js/landing-bundle.min.js';
	$styles  = 'assets/css/landing-bundle.min.css';
	$bundled = ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( RSH_DIR . '/' . $bundle ) && file_exists( RSH_DIR . '/' . $styles );

	if ( $bundled ) {
		rsh_enqueue_style( 'rsh-main', $styles );
	} else {
		rsh_enqueue_style( 'rsh-main', 'assets/css/main.css' );
	}

	if ( ! $bundled ) {
		if ( rsh_a11y_enabled() ) {
			rsh_enqueue_script( 'rsh-a11y', 'assets/js/a11y.js' );
		}

		rsh_enqueue_script( 'rsh-privacy', 'assets/js/privacy.js' );
	}

	if ( $bundled ) {
		rsh_enqueue_script( 'rsh-landing', $bundle );
	} else {
		rsh_enqueue_style( 'rsh-landing', 'assets/css/landing.css', array( 'rsh-main' ) );
		rsh_enqueue_script( 'rsh-landing', 'assets/js/landing.js' );
		rsh_enqueue_script( 'rsh-forms', 'assets/js/forms.js' );
	}

	// Both values are public and the same for every visitor, so the page stays cacheable.
	wp_add_inline_script(
		'rsh-landing',
		'window.rshLanding=' . wp_json_encode(
			array(
				'deadline'    => rsh_deadline() * 1000,
				'payUtm'      => (bool) rsh_setting( 'pay_utm' ),
				'payCampaign' => (string) rsh_setting( 'pay_campaign' ),
			)
		) . ';',
		'before'
	);

	/*
	 * Only endpoints and strings: no nonce here on purpose. Under a full-page
	 * cache (LiteSpeed, WP Rocket, Cloudflare) a printed nonce eventually goes
	 * stale, so the script pulls a fresh one from the REST route on first use.
	 */
	wp_add_inline_script(
		$bundled ? 'rsh-landing' : 'rsh-forms',
		'window.rshForms=' . wp_json_encode(
			array(
				'submit'  => esc_url_raw( rest_url( 'rashel/v1/lead' ) ),
				'nonce'   => esc_url_raw( rest_url( 'rashel/v1/nonce' ) ),
				'strings' => array(
					'sending'  => __( 'שולחת…', 'rashel-hanukkah' ),
					'error'    => __( 'משהו לא עבד. אפשר לנסות שוב או להתקשר אלינו.', 'rashel-hanukkah' ),
					'fix'      => __( 'יש שדה שצריך לתקן לפני השליחה.', 'rashel-hanukkah' ),
					'name'     => __( 'צריך למלא שם.', 'rashel-hanukkah' ),
					'phone'    => __( 'צריך למלא מספר טלפון.', 'rashel-hanukkah' ),
					'phoneBad' => __( 'מספר הטלפון לא נראה תקין. אפשר לבדוק אותו שוב?', 'rashel-hanukkah' ),
					'emailBad' => __( 'כתובת האימייל לא נראית תקינה. אפשר לתקן אותה או להשאיר את השדה ריק.', 'rashel-hanukkah' ),
					'okTitle'  => rsh_text( 'form_ok_ttl' ),
				),
			)
		) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'rsh_enqueue_assets' );

/**
 * Preload the fonts that paint above the fold, so the first text does not wait
 * for the stylesheet to discover them.
 *
 * @return void
 */
function rsh_preload_fonts() {
	if ( ! rsh_is_landing() ) {
		return;
	}

	$fonts = array(
		'oscar-regular.woff2' => 'font/woff2',
		'afek-black.woff2'    => 'font/woff2',
	);

	foreach ( $fonts as $font => $type ) {
		printf(
			'<link rel="preload" href="%1$s" as="font" type="%2$s" crossorigin>' . "\n",
			esc_url( rsh_asset( 'assets/fonts/' . $font ) ),
			esc_attr( $type )
		);
	}
}
add_action( 'wp_head', 'rsh_preload_fonts', 1 );

/**
 * Strip, on the landing page, core output the page does not use. Each removal
 * is a real request or a real payload the visitor would otherwise download
 * for nothing. The rest of the site keeps all of it.
 *
 * @return void
 */
function rsh_dequeue_unused() {
	if ( ! rsh_is_landing() ) {
		return;
	}

	// Emoji: a script plus an inline stylesheet, for a feature browsers ship.
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );

	// oEmbed discovery and the embed script: the page embeds nothing.
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	wp_dequeue_script( 'wp-embed' );

	// Header noise with no consumer here.
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );

	// The page renders no editor blocks and styles every element itself.
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
}
add_action( 'wp_enqueue_scripts', 'rsh_dequeue_unused', 100 );

/**
 * The design is right-to-left whatever the site locale is set to, so on the
 * landing page the document direction and language are stated when the locale
 * did not.
 *
 * @param string $output Attribute string from language_attributes().
 * @return string
 */
function rsh_force_rtl_attributes( $output ) {
	if ( is_admin() || ! rsh_is_landing() ) {
		return $output;
	}

	if ( false === strpos( $output, 'dir=' ) ) {
		$output .= ' dir="rtl"';
	}

	if ( ! is_rtl() ) {
		$output = (string) preg_replace( '/lang="[^"]*"/', 'lang="he-IL"', $output );
	}

	return $output;
}
add_filter( 'language_attributes', 'rsh_force_rtl_attributes' );

/**
 * Drop the s.w.org prefetch on the landing page: nothing there resolves that host.
 *
 * @param string[] $urls          Resource hint URLs.
 * @param string   $relation_type Hint type.
 * @return string[]
 */
function rsh_clean_resource_hints( $urls, $relation_type ) {
	if ( rsh_is_landing() && 'dns-prefetch' === $relation_type ) {
		$urls = array_filter(
			$urls,
			static function ( $url ) {
				return false === strpos( (string) $url, 's.w.org' );
			}
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'rsh_clean_resource_hints', 10, 2 );

/**
 * Admin styles for the plugin's own screens only.
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function rsh_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'rsh-dashboard' ) ) {
		return;
	}

	$file = rsh_asset_file( 'assets/css/admin.css' );

	wp_enqueue_style( 'rsh-admin', rsh_asset( $file ), array(), rsh_asset_version( $file ) );

	if ( 'media' !== rsh_dashboard_tab() ) {
		return;
	}

	wp_enqueue_media();

	$script = rsh_asset_file( 'assets/js/admin.js' );

	wp_enqueue_script( 'rsh-admin', rsh_asset( $script ), array( 'media-editor', 'wp-a11y' ), rsh_asset_version( $script ), true );
	wp_localize_script(
		'rsh-admin',
		'rshAdmin',
		array(
			'pickImage'  => __( 'בחירת תמונה', 'rashel-hanukkah' ),
			'pickVideo'  => __( 'בחירת סרטון', 'rashel-hanukkah' ),
			'pickImages' => __( 'בחירת תמונות לגלריה', 'rashel-hanukkah' ),
			'use'        => __( 'שימוש בקובץ', 'rashel-hanukkah' ),
			'fromMedia'  => __( 'קובץ מספריית המדיה', 'rashel-hanukkah' ),
			'original'   => __( 'הקובץ המקורי של העיצוב', 'rashel-hanukkah' ),
			'noAlt'      => __( 'אין תיאור לתמונה', 'rashel-hanukkah' ),
			'moved'      => __( 'התמונה הוזזה.', 'rashel-hanukkah' ),
			'removed'    => __( 'התמונה הוסרה מהרשימה.', 'rashel-hanukkah' ),
			'added'      => __( 'התמונות נוספו לרשימה.', 'rashel-hanukkah' ),
			'full'       => __( 'הרשימה מלאה.', 'rashel-hanukkah' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'rsh_admin_assets' );
