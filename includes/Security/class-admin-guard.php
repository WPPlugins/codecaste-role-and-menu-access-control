<?php
/**
 * Last administrator safeguard.
 *
 * Whatever changes a user's role (this plugin, another plugin or core), the site is never
 * left without an administrator on a single-site install.
 *
 * @package CodeCaste\RoleAccessManager\Security
 */

namespace CodeCaste\RoleAccessManager\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AdminGuard
 */
class AdminGuard {

	/**
	 * Register hooks.
	 */
	public function register() {
		add_action( 'set_user_role', array( $this, 'after_set_role' ), 10, 3 );
		add_action( 'remove_user_role', array( $this, 'after_remove_role' ), 10, 2 );
	}

	/**
	 * After set_role().
	 *
	 * @param int      $user_id   User ID.
	 * @param string   $role      New role.
	 * @param string[] $old_roles Previous roles.
	 */
	public function after_set_role( $user_id, $role, $old_roles ) {
		if ( 'administrator' === $role || ! in_array( 'administrator', (array) $old_roles, true ) ) {
			return;
		}
		$this->ensure_administrator( $user_id );
	}

	/**
	 * After remove_role().
	 *
	 * @param int    $user_id User ID.
	 * @param string $role    Removed role.
	 */
	public function after_remove_role( $user_id, $role ) {
		if ( 'administrator' !== $role ) {
			return;
		}
		$this->ensure_administrator( $user_id );
	}

	/**
	 * Give the administrator role back to this user when no administrator is left.
	 *
	 * Single-site only, matching the documented scope: on multisite the safeguard
	 * is the super admin list, and second-guessing per-site role changes there
	 * fights core behaviour.
	 *
	 * @param int $user_id User ID.
	 */
	private function ensure_administrator( $user_id ) {
		if ( is_multisite() ) {
			return;
		}
		$remaining = get_users(
			array(
				'role'   => 'administrator',
				'fields' => 'ID',
				'number' => 1,
			)
		);
		if ( ! empty( $remaining ) ) {
			return;
		}

		$user = get_userdata( (int) $user_id );
		if ( $user ) {
			$user->add_role( 'administrator' );
		}
	}
}
