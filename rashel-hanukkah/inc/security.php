<?php
/**
 * Security headers for the landing page.
 *
 * The plugin is a guest on someone else's site, so it hardens only what it
 * serves itself. Site-wide measures of the standard (XML-RPC, the users
 * endpoint, author archives, section 16.8) belong to the host site and are
 * left as the site has them.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Send the security headers with the landing page.
 *
 * @return void
 */
function rsh_security_headers() {
	if ( ! rsh_is_landing() || headers_sent() ) {
		return;
	}

	/**
	 * Filters the security headers sent with the landing page. Return an
	 * empty array when the server or Cloudflare already sends them.
	 *
	 * @param array<string, string> $headers Header name => value.
	 */
	$headers = (array) apply_filters(
		'rsh_security_headers',
		array(
			'X-Content-Type-Options' => 'nosniff',
			'X-Frame-Options'        => 'SAMEORIGIN',
			'Referrer-Policy'        => 'strict-origin-when-cross-origin',
			'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), payment=()',
		)
	);

	foreach ( $headers as $name => $value ) {
		header( $name . ': ' . $value );
	}
}
add_action( 'template_redirect', 'rsh_security_headers', 1 );
