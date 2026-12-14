<?php
/**
 * Fired during plugin activation.
 *
 * @package CodeCaste\RoleAccessManager
 */

namespace CodeCaste\RoleAccessManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activator class.
 */
class Activator {

	/**
	 * Activate plugin.
	 */
	public static function activate() {
		// Environment version checks.
		if ( version_compare( get_bloginfo( 'version' ), '6.2', '<' ) ) {
			deactivate_plugins( DURMAC_BASENAME );
			wp_die(
				esc_html__( 'CodeCaste Role and Menu Access Control requires WordPress 6.2 or newer.', 'codecaste-role-and-menu-access-control' ),
				esc_html__( 'Plugin Activation Error', 'codecaste-role-and-menu-access-control' ),
				array( 'back_link' => true )
			);
		}

		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			deactivate_plugins( DURMAC_BASENAME );
			wp_die(
				esc_html__( 'CodeCaste Role and Menu Access Control requires PHP 7.4 or newer.', 'codecaste-role-and-menu-access-control' ),
				esc_html__( 'Plugin Activation Error', 'codecaste-role-and-menu-access-control' ),
				array( 'back_link' => true )
			);
		}

		// Initialize default settings without overwriting existing configuration.
		$options = get_option( 'durmac_settings', array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}

		$defaults = array(
			'version'              => DURMAC_VERSION,
			'new_plugin_policy'    => 'restrict', // 'restrict' or 'allow'
			'deny_overrides_allow' => true,
			'delete_data_on_uninstall' => false,
		);

		update_option( 'durmac_settings', array_merge( $defaults, $options ), false );

		// Initialize rules structure if not set.
		if ( false === get_option( 'durmac_rules', false ) ) {
			update_option(
				'durmac_rules',
				array(
					'roles'   => array(),
					'content' => array(),
					'menus'   => array(),
					'plugins' => array(),
				),
				false
			);
		}

		if ( false === get_option( 'durmac_custom_roles', false ) ) {
			update_option( 'durmac_custom_roles', array(), false );
		}

		if ( false === get_option( 'durmac_role_descriptions', false ) ) {
			update_option( 'durmac_role_descriptions', array(), false );
		}

		// Clear transient caches.
		delete_transient( 'durmac_plugins' );
		delete_transient( 'durmac_menus' );
		delete_transient( 'durmac_post_types' );
		delete_transient( 'durmac_taxonomies' );
	}
}
