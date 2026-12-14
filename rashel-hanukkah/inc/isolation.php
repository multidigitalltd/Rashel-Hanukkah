<?php
/**
 * Keeps the host site's theme and page builder out of the landing page.
 *
 * The landing page is a complete design of its own. On that page only, the
 * plugin drops everything that comes from the active theme (and its parent),
 * from Elementor, and from any other plugin the administrator ticked in the
 * dashboard (a second accessibility toolbar, for instance):
 *
 * - their callbacks on the hooks that print into the page are unhooked;
 * - their stylesheets and scripts are dequeued, and refused again when
 *   printed, in case something enqueues them late.
 *
 * "Theirs" is decided by where the code or the file lives on disk, never by
 * guessing names. Everything else (analytics, a cookie banner, a chat widget)
 * keeps working as on the rest of the site. No other page is touched.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Hooks through which a theme or a plugin prints into the page. */
const RSH_ISOLATED_HOOKS = array( 'wp_head', 'wp_body_open', 'wp_footer', 'wp_enqueue_scripts', 'wp_print_styles', 'wp_print_scripts', 'wp_print_footer_scripts', 'body_class' );

/**
 * Folder names of the active plugins, without this plugin and without
 * single-file plugins.
 *
 * @return string[]
 */
function rsh_active_plugin_slugs() {
	$files = (array) get_option( 'active_plugins', array() );

	if ( is_multisite() ) {
		$files = array_merge( $files, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}

	$own   = dirname( plugin_basename( RSH_FILE ) );
	$slugs = array();

	foreach ( $files as $file ) {
		$slug = dirname( (string) $file );

		if ( '.' !== $slug && $slug !== $own ) {
			$slugs[ $slug ] = $slug;
		}
	}

	return array_values( $slugs );
}

/**
 * The plugins kept out of the landing page: the administrator's choice, or,
 * until one is saved, the page builder and accessibility toolbars.
 *
 * @return string[] Plugin folder names.
 */
function rsh_blocked_plugins() {
	$active = rsh_active_plugin_slugs();
	$saved  = get_option( 'rsh_blocked_plugins', null );

	if ( is_array( $saved ) ) {
		return array_values( array_intersect( $active, array_map( 'strval', $saved ) ) );
	}

	return array_values( array_filter( $active, 'rsh_blocked_by_default' ) );
}

/**
 * Directories whose code and files stay out of the landing page, normalized,
 * each with a trailing slash.
 *
 * @return string[]
 */
function rsh_blocked_dirs() {
	static $dirs = null;

	if ( null === $dirs ) {
		$dirs = array( get_template_directory(), get_stylesheet_directory() );

		foreach ( rsh_blocked_plugins() as $slug ) {
			$dirs[] = WP_PLUGIN_DIR . '/' . $slug;
		}

		$dirs = array_values( array_unique( array_map( static fn( $dir ) => trailingslashit( wp_normalize_path( (string) $dir ) ), $dirs ) ) );
	}

	return $dirs;
}

/**
 * Addresses that match rsh_blocked_dirs(), plus the folder where Elementor
 * writes its generated stylesheets. Scheme-less, each with a trailing slash.
 *
 * @return string[]
 */
function rsh_blocked_urls() {
	static $urls = null;

	if ( null === $urls ) {
		$urls = array( get_template_directory_uri(), get_stylesheet_directory_uri() );

		foreach ( rsh_blocked_plugins() as $slug ) {
			$urls[] = plugins_url( $slug );

			if ( str_starts_with( $slug, 'elementor' ) ) {
				$urls[] = wp_get_upload_dir()['baseurl'] . '/elementor';
			}
		}

		$urls = array_values( array_unique( array_map( static fn( $url ) => trailingslashit( (string) preg_replace( '#^https?:#', '', (string) $url ) ), $urls ) ) );
	}

	return $urls;
}

/**
 * Is this asset served from a blocked folder?
 *
 * @param string $src Address of a stylesheet or a script.
 * @return bool
 */
function rsh_blocked_src( $src ) {
	return rsh_path_blocked( (string) preg_replace( '#^https?:#', '', $src ), rsh_blocked_urls() );
}

/**
 * The file a hook callback is defined in, or an empty string when it cannot
 * be told (a core function, a missing method).
 *
 * @param mixed $callback Callback as stored by WordPress.
 * @return string
 */
function rsh_callback_file( $callback ) {
	try {
		if ( is_string( $callback ) && str_contains( $callback, '::' ) ) {
			$callback = explode( '::', $callback, 2 );
		}

		if ( $callback instanceof Closure || ( is_string( $callback ) && function_exists( $callback ) ) ) {
			$reflection = new ReflectionFunction( $callback );
		} elseif ( is_array( $callback ) && 2 === count( $callback ) && is_string( $callback[1] ) && ( is_object( $callback[0] ) || ( is_string( $callback[0] ) && class_exists( $callback[0] ) ) ) ) {
			$reflection = method_exists( $callback[0], $callback[1] ) ? new ReflectionMethod( $callback[0], $callback[1] ) : new ReflectionClass( $callback[0] );
		} elseif ( is_object( $callback ) ) {
			$reflection = new ReflectionClass( $callback );
		} else {
			return '';
		}
	} catch ( ReflectionException $error ) {
		return '';
	}

	return wp_normalize_path( (string) $reflection->getFileName() );
}

/**
 * Unhook, on the landing page, every callback that lives in a blocked folder.
 *
 * Runs twice: once before the template loads, and once as <head> starts, for
 * anything hooked in between.
 *
 * @return void
 */
function rsh_isolate_hooks() {
	global $wp_filter;

	if ( ! rsh_is_landing() ) {
		return;
	}

	$dirs = rsh_blocked_dirs();

	foreach ( RSH_ISOLATED_HOOKS as $hook ) {
		if ( ! isset( $wp_filter[ $hook ] ) ) {
			continue;
		}

		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $entry ) {
				if ( rsh_path_blocked( rsh_callback_file( $entry['function'] ), $dirs ) ) {
					remove_filter( $hook, $entry['function'], $priority );
				}
			}
		}
	}

	// "Additional CSS" from the Customizer is written for the theme.
	remove_action( 'wp_head', 'wp_custom_css_cb', 101 );
}
add_action( 'template_redirect', 'rsh_isolate_hooks', 0 );
add_action( 'wp_head', 'rsh_isolate_hooks', PHP_INT_MIN );

/**
 * Dequeue, on the landing page, the stylesheets and scripts served from a
 * blocked folder.
 *
 * @return void
 */
function rsh_isolate_assets() {
	if ( ! rsh_is_landing() ) {
		return;
	}

	foreach ( array( wp_styles(), wp_scripts() ) as $assets ) {
		foreach ( $assets->queue as $handle ) {
			$src = isset( $assets->registered[ $handle ] ) ? $assets->registered[ $handle ]->src : '';

			if ( is_string( $src ) && '' !== $src && rsh_blocked_src( $src ) ) {
				$assets->dequeue( $handle );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'rsh_isolate_assets', PHP_INT_MAX );
add_action( 'wp_footer', 'rsh_isolate_assets', 0 );

/**
 * Last line of defence: refuse a blocked stylesheet or script when it is
 * about to be printed, whoever enqueued it and whenever.
 *
 * @param string $tag    The <link> or <script> markup.
 * @param string $handle Handle.
 * @param string $src    Address.
 * @return string
 */
function rsh_isolate_tag( $tag, $handle, $src ) {
	return rsh_is_landing() && rsh_blocked_src( (string) $src ) ? '' : $tag;
}
add_filter( 'style_loader_tag', 'rsh_isolate_tag', PHP_INT_MAX, 3 );
add_filter( 'script_loader_tag', 'rsh_isolate_tag', PHP_INT_MAX, 3 );
