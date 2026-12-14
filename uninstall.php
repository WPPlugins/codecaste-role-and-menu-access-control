<?php
/**
 * Uninstall routine.
 *
 * By default the uninstall is NON-DESTRUCTIVE: roles, custom roles and user role assignments
 * are never deleted. Plugin data (rules, settings, per-user restrictions) is only
 * removed when "Delete all plugin data" is ticked in Settings, or when DURMAC_PURGE_ON_UNINSTALL
 * is defined as true in wp-config.php.
 *
 * @package CodeCaste\RoleAccessManager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove plugin data of the current site.
 */
function durmac_uninstall_site() {
	$settings = get_option( 'durmac_settings', array() );
	$choice   = get_option( 'durmac_uninstall_choice', '' );
	$purge    = ( 'purge' === $choice )
		|| ( is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] ) )
		|| ( defined( 'DURMAC_PURGE_ON_UNINSTALL' ) && DURMAC_PURGE_ON_UNINSTALL );
	delete_option( 'durmac_uninstall_choice' );

	// Always: caches.
	delete_transient( 'durmac_plugins' );
	delete_transient( 'durmac_menus' );
	delete_transient( 'durmac_post_types' );
	delete_transient( 'durmac_taxonomies' );

	if ( ! $purge ) {
		return;
	}

	delete_option( 'durmac_settings' );
	delete_option( 'durmac_rules' );
	delete_option( 'durmac_custom_roles' );
	delete_option( 'durmac_role_descriptions' );
	delete_option( 'durmac_managed_capabilities' );
	delete_option( 'durmac_capability_baseline' );
	delete_option( 'durmac_caps_migrated' );
	delete_option( 'durmac_prefix_migrated' );

	// Data saved under the old prefix by earlier versions.
	foreach ( array( 'ccram_settings', 'ccram_rules', 'ccram_custom_roles', 'ccram_role_descriptions', 'ccram_managed_capabilities', 'ccram_capability_baseline', 'ccram_caps_migrated' ) as $durmac_old_option ) {
		delete_option( $durmac_old_option );
	}
	delete_metadata( 'user', 0, '_ccram_user_restrictions', '', true );
	delete_option( 'durmac_rule_history' );
	delete_metadata( 'user', 0, '_durmac_user_restrictions', '', true );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $durmac_site_id ) {
		switch_to_blog( (int) $durmac_site_id );
		durmac_uninstall_site();
		restore_current_blog();
	}
} else {
	durmac_uninstall_site();
}
