<?php
/**
 * Access Validator
 *
 * @package CodeCaste\RoleAccessManager\Security
 */

namespace CodeCaste\RoleAccessManager\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AccessValidator class.
 */
class AccessValidator {

	/**
	 * Required administrative capability for managing this plugin.
	 */
	const REQUIRED_CAP = 'manage_options';

	/**
	 * Verify that current user has administrative permissions.
	 *
	 * @param string $capability
	 * @return bool
	 */
	public static function verify_admin( $capability = self::REQUIRED_CAP ) {
		if ( ! self::can_manage( null, $capability ) ) {
			wp_die(
				esc_html__( 'You do not have sufficient permissions to access this page or perform this action.', 'codecaste-role-and-menu-access-control' ),
				esc_html__( 'Unauthorized Access', 'codecaste-role-and-menu-access-control' ),
				array( 'response' => 403, 'back_link' => true )
			);
		}
		return true;
	}

	/**
	 * Whether a user may manage this plugin (roles, rules, settings).
	 *
	 * Only a real Administrator or multisite super admin may manage this plugin.
	 * The required capability remains an additional check for the requested
	 * management operation.
	 *
	 * @param \WP_User|null $user       User (defaults to current user).
	 * @param string        $capability Required capability.
	 * @return bool
	 */
	public static function can_manage( $user = null, $capability = self::REQUIRED_CAP ) {
		$user = $user ? $user : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		$allowed = self::is_administrator( $user ) && user_can( $user, $capability );

		/**
		 * Filters whether a user may manage CodeCaste Role and Menu Access Control.
		 * This filter can only narrow access — it can never grant management
		 * rights to a user who lacks the required capability.
		 *
		 * @param bool     $allowed Default decision.
		 * @param \WP_User $user    The user being checked.
		 */
		return $allowed && (bool) apply_filters( 'durmac_user_can_manage', $allowed, $user );
	}

	/**
	 * Cached role => user-count map for the current request.
	 *
	 * @var array|null
	 */
	private static $role_user_counts = null;

	/**
	 * Number of users holding a role (one cached query for all roles).
	 *
	 * @param string $role Role slug.
	 * @return int
	 */
	public static function count_role_users( $role ) {
		if ( null === self::$role_user_counts ) {
			$data                    = count_users();
			self::$role_user_counts  = isset( $data['avail_roles'] ) ? (array) $data['avail_roles'] : array();
		}
		return isset( self::$role_user_counts[ $role ] ) ? (int) self::$role_user_counts[ $role ] : 0;
	}

	/**
	 * Check if a user has the administrator role.
	 *
	 * @param \WP_User|null $user
	 * @return bool
	 */
	public static function is_administrator( $user = null ) {
		if ( ! $user ) {
			$user = wp_get_current_user();
		}
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return true;
		}

		// Only the real Administrator role (or a super admin) bypasses rules.
		// Never infer "administrator" from a capability such as delete_users:
		// that silently exempted every cloned/custom admin-like role from its
		// own Deny rules.
		if ( is_multisite() ) {
			return is_super_admin( $user->ID );
		}

		return false;
	}

	/**
	 * Whether the acting user may edit, assign, delete, or configure a target role.
	 *
	 * Real administrators may manage any role. Other actors may manage only
	 * non-administrator roles that they do not hold and whose granted capabilities
	 * are a subset of their own capabilities.
	 *
	 * @param string        $role_slug Target role slug.
	 * @param \WP_User|null $user      Acting user (defaults to current user).
	 * @return bool
	 */
	public static function can_manage_role( $role_slug, $user = null ) {
		if ( ! $user ) {
			$user = wp_get_current_user();
		}
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		if ( self::is_administrator( $user ) ) {
			return true;
		}

		$role_slug = sanitize_key( $role_slug );
		if ( '' === $role_slug || 'administrator' === $role_slug ) {
			return false;
		}
		if ( in_array( $role_slug, (array) $user->roles, true ) ) {
			return false;
		}

		$role_obj = get_role( $role_slug );
		if ( ! $role_obj || ! is_array( $role_obj->capabilities ) ) {
			return false;
		}

		foreach ( $role_obj->capabilities as $cap => $grant ) {
			if ( $grant && ! user_can( $user, $cap ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether the acting user may manage a target user's role assignments.
	 *
	 * @param \WP_User      $target_user User being managed.
	 * @param \WP_User|null $actor       Acting user (defaults to current user).
	 * @return bool
	 */
	public static function can_manage_user( $target_user, $actor = null ) {
		if ( ! $target_user instanceof \WP_User || ! $target_user->exists() ) {
			return false;
		}
		if ( ! $actor ) {
			$actor = wp_get_current_user();
		}
		if ( ! $actor || ! $actor->exists() ) {
			return false;
		}
		if ( self::is_administrator( $actor ) ) {
			return true;
		}
		if ( self::is_administrator( $target_user ) ) {
			return false;
		}

		foreach ( (array) $target_user->roles as $role_slug ) {
			if ( ! self::can_manage_role( $role_slug, $actor ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check if deleting a role or reassigning users would remove the last administrator.
	 *
	 * @param string $role_to_delete
	 * @param string $reassign_role
	 * @return bool True if safe, false if it threatens the last administrator.
	 */
	public static function is_safe_role_deletion( $role_to_delete, $reassign_role ) {
		if ( 'administrator' === $role_to_delete ) {
			return false; // Built-in admin role can never be deleted.
		}

		// Nobody holds the role: nothing can be lost.
		if ( 0 === self::count_role_users( $role_to_delete ) ) {
			return true;
		}

		// Only a risk when reassigning to a non-administrator role and the
		// last administrator account also holds the role being deleted.
		// (WP_User_Query 'role' with an array means ANY of the roles, not
		// BOTH, so the overlap must be checked on the administrator user(s)
		// themselves.)
		if ( 'administrator' !== $reassign_role && self::count_role_users( 'administrator' ) <= 1 ) {
			$admins = get_users(
				array(
					'role'   => 'administrator',
					'fields' => 'ID',
					'number' => 1,
				)
			);
			foreach ( $admins as $admin_id ) {
				$admin = get_userdata( $admin_id );
				if ( $admin && in_array( $role_to_delete, (array) $admin->roles, true ) ) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Check if modifying or unassigning a user would remove the last administrator.
	 *
	 * @param int    $user_id
	 * @param string $role_slug
	 * @return bool True if safe, false if unsafe.
	 */
	public static function is_safe_user_unassign( $user_id, $role_slug ) {
		if ( 'administrator' !== $role_slug ) {
			return true;
		}

		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return true;
		}

		return self::count_role_users( 'administrator' ) > 1;
	}
}
