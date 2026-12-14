<?php
/**
 * Regression test for matching plugin editor paths to installed plugin files.
 *
 * Run with: php tests/test-plugin-path-matching.php
 *
 * @package CodeCaste\RoleAccessManager
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Standalone CLI test harness; stubs WP functions and writes to STDERR.

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/' );
}

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}

$GLOBALS['durmac_test_plugins'] = array(
	'codecaste-support-ticket/codecaste-support-ticket.php' => array(
		'Name'        => 'CodeCaste Support Ticket',
		'Version'     => '1.0.0',
		'Author'      => 'CodeCaste',
		'Description' => 'Support ticket test plugin.',
		'TextDomain'  => 'codecaste-support-ticket',
	),
	'single-file-plugin.php' => array(
		'Name'        => 'Single File Plugin',
		'Version'     => '1.0.0',
		'Author'      => 'Test',
		'Description' => 'Single file test plugin.',
		'TextDomain'  => 'single-file-plugin',
	),
);

function get_transient( $key ) {
	return false;
}

function get_plugins() {
	return $GLOBALS['durmac_test_plugins'];
}

function is_plugin_active( $plugin_file ) {
	return false;
}

function wp_strip_all_tags( $text ) {
	return strip_tags( $text );
}

function set_transient( $key, $value, $expiration ) {
	return true;
}

require_once dirname( __DIR__ ) . '/includes/Plugins/class-plugin-discovery.php';
require_once dirname( __DIR__ ) . '/includes/Plugins/class-plugin-management.php';

$management_class = new ReflectionClass( 'CodeCaste\\RoleAccessManager\\Plugins\\PluginManagement' );
$management       = $management_class->newInstanceWithoutConstructor();
$matcher           = $management_class->getMethod( 'match_plugin_for_path' );
$matcher->setAccessible( true );

$test_cases = array(
	array(
		'target'   => 'codecaste-support-ticket/codecaste-support-ticket.php',
		'expected' => 'codecaste-support-ticket/codecaste-support-ticket.php',
	),
	array(
		'target'   => 'codecaste-support-ticket/admin/class-admin.php',
		'expected' => 'codecaste-support-ticket/codecaste-support-ticket.php',
	),
	array(
		'target'   => 'single-file-plugin.php',
		'expected' => 'single-file-plugin.php',
	),
	array(
		'target'   => 'not-installed/plugin.php',
		'expected' => '',
	),
);

foreach ( $test_cases as $test_case ) {
	$actual = $matcher->invoke( $management, $test_case['target'] );
	if ( $test_case['expected'] !== $actual ) {
		fwrite( STDERR, sprintf( "Path match failed for '%s': expected '%s', got '%s'.\n", $test_case['target'], $test_case['expected'], $actual ) );
		exit( 1 );
	}
}

echo "OK: Plugin editor paths match installed plugin main files.\n";
