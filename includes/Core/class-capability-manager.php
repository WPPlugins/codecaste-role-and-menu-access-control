<?php
/**
 * Capability Manager
 *
 * @package CodeCaste\RoleAccessManager\Core
 */

namespace CodeCaste\RoleAccessManager\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CapabilityManager class.
 * Responsibly manages WordPress native capabilities without corrupting unmanaged capabilities.
 */
class CapabilityManager {

	/**
	 * Managed capabilities option key.
	 */
	const MANAGED_OPTION = 'durmac_managed_capabilities';

	/**
	 * Baseline capabilities option key.
	 */
	const BASELINE_OPTION = 'durmac_capability_baseline';

	/**
	 * Whether older versions left capability edits behind that can be reverted.
	 *
	 * @return bool
	 */
	public function has_legacy_changes() {
		$managed = get_option( self::MANAGED_OPTION, array() );
		return is_array( $managed ) && ! empty( array_filter( $managed ) );
	}

	/**
	 * Put every role capability that older versions changed back to its original state.
	 * Deny / Allow rules keep working because they are now enforced by the plugin itself.
	 *
	 * @return int Number of user types (roles) that had capabilities restored.
	 */
	public function restore_all() {
		$baseline = get_option( self::BASELINE_OPTION, array() );
		$managed  = get_option( self::MANAGED_OPTION, array() );
		$roles    = array();

		if ( is_array( $baseline ) ) {
			foreach ( $baseline as $role_slug => $caps ) {
				$role = get_role( $role_slug );
				if ( ! $role || ! is_array( $caps ) ) {
					continue;
				}
				$role_changed = false;
				foreach ( $caps as $cap => $original ) {
					if ( ! is_array( $managed ) || ! isset( $managed[ $role_slug ] ) || ! array_key_exists( $cap, $managed[ $role_slug ] ) ) {
						continue;
					}
					if ( $original ) {
						$role->add_cap( $cap );
					} else {
						$role->remove_cap( $cap );
					}
					$role_changed = true;
				}
				if ( $role_changed ) {
					$roles[] = $role_slug;
				}
			}
		}

		delete_option( self::MANAGED_OPTION );
		delete_option( self::BASELINE_OPTION );
		return count( $roles );
	}
}
