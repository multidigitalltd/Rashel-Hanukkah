<?php
/**
 * Activation, deactivation and upgrades.
 *
 * Activating the plugin changes nothing a visitor can see: it adds the eleven
 * courses of the design and one draft page that will show the landing page
 * once someone publishes it. Deactivating removes the scheduled jobs and
 * keeps all data.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin activation.
 *
 * @return void
 */
function rsh_activate() {
	rsh_register_course_cpt();
	rsh_register_lead_cpt();
	rsh_leads_grant_caps();
	rsh_install();
	flush_rewrite_rules();
}

/**
 * Plugin deactivation: no scheduled job outlives the plugin.
 *
 * @return void
 */
function rsh_deactivate() {
	foreach ( array( 'rsh_lead_cleanup', 'rsh_lead_notify_retry', 'rsh_lead_webhook' ) as $hook ) {
		wp_unschedule_hook( $hook );
	}

	rsh_flush_courses();
	flush_rewrite_rules();
}

/**
 * Run the installer once.
 *
 * @return void
 */
function rsh_install() {
	if ( ! get_option( 'rsh_installed' ) ) {
		rsh_install_courses();
		update_option( 'rsh_installed', RSH_VERSION, false );
	}

	rsh_install_landing_page();
	rsh_flush_courses();
}

/**
 * Bring an installed site up to this version of the plugin.
 *
 * Version 2.0.0 added a syllabus to every course. A course that was created
 * by the installer (it still points at its bundled photo) and has no syllabus
 * yet receives the one of the design; a syllabus the office wrote is never
 * touched. Runs once per version, on an admin request.
 *
 * @return void
 */
function rsh_upgrade() {
	$installed = (string) get_option( 'rsh_installed' );

	if ( '' === $installed || version_compare( $installed, RSH_VERSION, '>=' ) ) {
		return;
	}

	if ( version_compare( $installed, '2.0.0', '<' ) ) {
		$defaults = array_column( rsh_default_courses(), 'syllabus', 'image' );
		$posts    = get_posts(
			array(
				'post_type'      => 'rsh_course',
				'post_status'    => 'any',
				'posts_per_page' => 60,
				'no_found_rows'  => true,
			)
		);

		foreach ( $posts as $post ) {
			$image = (string) get_post_meta( $post->ID, 'rsh_image', true );

			if ( isset( $defaults[ $image ] ) && '' === (string) get_post_meta( $post->ID, 'rsh_syllabus', true ) ) {
				update_post_meta( $post->ID, 'rsh_syllabus', $defaults[ $image ] );
			}
		}
	}

	if ( version_compare( $installed, '3.1.0', '<' ) ) {
		rsh_upgrade_prices();
	}

	update_option( 'rsh_installed', RSH_VERSION, false );
	rsh_flush_courses();
}
add_action( 'admin_init', 'rsh_upgrade' );

/**
 * Version 3.1.0 corrected the prices: the numbers the installer had stored as
 * sale prices were the list prices, so the sale price is half of each. Only a
 * course the installer created and nobody repriced is touched: it still points
 * at its bundled photo, still holds exactly the old number, and has no list
 * price of its own.
 *
 * @return void
 */
function rsh_upgrade_prices() {
	$defaults = array_column( rsh_default_courses(), 'price', 'image' );
	$posts    = get_posts(
		array(
			'post_type'      => 'rsh_course',
			'post_status'    => 'any',
			'posts_per_page' => 60,
			'no_found_rows'  => true,
		)
	);

	foreach ( $posts as $post ) {
		$image = (string) get_post_meta( $post->ID, 'rsh_image', true );
		$price = (int) get_post_meta( $post->ID, 'rsh_price', true );

		if ( isset( $defaults[ $image ] ) && 2 * $defaults[ $image ] === $price && 0 === (int) get_post_meta( $post->ID, 'rsh_original', true ) ) {
			update_post_meta( $post->ID, 'rsh_price', $defaults[ $image ] );
		}
	}
}

/**
 * Create the page that will show the landing page, as a draft, unless a page
 * is already chosen. A draft keeps activation invisible to visitors: the page
 * goes live when an administrator publishes it.
 *
 * @return void
 */
function rsh_install_landing_page() {
	$settings = get_option( 'rsh_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	$current  = (int) ( $settings['landing_page'] ?? 0 );

	if ( $current && 'page' === get_post_type( $current ) && 'trash' !== get_post_status( $current ) ) {
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'draft',
			'post_title'     => __( 'קורסים דיגיטליים במחיר של דמי חנוכה', 'rashel-hanukkah' ),
			'post_name'      => 'hanukkah',
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		)
	);

	if ( $page_id ) {
		$settings['landing_page'] = (int) $page_id;
		update_option( 'rsh_settings', $settings );
	}
}

/**
 * Create the courses of the design, in order.
 *
 * @return void
 */
function rsh_install_courses() {
	$existing = get_posts(
		array(
			'post_type'      => 'rsh_course',
			'post_status'    => 'any',
			'fields'         => 'ids',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
		)
	);

	if ( $existing ) {
		return;
	}

	foreach ( rsh_default_courses() as $order => $course ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'rsh_course',
				'post_status' => 'publish',
				'post_title'  => $course['name'],
				'menu_order'  => ( $order + 1 ) * 10,
			)
		);

		if ( ! $post_id ) {
			continue;
		}

		update_post_meta( $post_id, 'rsh_cat', $course['cat'] );
		update_post_meta( $post_id, 'rsh_tag', $course['tag'] );
		update_post_meta( $post_id, 'rsh_hook', $course['hook'] );
		update_post_meta( $post_id, 'rsh_syllabus', $course['syllabus'] );
		update_post_meta( $post_id, 'rsh_price', $course['price'] );
		update_post_meta( $post_id, 'rsh_original', 0 );
		update_post_meta( $post_id, 'rsh_pay', rsh_clean_pay_url( $course['pay'] ) );
		update_post_meta( $post_id, 'rsh_image', $course['image'] );
	}
}
