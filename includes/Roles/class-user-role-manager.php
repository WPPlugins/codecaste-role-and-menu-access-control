<?php
/**
 * User Role Manager
 *
 * @package CodeCaste\RoleAccessManager\Roles
 */

namespace CodeCaste\RoleAccessManager\Roles;

use CodeCaste\RoleAccessManager\Security\AccessValidator;
use CodeCaste\RoleAccessManager\Security\InputValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * UserRoleManager class.
 */
class UserRoleManager {

	/**
	 * Get users assigned to a specific role.
	 *
	 * @param string $role_slug
	 * @param int    $number
	 * @return array Array of WP_User objects.
	 */
	public function get_users_for_role( $role_slug, $number = 50 ) {
		$role_slug = sanitize_key( $role_slug );
		if ( empty( $role_slug ) ) {
			return array();
		}
		return get_users(
			array(
				'role'    => $role_slug,
				'number'  => $number,
				'orderby' => 'display_name',
				'order'   => 'ASC',
			)
		);
	}

	/**
	 * Get users assigned to a specific role (alias for get_users_for_role).
	 *
	 * @param string $role_slug
	 * @param int    $number
	 * @return array Array of WP_User objects.
	 */
	public function get_users( $role_slug, $number = 50 ) {
		return $this->get_users_for_role( $role_slug, $number );
	}

	/**
	 * Count users assigned to a role.
	 *
	 * @param string $role_slug
	 * @return int
	 */
	public function count_users( $role_slug ) {
		// One cached aggregate query for every role instead of loading all
		// user IDs per role (was O(roles x users) on the Overview / Roles pages).
		return AccessValidator::count_role_users( sanitize_key( $role_slug ) );
	}

	/**
	 * Assign one or more roles to a user.
	 *
	 * @param int   $user_id
	 * @param array $role_slugs
	 * @param bool  $replace_primary
	 * @return bool|\WP_Error
	 */
	public function assign_roles( $user_id, array $role_slugs, $replace_primary = false ) {
		$user = get_userdata( absint( $user_id ) );
		if ( ! $user ) {
			return new \WP_Error( 'invalid_user', __( 'User not found.', 'codecaste-role-and-menu-access-control' ) );
		}

		$raw_roles = InputValidator::sanitize_role_slugs( $role_slugs );
		if ( empty( $raw_roles ) ) {
			return new \WP_Error( 'no_valid_roles', __( 'Please choose at least one user type.', 'codecaste-role-and-menu-access-control' ) );
		}

		$valid_roles = array_values(
			array_filter(
				$raw_roles,
				function ( $r ) {
					return AccessValidator::can_manage_role( $r );
				}
			)
		);
		if ( in_array( 'administrator', (array) $user->roles, true ) && ! AccessValidator::is_administrator() ) {
			return new \WP_Error( 'forbidden_user', __( 'You can only give user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' ) );
		}
		if ( empty( $valid_roles ) ) {
			return new \WP_Error( 'no_valid_roles', __( 'You can only give user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' ) );
		}

		// Safeguard check: If removing administrator, make sure we don't remove the last administrator or lock ourselves out
		if ( $replace_primary && in_array( 'administrator', (array) $user->roles, true ) ) {
			if ( ! in_array( 'administrator', $valid_roles, true ) ) {
				if ( get_current_user_id() === (int) $user_id ) {
					return new \WP_Error(
						'self_lockout',
						__( 'You cannot remove your own administrator access.', 'codecaste-role-and-menu-access-control' )
					);
				}
				if ( ! AccessValidator::is_safe_user_unassign( $user_id, 'administrator' ) ) {
					return new \WP_Error(
						'last_administrator',
						__( 'Cannot remove the administrator role because this is the last available administrator recovery account.', 'codecaste-role-and-menu-access-control' )
					);
				}
			}
		}

		if ( $replace_primary ) {
			// Set primary role
			$primary = array_shift( $valid_roles );
			$user->set_role( $primary );
			// Add remaining roles
			foreach ( $valid_roles as $extra_role ) {
				$user->add_role( $extra_role );
			}
		} else {
			// Non-destructive addition
			foreach ( $valid_roles as $role ) {
				$user->add_role( $role );
			}
		}

		clean_user_cache( $user_id );

		return true;
	}

	/**
	 * Remove a single role assignment from a user.
	 *
	 * @param int    $user_id
	 * @param string $role_slug
	 * @return bool|\WP_Error
	 */
	public function unassign_role( $user_id, $role_slug ) {
		$user = get_userdata( absint( $user_id ) );
		$role_slug = sanitize_key( $role_slug );

		if ( ! $user || ! get_role( $role_slug ) ) {
			return new \WP_Error( 'invalid_assignment', __( 'Invalid user or role specified.', 'codecaste-role-and-menu-access-control' ) );
		}

		// Administrator lockout check
		if ( ! AccessValidator::can_manage_role( $role_slug ) ) {
			return new \WP_Error( 'forbidden_role', __( 'You can only change user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' ) );
		}

		if ( 'administrator' === $role_slug && in_array( 'administrator', (array) $user->roles, true ) ) {
			if ( ! AccessValidator::is_safe_user_unassign( $user_id, 'administrator' ) ) {
				return new \WP_Error(
					'last_administrator',
					__( 'Cannot remove administrator role from this account. At least one administrator account must remain active.', 'codecaste-role-and-menu-access-control' )
				);
			}

			// Prevent current user from locking themselves out
			if ( get_current_user_id() === (int) $user_id && count( (array) $user->roles ) === 1 ) {
				return new \WP_Error(
					'self_lockout',
					__( 'You cannot remove your own administrator access.', 'codecaste-role-and-menu-access-control' )
				);
			}
		}

		$user->remove_role( $role_slug );

		// Ensure user always has at least one role
		if ( empty( $user->roles ) ) {
			$default_role = get_option( 'default_role', 'subscriber' );
			$user->set_role( $default_role );
		}

		clean_user_cache( $user_id );

		return true;
	}

	/**
	 * Reassign all users from one role to another role safely.
	 *
	 * @param string $source_role
	 * @param string $target_role
	 * @return bool|\WP_Error
	 */
	public function reassign_users( $source_role, $target_role ) {
		$source_role = sanitize_key( $source_role );
		$target_role = sanitize_key( $target_role );

		if ( ! get_role( $target_role ) ) {
			return new \WP_Error( 'invalid_target_role', __( 'Target reassignment role does not exist.', 'codecaste-role-and-menu-access-control' ) );
		}

		if ( ! AccessValidator::is_safe_role_deletion( $source_role, $target_role ) ) {
			return new \WP_Error(
				'last_administrator',
				__( 'This reassignment could eliminate the last administrator recovery account.', 'codecaste-role-and-menu-access-control' )
			);
		}

		$user_ids = get_users(
			array(
				'role'   => $source_role,
				'fields' => 'ID',
			)
		);

		foreach ( $user_ids as $id ) {
			$user = get_userdata( $id );
			if ( $user ) {
				$user->remove_role( $source_role );
				$user->add_role( $target_role );
			}
		}

		return true;
	}
}
