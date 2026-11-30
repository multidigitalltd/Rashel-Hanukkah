<?php
/**
 * Footer duties: the first-visit privacy notice, the mandatory legal links
 * and the Multi Digital credit (Multi Digital standard 15.4 to 15.6).
 *
 * The notice is the same static HTML for every visitor, hidden until the
 * script decides to show it, so it is safe under a full-page cache and causes
 * no layout shift (fixed position, shown after load).
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Version of the privacy policy: the policy page's last change.
 *
 * A new version shows the notice again to everyone (standard 15.5.2).
 *
 * @return string
 */
function rsh_privacy_version() {
	$page = rsh_privacy_page_id() ? get_post( rsh_privacy_page_id() ) : null;

	return $page instanceof WP_Post ? (string) mysql2date( 'Y-m-d-His', $page->post_modified_gmt, false ) : '1';
}

/**
 * The site's privacy policy page: the one chosen in the dashboard, otherwise
 * the one WordPress knows ("Settings > Privacy"). 0 when neither is published.
 *
 * @return int
 */
function rsh_privacy_page_id() {
	foreach ( array( (int) rsh_setting( 'privacy_page' ), (int) get_option( 'wp_page_for_privacy_policy' ) ) as $page_id ) {
		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return $page_id;
		}
	}

	return 0;
}

/**
 * Address of the privacy policy, or an empty string.
 *
 * @return string
 */
function rsh_privacy_url() {
	$page_id = rsh_privacy_page_id();

	return $page_id ? (string) get_permalink( $page_id ) : '';
}

/**
 * Footer legal links: privacy policy, terms of use, accessibility statement
 * (standard 15.6.1). Each links to the page of the host site chosen in the
 * dashboard.
 *
 * @return array<int, array{url:string, label:string}>
 */
function rsh_legal_links() {
	$links = array();

	foreach (
		array(
			array( rsh_privacy_url(), __( 'מדיניות פרטיות', 'rashel-hanukkah' ) ),
			array( rsh_page_url( 'terms_page' ), __( 'תנאי שימוש', 'rashel-hanukkah' ) ),
			array( rsh_a11y_url(), __( 'הצהרת נגישות', 'rashel-hanukkah' ) ),
		) as $link
	) {
		if ( '' !== $link[0] ) {
			$links[] = array(
				'url'   => $link[0],
				'label' => $link[1],
			);
		}
	}

	return $links;
}

/**
 * Show the Multi Digital credit? On by default; an administrator can turn it
 * off only where agreed with the client (standard 15.4.3).
 *
 * @return bool
 */
function rsh_show_credit() {
	return (bool) rsh_setting( 'credit' );
}
