<?php
/**
 * Regression tests for management hierarchy.
 *
 * Run with: php tests/test-access-security-regressions.php
 *
 * @package CodeCaste\RoleAccessManager
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Standalone CLI test harness; stubs WP functions and writes to STDERR.

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

class WP_User {
	public $ID;
	public $roles;
	public $capabilities;
	public $display_name;

	public function __construct( $id, array $roles, array $capabilities = array() ) {
		$this->ID           = $id;
		$this->roles        = $roles;
		$this->capabilities = $capabilities;
		$this->display_name = 'User ' . $id;
	}

	public function exists() {
		return $this->ID > 0;
	}

	public function add_role( $role ) {
		if ( ! in_array( $role, $this->roles, true ) ) {
			$this->roles[] = $role;
		}
	}

	public function remove_role( $role ) {
		$this->roles = array_values( array_diff( $this->roles, array( $role ) ) );
	}
}

class WP_Error {
	private $code;

	public function __construct( $code ) {
		$this->code = $code;
	}

	public function get_error_code() {
		return $this->code;
	}
}

class Durmac_Test_Role {
	public $capabilities;

	public function __construct( array $capabilities ) {
		$this->capabilities = $capabilities;
	}
}

class Durmac_Test_Roles {
	public function get_names() {
		return array();
	}
}

$GLOBALS['durmac_test_multisite'] = false;
$GLOBALS['durmac_test_superadmins'] = array();
$GLOBALS['durmac_test_current_user'] = null;
$GLOBALS['durmac_test_users'] = array();
$GLOBALS['durmac_test_roles'] = array(
	'subscriber' => new Durmac_Test_Role( array( 'read' => true ) ),
	'editor'     => new Durmac_Test_Role( array( 'read' => true ) ),
	'administrator' => new Durmac_Test_Role( array( 'read' => true, 'manage_options' => true ) ),
);
$GLOBALS['durmac_test_options'] = array();

function wp_get_current_user() {
	return $GLOBALS['durmac_test_current_user'];
}

function user_can( $user, $capability ) {
	return ! empty( $user->capabilities[ $capability ] );
}

function is_multisite() {
	return $GLOBALS['durmac_test_multisite'];
}

function is_super_admin( $user_id ) {
	return in_array( $user_id, $GLOBALS['durmac_test_superadmins'], true );
}

function apply_filters( $hook, $value ) {
	return $value;
}

function get_role( $role ) {
	return isset( $GLOBALS['durmac_test_roles'][ $role ] ) ? $GLOBALS['durmac_test_roles'][ $role ] : null;
}

function sanitize_key( $value ) {
	return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $value ) );
}

function absint( $value ) {
	return abs( (int) $value );
}

function get_userdata( $user_id ) {
	return isset( $GLOBALS['durmac_test_users'][ $user_id ] ) ? $GLOBALS['durmac_test_users'][ $user_id ] : false;
}

function get_option( $key, $default = false ) {
	return isset( $GLOBALS['durmac_test_options'][ $key ] ) ? $GLOBALS['durmac_test_options'][ $key ] : $default;
}

function update_option( $key, $value ) {
	$GLOBALS['durmac_test_options'][ $key ] = $value;
	return true;
}

function add_option( $key, $value ) {
	if ( isset( $GLOBALS['durmac_test_options'][ $key ] ) ) {
		return false;
	}
	$GLOBALS['durmac_test_options'][ $key ] = $value;
	return true;
}

function delete_option( $key ) {
	unset( $GLOBALS['durmac_test_options'][ $key ] );
	return true;
}

function delete_transient( $key ) {
	return true;
}

function wp_roles() {
	return new Durmac_Test_Roles();
}

function translate_user_role( $role ) {
	return $role;
}

function do_action() {
}

function __( $text ) {
	return $text;
}

require_once dirname( __DIR__ ) . '/includes/Security/class-access-validator.php';

$editor = new WP_User( 1, array( 'editor' ), array( 'read' => true, 'manage_options' => true ) );
$target = new WP_User( 2, array( 'subscriber' ), array( 'read' => true ) );
$admin  = new WP_User( 3, array( 'administrator' ), array( 'read' => true, 'manage_options' => true ) );
$GLOBALS['durmac_test_current_user'] = $editor;
$GLOBALS['durmac_test_users'] = array( 2 => $target, 3 => $admin );

if ( \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage( $editor ) ) {
	fwrite( STDERR, "A non-Administrator with manage_options was incorrectly allowed to manage the plugin.\n" );
	exit( 1 );
}
if ( ! \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage( $admin ) ) {
	fwrite( STDERR, "An Administrator was incorrectly denied plugin management.\n" );
	exit( 1 );
}
$superadmin = new WP_User( 5, array(), array( 'manage_options' => true ) );
$GLOBALS['durmac_test_multisite'] = true;
$GLOBALS['durmac_test_superadmins'] = array( 5 );
if ( ! \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage( $superadmin ) ) {
	fwrite( STDERR, "A multisite super admin was incorrectly denied plugin management.\n" );
	exit( 1 );
}
$GLOBALS['durmac_test_multisite'] = false;
$GLOBALS['durmac_test_superadmins'] = array();
if ( ! \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage_user( $target, $editor ) ) {
	fwrite( STDERR, "A manageable non-Administrator target was incorrectly rejected.\n" );
	exit( 1 );
}
if ( \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage_user( $admin, $editor ) ) {
	fwrite( STDERR, "A non-Administrator was incorrectly allowed to manage an Administrator target.\n" );
	exit( 1 );
}

echo "OK: Management hierarchy protections work.\n";
