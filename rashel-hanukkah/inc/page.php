<?php
/**
 * The landing page inside the host site: which page it is, and the template
 * that renders it.
 *
 * The page is an ordinary WordPress page chosen in the dashboard (one is
 * created as a draft on activation). Its content is not used: the plugin
 * renders the whole document itself.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ID of the page that shows the landing page, or 0 when none is set.
 *
 * @return int
 */
function rsh_landing_page_id() {
	$page_id = (int) rsh_setting( 'landing_page' );

	return $page_id && 'page' === get_post_type( $page_id ) ? $page_id : 0;
}

/**
 * Is the current request the landing page?
 *
 * @return bool
 */
function rsh_is_landing() {
	$page_id = rsh_landing_page_id();

	return $page_id && is_page( $page_id );
}

/**
 * Address of the landing page: its permalink when published, otherwise empty.
 *
 * @return string
 */
function rsh_landing_url() {
	$page_id = rsh_landing_page_id();

	return $page_id && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
}

/**
 * Include one of the plugin's template parts.
 *
 * @param string               $name Path under template-parts, without ".php".
 * @param array<string, mixed> $args Values for the part, read there as $args.
 * @return void
 */
function rsh_part( $name, array $args = array() ) {
	$file = RSH_DIR . '/template-parts/' . $name . '.php';

	if ( 1 === preg_match( '#^[a-z0-9/-]+$#', $name ) && is_readable( $file ) ) {
		load_template( $file, false, $args );
	}
}

/**
 * Render the landing page with the plugin's own document instead of the
 * theme's page template. Late, so a page builder's template choice does not
 * win.
 *
 * @param string $template Template chosen by WordPress.
 * @return string
 */
function rsh_landing_template( $template ) {
	return rsh_is_landing() ? RSH_DIR . '/templates/landing-document.php' : $template;
}
add_filter( 'template_include', 'rsh_landing_template', 9999 );

/**
 * The landing page's own body class, for page-scoped rules.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function rsh_body_class( $classes ) {
	if ( rsh_is_landing() ) {
		$classes[] = 'rsh-landing';
	}

	return $classes;
}
add_filter( 'body_class', 'rsh_body_class', 9999 );

/**
 * Mark the landing page in the list of pages, so nobody edits it expecting
 * its content to appear.
 *
 * @param string[] $states Post states.
 * @param WP_Post  $post   Post.
 * @return string[]
 */
function rsh_landing_page_state( $states, $post ) {
	if ( rsh_landing_page_id() === $post->ID ) {
		$states['rsh_landing'] = __( 'דף הנחיתה של חנוכה', 'rashel-hanukkah' );
	}

	return $states;
}
add_filter( 'display_post_states', 'rsh_landing_page_state', 10, 2 );
