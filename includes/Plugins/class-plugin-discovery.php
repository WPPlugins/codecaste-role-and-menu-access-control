<?php
/**
 * Plugin Discovery
 *
 * @package CodeCaste\RoleAccessManager\Plugins
 */

namespace CodeCaste\RoleAccessManager\Plugins;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PluginDiscovery class.
 */
class PluginDiscovery {

	/**
	 * Cache key.
	 */
	const TRANSIENT_KEY = 'durmac_plugins';

	/**
	 * Discover all installed WordPress plugins.
	 *
	 * @param bool $force_refresh
	 * @return array Array of plugin information keyed by plugin file.
	 */
	public function get( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) && ! empty( $cached ) ) {
				return $cached;
			}
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$installed = get_plugins();
		$discovered = array();

		foreach ( $installed as $plugin_file => $data ) {
			$is_active = is_plugin_active( $plugin_file );

			$discovered[ $plugin_file ] = array(
				'file'        => $plugin_file,
				'name'        => isset( $data['Name'] ) ? $data['Name'] : $plugin_file,
				'version'     => isset( $data['Version'] ) ? $data['Version'] : '',
				'author'      => isset( $data['Author'] ) ? wp_strip_all_tags( $data['Author'] ) : '',
				'description' => isset( $data['Description'] ) ? wp_strip_all_tags( $data['Description'] ) : '',
				'text_domain' => isset( $data['TextDomain'] ) ? $data['TextDomain'] : '',
				'active'      => $is_active,
			);
		}

		if ( ! empty( $discovered ) ) {
			set_transient( self::TRANSIENT_KEY, $discovered, 15 * MINUTE_IN_SECONDS );
		}

		return $discovered;
	}

	/**
	 * Force-refresh discovery.
	 *
	 * @return array
	 */
	public function refresh() {
		delete_transient( self::TRANSIENT_KEY );
		return $this->get( true );
	}
}
