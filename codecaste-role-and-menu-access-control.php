<?php
/**
 * Plugin Name: CodeCaste Role and Menu Access Control
 * Description: Create custom user roles and control content, dashboard menu and installed plugin access per role, with per-user restrictions.
 * Version: 1.0.0
 * Author: CodeCaste
 * Author URI: https://codecaste.com/
 * Text Domain: codecaste-role-and-menu-access-control
 * Domain Path: /languages
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package CodeCaste\RoleAccessManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Another copy of this plugin (for example an old folder name) is already running: stop instead of causing a fatal error.
if ( defined( 'DURMAC_VERSION' ) || defined( 'CCRAM_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Another copy of CodeCaste Role and Menu Access Control is already active. Deactivate it before using this one.', 'codecaste-role-and-menu-access-control' ) . '</p></div>';
		}
	);
	return;
}

// Plugin constants.
define( 'DURMAC_VERSION', '1.0.0' );
define( 'DURMAC_FILE', __FILE__ );
define( 'DURMAC_PATH', plugin_dir_path( __FILE__ ) );
define( 'DURMAC_URL', plugin_dir_url( __FILE__ ) );
define( 'DURMAC_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader.
require_once DURMAC_PATH . 'includes/class-autoloader.php';
\CodeCaste\RoleAccessManager\Autoloader::register();

// Load helper functions.
require_once DURMAC_PATH . 'includes/Helpers/functions.php';

// Activation and Deactivation hooks.
register_activation_hook( __FILE__, array( '\\CodeCaste\\RoleAccessManager\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\\CodeCaste\\RoleAccessManager\\Deactivator', 'deactivate' ) );

// Bootstrap the plugin.
add_action( 'plugins_loaded', function () {
	$plugin = new \CodeCaste\RoleAccessManager\Plugin();
	$plugin->run();
} );
