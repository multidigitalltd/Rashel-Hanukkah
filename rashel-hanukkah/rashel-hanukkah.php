<?php
/**
 * Plugin Name:       Rashel Hanukkah Landing Page
 * Plugin URI:        https://m-d.co.il
 * Description:       דף הנחיתה של קמפיין חנוכה של RASHEL Digital School כעמוד אחד בתוך אתר קיים: העמוד, לוח בקרה לניהול התוכן והתמונות, קורסים ולידים. העמוד מוצג בעיצוב שלו, בלי התבנית ובלי בונה העמודים של האתר.
 * Version:           3.4.0
 * Requires at least: 6.8
 * Requires PHP:      8.2
 * Author:            Multi Digital
 * Author URI:        https://m-d.co.il
 * License:           Proprietary
 * Text Domain:       rashel-hanukkah
 *
 * Loads the plugin's modules. Every module under /inc has a single
 * responsibility; nothing here does work of its own.
 *
 * The plugin adds one page to the site and leaves the rest of it alone: its
 * styles, scripts, headers and markup are printed on the landing page only.
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RSH_VERSION', '3.4.0' );
define( 'RSH_FILE', __FILE__ );
define( 'RSH_DIR', __DIR__ );
define( 'RSH_URI', untrailingslashit( plugins_url( '', __FILE__ ) ) );

require_once RSH_DIR . '/inc/logic.php';
require_once RSH_DIR . '/inc/content.php';
require_once RSH_DIR . '/inc/settings.php';
require_once RSH_DIR . '/inc/audit.php';
require_once RSH_DIR . '/inc/courses.php';
require_once RSH_DIR . '/inc/template-tags.php';
require_once RSH_DIR . '/inc/media.php';
require_once RSH_DIR . '/inc/faq.php';
require_once RSH_DIR . '/inc/page.php';
require_once RSH_DIR . '/inc/isolation.php';
require_once RSH_DIR . '/inc/assets.php';
require_once RSH_DIR . '/inc/security.php';
require_once RSH_DIR . '/inc/accessibility.php';
require_once RSH_DIR . '/inc/seo.php';
require_once RSH_DIR . '/inc/privacy.php';
require_once RSH_DIR . '/inc/leads.php';
require_once RSH_DIR . '/inc/leads-crm.php';
require_once RSH_DIR . '/inc/install.php';

if ( is_admin() ) {
	// The dashboard is an admin-only screen; never parsed on a front-end request.
	require_once RSH_DIR . '/inc/dashboard.php';
	require_once RSH_DIR . '/inc/dashboard-media.php';
	require_once RSH_DIR . '/inc/dashboard-faq.php';
}

register_activation_hook( RSH_FILE, 'rsh_activate' );
register_deactivation_hook( RSH_FILE, 'rsh_deactivate' );
