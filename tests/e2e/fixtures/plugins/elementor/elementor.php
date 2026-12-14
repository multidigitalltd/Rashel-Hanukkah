<?php
/**
 * Plugin Name: Elementor (fixture)
 * Description: Fixture for the end-to-end tests.
 * Version: 1.0.0
 *
 * @package Rashel_Hanukkah
 */

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'elementor', plugins_url( 'style.css', __FILE__ ), array(), '1.0.0' );
		wp_enqueue_script( 'elementor', plugins_url( 'script.js', __FILE__ ), array(), '1.0.0', true );
	}
);

add_action(
	'wp_footer',
	static function () {
		echo '<div id="fake-elementor-widget">Elementor (fixture) widget</div>';
	}
);
