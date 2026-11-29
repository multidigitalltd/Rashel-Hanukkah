<?php
/**
 * The landing page, section by section, in the order of the design.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

rsh_part( 'sections/opening' );
rsh_part( 'sections/announce' );
rsh_part( 'sections/benefits' );
rsh_ticker( 'left' );
rsh_part( 'sections/courses' );
rsh_part( 'sections/urgency' );
rsh_part( 'sections/gallery' );
rsh_part( 'sections/about' );
rsh_ticker( 'right' );
rsh_part( 'sections/testimonials' );
rsh_part( 'sections/works' );
rsh_part( 'sections/faq' );
rsh_part( 'sections/consult' );
