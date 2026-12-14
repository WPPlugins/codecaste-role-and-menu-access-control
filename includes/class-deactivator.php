<?php
/**
 * Fired during plugin deactivation.
 *
 * @package CodeCaste\RoleAccessManager
 */

namespace CodeCaste\RoleAccessManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deactivator class.
 */
class Deactivator {

	/**
	 * Deactivate plugin.
	 * Preserves all roles, assignments, rules, and settings for non-destructive operation.
	 */
	public static function deactivate() {
		// Transients are per-site: on multisite every blog must be cleaned.
		$multisite = is_multisite();
		$site_ids  = $multisite
			? get_sites( array( 'fields' => 'ids', 'number' => 0 ) )
			: array( get_current_blog_id() );

		foreach ( $site_ids as $site_id ) {
			// switch_to_blog() / restore_current_blog() only exist on multisite;
			// calling them on a normal site is a fatal error.
			if ( $multisite ) {
				switch_to_blog( (int) $site_id );
			}

			self::deactivate_site();

			if ( $multisite ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Run deactivation cleanup for the current site.
	 */
	private static function deactivate_site() {
		// Clear transient caches.
		delete_transient( 'durmac_plugins' );
		delete_transient( 'durmac_menus' );
		delete_transient( 'durmac_post_types' );
		delete_transient( 'durmac_taxonomies' );
	}
}
