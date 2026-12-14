<?php
/**
 * Global Plugin Settings Manager
 *
 * @package CodeCaste\RoleAccessManager\Core
 */

namespace CodeCaste\RoleAccessManager\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings class.
 */
class Settings {

	/**
	 * Settings option key.
	 */
	const OPTION_KEY = 'durmac_settings';

	/**
	 * Per-request cache shared by all instances (settings are read on every
	 * resolve() and user_has_cap call).
	 *
	 * @var array|null
	 */
	private static $all_cache = null;

	/**
	 * Drop the per-request settings cache (hook callback).
	 */
	public static function flush_cache() {
		self::$all_cache = null;
	}

	/**
	 * Register hooks so direct option writes (WP-CLI, imports, other plugins)
	 * also invalidate the per-request cache. Checked via has_action() so the
	 * hooks are (re)registered whenever they are missing.
	 */
	private static function ensure_hooks() {
		if ( ! has_action( 'update_option_' . self::OPTION_KEY, array( __CLASS__, 'flush_cache' ) ) ) {
			add_action( 'update_option_' . self::OPTION_KEY, array( __CLASS__, 'flush_cache' ) );
		}
		if ( ! has_action( 'delete_option_' . self::OPTION_KEY, array( __CLASS__, 'flush_cache' ) ) ) {
			add_action( 'delete_option_' . self::OPTION_KEY, array( __CLASS__, 'flush_cache' ) );
		}
	}

	/**
	 * Retrieve all settings with defaults applied.
	 *
	 * @return array
	 */
	public function get_all() {
		if ( null !== self::$all_cache ) {
			return self::$all_cache;
		}
		self::ensure_hooks();
		$options = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}
		self::$all_cache = array_merge( $this->get_defaults(), $options );
		return self::$all_cache;
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public function get_defaults() {
		return array(
			'version'              => DURMAC_VERSION,
			'new_plugin_policy'    => 'restrict', // 'restrict' or 'allow'
			'deny_overrides_allow' => true,
			'delete_data_on_uninstall' => false,
			'ungroup_codecaste_menus'  => false,
		);
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$all = $this->get_all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Update settings.
	 *
	 * @param array $settings
	 * @return bool
	 */
	public function update( array $settings ) {
		$current = $this->get_all();
		$clean = array();

		if ( isset( $settings['new_plugin_policy'] ) ) {
			$clean['new_plugin_policy'] = in_array( $settings['new_plugin_policy'], array( 'restrict', 'allow' ), true )
				? $settings['new_plugin_policy']
				: 'restrict';
		} else {
			$clean['new_plugin_policy'] = $current['new_plugin_policy'];
		}

		if ( isset( $settings['deny_overrides_allow'] ) ) {
			$clean['deny_overrides_allow'] = (bool) $settings['deny_overrides_allow'];
		} else {
			$clean['deny_overrides_allow'] = isset( $current['deny_overrides_allow'] ) ? (bool) $current['deny_overrides_allow'] : true;
		}

		if ( isset( $settings['delete_data_on_uninstall'] ) ) {
			$clean['delete_data_on_uninstall'] = (bool) $settings['delete_data_on_uninstall'];
		} else {
			$clean['delete_data_on_uninstall'] = ! empty( $current['delete_data_on_uninstall'] );
		}

		if ( isset( $settings['ungroup_codecaste_menus'] ) ) {
			$clean['ungroup_codecaste_menus'] = (bool) $settings['ungroup_codecaste_menus'];
		} else {
			$clean['ungroup_codecaste_menus'] = ! empty( $current['ungroup_codecaste_menus'] );
		}

		$clean['version'] = DURMAC_VERSION;

		// Autoloaded: settings are read on every permission resolution.
		$result = update_option( self::OPTION_KEY, array_merge( $current, $clean ), true );
		self::$all_cache = null;
		return $result;
	}
}
