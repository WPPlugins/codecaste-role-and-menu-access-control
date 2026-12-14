<?php
/**
 * Helper Functions
 *
 * @package CodeCaste\RoleAccessManager\Helpers
 */

namespace CodeCaste\RoleAccessManager\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get stored rule value for a role and action.
 *
 * @param string $domain     'content', 'menu', or 'plugin'
 * @param string $role       Role slug
 * @param string $identifier Post type, taxonomy, menu slug, or plugin file
 * @param string $action     Action name
 * @return string 'allow', 'deny', or ''
 */
function durmac_rule_value( $domain, $role, $identifier, $action ) {
	$rules = get_option( 'durmac_rules', array() );
	$key = 'content' === $domain ? 'content' : ( 'menu' === $domain ? 'menus' : 'plugins' );
	return isset( $rules[ $key ][ $role ][ $identifier ][ $action ] ) ? $rules[ $key ][ $role ][ $identifier ][ $action ] : '';
}

/**
 * Get admin URL for a CodeCaste Access subpage.
 *
 * @param string $page
 * @param array  $args
 * @return string
 */
function durmac_admin_url( $page, array $args = array() ) {
	$params = array_merge( array( 'page' => $page ), $args );
	return add_query_arg( $params, admin_url( 'admin.php' ) );
}
