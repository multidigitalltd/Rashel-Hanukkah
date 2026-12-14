<?php
/**
 * The landing page as a whole document: its own head, header, footer,
 * privacy notice and accessibility toolbar. The site's theme and page builder
 * take no part in it (see inc/isolation.php).
 *
 * @package Rashel_Hanukkah
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="rsh-skip" href="#rsh-main"><?php esc_html_e( 'דלג לתוכן הראשי', 'rashel-hanukkah' ); ?></a>
<main id="rsh-main" tabindex="-1">
<?php rsh_part( 'landing' ); ?>
</main>
<?php
rsh_part( 'site-footer' );

if ( rsh_setting( 'sticky_bar' ) ) {
	rsh_part( 'sections/sticky-bar' );
}

rsh_part( 'privacy-notice' );
rsh_a11y_toolbar();
wp_footer();
?>
</body>
</html>
