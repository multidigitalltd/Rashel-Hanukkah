<?php
/**
 * Bootstrap for the unit tests: the plugin's pure logic, with no WordPress.
 *
 * @package Rashel_Hanukkah
 */

declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ );

require dirname( __DIR__, 2 ) . '/rashel-hanukkah/inc/logic.php';
