<?php
/**
 * Plugin Name: One Click Accessibility (fixture)
 * Description: Fixture for the end-to-end tests.
 * Version: 1.0.0
 *
 * @package Rashel_Hanukkah
 */

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'pojo-accessibility', plugins_url( 'style.css', __FILE__ ), array(), '1.0.0' );
		wp_enqueue_script( 'pojo-accessibility', plugins_url( 'script.js', __FILE__ ), array(), '1.0.0', true );
	}
);

add_action(
	'wp_footer',
	static function () {
		echo '<div id="fake-a11y-widget">One Click Accessibility (fixture) widget</div>';
	}
);
