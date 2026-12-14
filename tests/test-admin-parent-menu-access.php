<?php
/**
 * Regression test for access checks on direct child-menu URLs.
 *
 * Run with: php tests/test-admin-parent-menu-access.php
 *
 * @package CodeCaste\RoleAccessManager
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Standalone CLI test harness; stubs WP functions and writes to STDERR.

namespace CodeCaste\RoleAccessManager\Core {
	class PermissionEngine {
		public function resolve( $domain, $identifier, $action, $native_allowed = null, $user = null ) {
			return ! ( 'menu' === $domain && 'users.php' === $identifier && 'access' === $action );
		}
	}
}

namespace CodeCaste\RoleAccessManager\Security {
	class AccessValidator {
		public static function is_administrator( $user = null ) {
			return false;
		}
		public static function can_manage( $user = null, $capability = '' ) {
			return false;
		}
	}
}

namespace {
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', '/' );
	}

	class WP_User {
		public function exists() {
			return true;
		}
	}

	class Durmac_Access_Denied extends \RuntimeException {
	}

	$GLOBALS['durmac_test_menus'] = array(
		'users.php' => array(
			'title'    => 'Users',
			'slug'     => 'users.php',
			'children' => array(
				'user-new.php' => array( 'slug' => 'user-new.php' ),
				'profile.php'  => array( 'slug' => 'profile.php' ),
			),
		),
		'tools.php' => array(
			'title'    => 'Tools',
			'slug'     => 'tools.php',
			'children' => array(
				'import.php' => array( 'slug' => 'import.php' ),
			),
		),
	);

	function get_transient( $key ) {
		return 'durmac_menus' === $key ? $GLOBALS['durmac_test_menus'] : false;
	}

	function wp_doing_ajax() {
		return false;
	}

	function is_admin() {
		return true;
	}

	function wp_get_current_user() {
		return new WP_User();
	}

	function sanitize_text_field( $value ) {
		return $value;
	}

	function wp_unslash( $value ) {
		return $value;
	}

	function sanitize_key( $value ) {
		return $value;
	}

	function wp_strip_all_tags( $string ) {
		return strip_tags( $string );
	}

	function post_type_exists( $post_type ) {
		return false;
	}

	function taxonomy_exists( $taxonomy ) {
		return false;
	}

	function esc_html__( $text, $domain = null ) {
		return $text;
	}

	function wp_die( $message, $title = '', $args = array() ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test stub: $message goes into an exception, not output.
		throw new Durmac_Access_Denied( $message );
	}

	require_once dirname( __DIR__ ) . '/includes/Admin/class-menu-discovery.php';
	require_once dirname( __DIR__ ) . '/includes/Admin/class-admin-access.php';

	$access = new \CodeCaste\RoleAccessManager\Admin\AdminAccess( new \CodeCaste\RoleAccessManager\Core\PermissionEngine() );
	$GLOBALS['pagenow'] = 'user-new.php';
	$denied = false;
	try {
		$access->enforce_screen_access();
	} catch ( Durmac_Access_Denied $error ) {
		$denied = true;
	}
	if ( ! $denied ) {
		fwrite( STDERR, "A child screen remained reachable after its parent access was denied.\n" );
		exit( 1 );
	}

	$GLOBALS['pagenow'] = 'tools.php';
	try {
		$access->enforce_screen_access();
	} catch ( Durmac_Access_Denied $error ) {
		fwrite( STDERR, "Denying the Users parent incorrectly blocked an unrelated section.\n" );
		exit( 1 );
	}

	// Cold transient: MenuPermissions snapshots the menu on admin_menu before
	// removing denied parents; AdminAccess must still see that hierarchy even
	// though $menu/$submenu are filtered by the time admin_init runs.
	$reset_cache = function () {
		$prop = new ReflectionProperty( 'CodeCaste\RoleAccessManager\Admin\MenuDiscovery', 'request_cache' );
		$prop->setAccessible( true );
		$prop->setValue( null, null );
	};
	$reset_cache();

	$GLOBALS['durmac_test_menus'] = false; // transient empty/cold
	$GLOBALS['menu']              = array(
		5 => array( 'Users', 'manage_options', 'users.php' ),
	);
	$GLOBALS['submenu']           = array(
		'users.php' => array(
			0 => array( 'Add New', 'create_users', 'user-new.php' ),
		),
	);

	// Simulate MenuPermissions::filter_admin_menus() calling get( true ) before filtering.
	( new \CodeCaste\RoleAccessManager\Admin\MenuDiscovery() )->get( true );

	// Simulate the denied parent having been removed from the menu globals.
	unset( $GLOBALS['menu'][5], $GLOBALS['submenu']['users.php'] );

	$GLOBALS['pagenow'] = 'user-new.php';
	$denied            = false;
	try {
		$access->enforce_screen_access();
	} catch ( Durmac_Access_Denied $error ) {
		$denied = true;
	}
	if ( ! $denied ) {
		fwrite( STDERR, "A child screen remained reachable with a cold menu cache after its parent was filtered out.\n" );
		exit( 1 );
	}

	echo "OK: Parent access denies child URLs without affecting unrelated sections.\n";
}
