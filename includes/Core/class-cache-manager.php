<?php
/**
 * Centralized Cache & Transient Manager
 *
 * @package CodeCaste\RoleAccessManager\Core
 */

namespace CodeCaste\RoleAccessManager\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CacheManager class.
 */
class CacheManager {

	/**
	 * Cache keys.
	 */
	const TRANSIENT_PLUGINS    = 'durmac_plugins';
	const TRANSIENT_MENUS      = 'durmac_menus';
	const TRANSIENT_POST_TYPES = 'durmac_post_types';
	const TRANSIENT_TAXONOMIES = 'durmac_taxonomies';

	/**
	 * Register invalidation hooks.
	 */
	public function register_hooks() {
		// Plugin lifecycle hooks
		add_action( 'activated_plugin', array( $this, 'flush_plugins' ) );
		add_action( 'deactivated_plugin', array( $this, 'flush_plugins' ) );
		add_action( 'deleted_plugin', array( $this, 'flush_plugins' ) );
		add_action( 'upgrader_process_complete', array( $this, 'flush_all' ) );

		// Theme switch
		add_action( 'switch_theme', array( $this, 'flush_all' ) );

	}

	/**
	 * Flush plugins transient.
	 */
	public function flush_plugins() {
		delete_transient( self::TRANSIENT_PLUGINS );
		delete_transient( self::TRANSIENT_MENUS );
	}

	/**
	 * Flush all discovery caches.
	 */
	public function flush_all() {
		delete_transient( self::TRANSIENT_PLUGINS );
		delete_transient( self::TRANSIENT_MENUS );
		delete_transient( self::TRANSIENT_POST_TYPES );
		delete_transient( self::TRANSIENT_TAXONOMIES );
	}

}
