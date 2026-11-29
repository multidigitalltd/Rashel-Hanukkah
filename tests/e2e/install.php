<?php
/**
 * Install the throwaway WordPress used by the end-to-end scripts.
 *
 * Two stages, each in its own process, because WordPress loads the active
 * plugins at boot: "core" installs WordPress as the client's site (the host
 * theme, the fixture plugins, the site's own policy pages), "plugin" then
 * boots with the plugin loaded, runs its activation and publishes the landing
 * page.
 *
 * Usage: php tests/e2e/install.php <wordpress-dir> core|plugin
 *
 * @package Rashel_Hanukkah
 */

declare( strict_types = 1 );

$rsh_wp = rtrim( (string) ( $argv[1] ?? '' ), '/' );

if ( '' === $rsh_wp || ! is_file( $rsh_wp . '/wp-load.php' ) ) {
	fwrite( STDERR, "usage: php install.php <wordpress-dir> core|plugin\n" );
	exit( 1 );
}

$rsh_stage = (string) ( $argv[2] ?? 'core' );

$_SERVER['HTTP_HOST']       = '127.0.0.1:8089';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';

if ( 'core' === $rsh_stage ) {
	define( 'WP_INSTALLING', true );

	require $rsh_wp . '/wp-load.php';
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	wp_install( 'RASHEL Digital School', 'e2e-admin', 'admin@example.test', true, '', 'e2e-admin-password' );

	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' );
	update_option( 'timezone_string', 'Asia/Jerusalem' );
	switch_theme( 'host-theme' );
	update_option(
		'active_plugins',
		array(
			'elementor/elementor.php',
			'pojo-accessibility/pojo-accessibility.php',
			'rashel-hanukkah/rashel-hanukkah.php',
			'site-analytics/site-analytics.php',
		)
	);

	// The site's own pages, as a client's site has them before the plugin arrives.
	// WordPress ships a draft privacy page; this site has a published one.
	$rsh_draft = get_page_by_path( 'privacy-policy' );

	if ( $rsh_draft instanceof WP_Post ) {
		wp_delete_post( $rsh_draft->ID, true );
	}

	foreach ( array(
		'about'          => 'About the school',
		'privacy-policy' => 'מדיניות פרטיות',
		'terms'          => 'תנאי שימוש',
		'accessibility'  => 'הצהרת נגישות',
	) as $rsh_slug => $rsh_title ) {
		$rsh_page = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $rsh_slug,
				'post_title'   => $rsh_title,
				'post_content' => '<p>Host site page: ' . $rsh_slug . '</p>',
			)
		);

		if ( 'privacy-policy' === $rsh_slug ) {
			update_option( 'wp_page_for_privacy_policy', $rsh_page );
		}
	}

	wp_update_custom_css_post( 'body { outline: 9px solid #ff0000; }' );

	wp_insert_user(
		array(
			'user_login' => 'e2e-editor',
			'user_pass'  => 'e2e-editor-password',
			'user_email' => 'editor@example.test',
			'role'       => 'editor',
		)
	);

	echo "core installed\n";
	exit( 0 );
}

require $rsh_wp . '/wp-load.php';

// Activation from the command line: the hook does not fire on its own.
rsh_activate();

$rsh_settings               = (array) get_option( 'rsh_settings', array() );
$rsh_settings['terms_page'] = (int) get_page_by_path( 'terms' )->ID;
$rsh_settings['a11y_page']  = (int) get_page_by_path( 'accessibility' )->ID;
update_option( 'rsh_settings', $rsh_settings );

$rsh_landing = rsh_landing_page_id();
printf( "plugin activated: version %s, %d courses, landing page %d (%s)\n", RSH_VERSION, count( rsh_courses() ), $rsh_landing, (string) get_post_status( $rsh_landing ) );

wp_publish_post( $rsh_landing );
flush_rewrite_rules();

printf( "landing page published at %s\n", (string) get_permalink( $rsh_landing ) );
