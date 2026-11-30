<?php
/**
 * Fixture: the host site's theme. Prints through every channel a real theme
 * uses, so the tests can tell whether any of it reaches the landing page.
 *
 * @package Rashel_Hanukkah
 */

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'host-theme', get_stylesheet_uri(), array(), '1.0.0' );
		wp_enqueue_script( 'host-theme', get_template_directory_uri() . '/host.js', array( 'jquery' ), '1.0.0', true );
	}
);

add_action(
	'wp_head',
	static function () {
		echo '<style id="host-theme-inline">a { color: #ff00ff !important; }</style>';
	}
);

add_action(
	'wp_footer',
	static function () {
		echo '<div id="host-theme-footer-widget">host theme footer widget</div>';
	}
);

add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'host-theme-body';

		return $classes;
	}
);
