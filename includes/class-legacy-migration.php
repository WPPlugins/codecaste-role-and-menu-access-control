<?php
/**
 * One-time migration of data saved under the old "ccram" prefix.
 *
 * @package CodeCaste\RoleAccessManager
 */

namespace CodeCaste\RoleAccessManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * LegacyMigration class.
 */
class LegacyMigration {

	/**
	 * Options saved by earlier versions under the old prefix.
	 */
	const OLD_OPTIONS = array(
		'ccram_settings',
		'ccram_rules',
		'ccram_custom_roles',
		'ccram_role_descriptions',
		'ccram_managed_capabilities',
		'ccram_capability_baseline',
		'ccram_caps_migrated',
	);

	/**
	 * Copy old data to the new names once per site. Old values are left in place
	 * (they are removed on uninstall when "Delete all plugin data" is enabled).
	 */
	public static function run() {
		if ( get_option( 'durmac_prefix_migrated' ) ) {
			// The flag is read on every request; keep it autoloaded so the
			// check costs no query. Sites migrated before this fix stored it
			// non-autoloaded — flip it once, then it is served from cache.
			if ( ! array_key_exists( 'durmac_prefix_migrated', wp_load_alloptions() ) ) {
				update_option( 'durmac_prefix_migrated', 1, true );
			}
			return;
		}

		foreach ( self::OLD_OPTIONS as $old ) {
			$value = get_option( $old, '__durmac_none__' );
			if ( '__durmac_none__' === $value ) {
				continue;
			}
			$new = 'durmac_' . substr( $old, strlen( 'ccram_' ) );
			if ( '__durmac_none__' === get_option( $new, '__durmac_none__' ) ) {
				add_option( $new, $value, '', false );
			}
		}

		// Per-user restrictions.
		global $wpdb;
		$wpdb->update( $wpdb->usermeta, array( 'meta_key' => '_durmac_user_restrictions' ), array( 'meta_key' => '_ccram_user_restrictions' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time rename of a meta key.

		update_option( 'durmac_prefix_migrated', 1, true );
	}
}
