<?php
/**
 * Plugin Name:       JT Header/Footer
 * Description:       Lightweight header & footer templates built with Elementor, display conditions per page/post, and 1-click starter templates pulling all styling and logo from Elementor's Standard Kit & site settings.
 * Version:           2.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Jacob Tobies
 * Author URI:        https://jacobtobies.de
 * License:           GPL-2.0-or-later
 * Elementor tested up to: 4.4.1
 * Text Domain:       jt-header-footer
 */

defined( 'ABSPATH' ) || exit;

// Coexistence guard: if JT Suite (AIO) already loaded JT Header/Footer, exit silently.
if ( defined( 'JTHF_VERSION' ) ) {
	return;
}

// The legacy "Lightweight Elementor Header Footer" plugin uses the same function names: never run both at once.
if ( function_exists( 'ehf_render_template' ) ) {
	add_action( 'admin_notices', static function (): void {
		echo '<div class="notice notice-error"><p><strong>JT Header/Footer</strong> ist inaktiv, solange „Lightweight Elementor Header Footer“ aktiviert ist. Bitte das alte Plugin deaktivieren – die Templates bleiben erhalten.</p></div>';
	} );
	return;
}

define( 'JTHF_VERSION', '2.1.0' );
define( 'JTHF_FILE', __FILE__ );
define( 'JTHF_DIR', plugin_dir_path( __FILE__ ) );
define( 'JTHF_URL', plugin_dir_url( __FILE__ ) );

if ( is_admin() ) {
	require_once JTHF_DIR . 'includes/jt-menu-order.php';
}

require_once JTHF_DIR . 'includes/core.php';
require_once JTHF_DIR . 'includes/starter-templates.php';
